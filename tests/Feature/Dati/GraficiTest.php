<?php

use App\Dati\Grafici;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    $this->grafici = new Grafici(DB::connection('dropediarete'), [241842 => 9]);
});

function wlink2Grafico(int $stazione, string $dataOra, array $valori = []): void
{
    DB::connection('dropediarete')->table('dati_stazioni_wlink2')->insert(array_merge([
        'id_stazione' => $stazione,
        'data_inserimento' => $dataOra,
        'timestamp' => CarbonImmutable::parse($dataOra, 'Europe/Rome')->getTimestamp(),
        'temp' => 10.0, 'ur' => 80, 'w_speed_last' => 2.0, 'w_speed_hi_10_min' => 5.0, 'w_dir_last' => 180,
        'pressure' => 1013.0, 'rain_rate_last' => 0.0, 'w_chill' => 9.0, 'heat_index' => 10.0, 'rain_day' => 0.0,
    ], $valori));
}

/** @return array<string, array<int, array{0: int, 1: float}>> serie per id del grafico */
function puntiPerGrafico(array $risultato): array
{
    return collect($risultato['grafici'])->mapWithKeys(fn ($g) => [$g['id'] => $g['punti']])->all();
}

it('prepara le serie WeatherLink v2 degli ultimi 2 giorni prima dell\'ultimo dato', function () {
    wlink2Grafico(196157, '2026-12-04 09:00:00', ['temp' => 1.0]);           // più di 2 giorni prima: escluso
    wlink2Grafico(196157, '2026-12-06 23:45:00', ['temp' => 3.0, 'rain_day' => 4.0]);
    wlink2Grafico(196157, '2026-12-07 00:00:00', ['temp' => 2.5, 'rain_day' => 0.0]);  // mezzanotte: il cumulato riparte
    wlink2Grafico(196157, '2026-12-07 00:15:00', ['temp' => 2.0, 'rain_day' => 0.6]);
    wlink2Grafico(196157, '2026-12-07 00:15:00', ['temp' => 2.0, 'rain_day' => 0.6]);  // riga ripetuta dal parser
    wlink2Grafico(196157, '2026-12-06 23:50:00', ['temp' => 3.0, 'rain_day' => 4.0, 'w_speed_last' => 0, 'w_dir_last' => 0]); // calma
    wlink2Grafico(241842, '2026-12-07 00:15:00', ['temp' => 30.0]);                    // altra stazione

    $r = $this->grafici->perStazione(196157, 7);
    $p = puntiPerGrafico($r);

    expect($r['a']->format('d/m/Y H:i'))->toBe('07/12/2026 00:15')
        ->and($r['da']->format('d/m/Y H:i'))->toBe('05/12/2026 00:15')
        ->and(array_column($p['temperatura'], 1))->toBe([3.0, 3.0, 2.5, 2.0])
        ->and(array_column($p['direzione'], 1))->toBe([180.0, 180.0, 180.0])   // senza la calma
        ->and(array_column($p['pioggia'], 1))->toBe([0.0, 0.0, 0.6])
        ->and($p['temperatura'][0][0])->toBe(CarbonImmutable::parse('2026-12-06 23:45:00', 'Europe/Rome')->getTimestamp() * 1000)
        ->and(array_keys($p))->toBe(['temperatura', 'umidita', 'vento', 'raffica', 'direzione', 'pressione',
            'pioggia', 'intensita', 'windChill', 'heatIndex']);
});

it('usa più giorni per le stazioni configurate', function () {
    wlink2Grafico(241842, '2026-11-30 12:00:00', ['temp' => 5.0]);
    wlink2Grafico(241842, '2026-12-07 10:00:00', ['temp' => 6.0]);

    $p = puntiPerGrafico($this->grafici->perStazione(241842, 5));

    expect(array_column($p['temperatura'], 1))->toBe([5.0, 6.0]);
});

it('prepara le serie delle stazioni classiche con pioggia e raffica giornaliere', function (int $idTipoLink, array $pioggiaAttesa) {
    $db = DB::connection('dropediarete');
    foreach ([
        ['2026-11-20', '12:00:00', '8,0', 'NNE', '12.0', '1.0'],
        ['2026-12-06', '22:00:00', '4.0', 'S', '20.5', '2.0'],
        ['2026-12-06', '23:00:00', '3.5', '200', '7.0', '3.0'],
        ['2026-12-07', '10:00:00', '6.0', 'W', '9.0', '0.4'],
    ] as [$data, $ora, $t, $dir, $raffica, $pioggia]) {
        $db->table('DatiStazioniDrop')->insert(['IdStazione' => 6, 'data' => $data, 'ora' => $ora, 'TAttu' => $t,
            'WDirection' => $dir, 'WSpeed' => '3', 'WHighSpeed' => $raffica, 'Rain' => $pioggia, 'UR' => '90', 'Press' => '1015']);
    }

    $r = $this->grafici->perStazione(6, $idTipoLink);
    $p = puntiPerGrafico($r);

    expect(array_column($p['temperatura'], 1))->toBe([4.0, 3.5, 6.0])     // ultimi 2 giorni
        ->and(array_column($p['direzione'], 1))->toBe([180.0, 200.0, 270.0])
        ->and(array_column($p['raffica'], 1))->toBe([12.0, 20.5, 9.0])    // massimo per giorno, ultimi 2 mesi
        ->and(array_column($p['pioggia'] ?? [], 1))->toBe($pioggiaAttesa);
})->with([
    'TXT: somma della pioggia del giorno' => [2, [1.0, 5.0, 0.4]],
    'XML: massimo del cumulato' => [1, [1.0, 3.0, 0.4]],
    'altri tipi: niente pioggia, come il vecchio codice' => [4, []],
]);

it('non ha grafici per una stazione senza dati', function (int $idTipoLink) {
    expect($this->grafici->perStazione(999, $idTipoLink))->toBe(['da' => null, 'a' => null, 'grafici' => []]);
})->with([2, 5]);
