<?php

use App\Dati\Esportazione;
use App\Dati\FileExcel;
use App\Enums\Ruolo;
use App\Filament\Resources\Stazioni\Pages\ElencoStazioni;
use App\Models\Anagrafica\Stazione;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

/** @return list<list<mixed>> */
function leggiExcel(string $file): array
{
    $reader = new Reader;
    $reader->open($file);
    $righe = [];
    foreach ($reader->getSheetIterator() as $foglio) {
        foreach ($foglio->getRowIterator() as $riga) {
            $righe[] = $riga->toArray();
        }
    }
    $reader->close();

    return $righe;
}

beforeEach(function () {
    $this->preparaDropediarete();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $db = DB::connection('dropediarete');
    $base = ['IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '', 'HasPage' => 1];
    $db->table('StazioniDropedia')->insert([
        $base + ['Id' => 1, 'Nome' => 'Seregno Centro', 'IdTipoLink' => 2],
        $base + ['Id' => 241842, 'Nome' => 'Bellusco', 'IdTipoLink' => 5],
    ]);
    // Stazione TXT: pioggia per intervallo, si somma
    foreach ([['2026-12-01', '10:00:00', '5.1', '0.2'], ['2026-12-01', '10:15:00', '6.3', '0.4'], ['2026-12-02', '09:00:00', '2.0', '1.0']] as [$d, $o, $t, $p]) {
        $db->table('DatiStazioniDrop')->insert(['IdStazione' => 1, 'data' => $d.' 00:00:00', 'ora' => $o, 'TAttu' => $t, 'UR' => '80',
            'WSpeed' => '3', 'WDirection' => 'NE', 'WHighSpeed' => '12', 'Press' => '1012.5', 'Rain' => $p, 'RainRate' => '0', 'rad_sol' => '0']);
    }
    // WeatherLink v2: pioggia cumulata del giorno, riga ripetuta dal parser
    foreach ([['2026-12-01 10:00', 4.0, 1.2], ['2026-12-01 10:00', 4.0, 1.2], ['2026-12-01 11:00', 7.5, 3.4]] as [$q, $t, $p]) {
        $db->table('dati_stazioni_wlink2')->insert(['id_stazione' => 241842, 'data_inserimento' => $q,
            'timestamp' => CarbonImmutable::parse($q, 'Europe/Rome')->getTimestamp(), 'temp' => $t, 'ur' => 70, 'rain_day' => $p, 'pressure' => 1015]);
    }
});

it('esporta tutte le misure di una stazione classica', function () {
    $file = app(FileExcel::class)->crea('Seregno Centro', 1, 2, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-02'), FileExcel::MISURE);
    $righe = leggiExcel($file);

    $h = array_search('Data', array_column($righe, 0), true); // le righe vuote non si leggono

    expect($righe[0][0])->toBe('Misure della stazione Seregno Centro dal 01/12/2026 al 02/12/2026')
        ->and($righe[$h][11])->toBe('Pioggia nell\'intervallo (mm)')
        ->and(array_slice($righe, $h + 1))->toHaveCount(3)
        ->and($righe[$h + 1][0])->toBe('01/12/2026')->and($righe[$h + 1][1])->toBe('10:00')
        ->and($righe[$h + 1][2])->toEqual(5.1)->and($righe[$h + 1][6])->toBe('NE');
});

it('fa il riepilogo giornaliero sommando la pioggia delle stazioni TXT', function () {
    $righe = iterator_to_array(app(Esportazione::class)->giorni(1, 2, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-02')), false);

    expect($righe)->toHaveCount(2)
        ->and($righe[0])->toBe(['01/12/2026', 5.1, 6.3, 80.0, 80.0, 12.0, 1012.5, 1012.5, 0.6, 0.0, 2])
        ->and($righe[1][8])->toEqual(1.0);
});

it('esporta WeatherLink v2 senza le righe ripetute e con la pioggia cumulata', function () {
    $esp = app(Esportazione::class);
    $misure = iterator_to_array($esp->misure(241842, 5, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-01')), false);
    $giorni = iterator_to_array($esp->giorni(241842, 5, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-01')), false);

    expect($misure)->toHaveCount(2)
        ->and($misure[0][1])->toBe('10:00')
        ->and($giorni[0][1])->toEqual(4.0)->and($giorni[0][2])->toEqual(7.5)
        ->and($giorni[0][8])->toEqual(3.4)
        ->and($giorni[0][10])->toBe(2);
});

it('scarica il file dal pannello, anche in sola consultazione', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Consultazione)->create());

    Livewire::test(ElencoStazioni::class)
        ->callTableAction('esporta', Stazione::query()->findOrFail(1), ['tipo' => FileExcel::GIORNI, 'da' => '2026-12-01', 'a' => '2026-12-02'])
        ->assertHasNoTableActionErrors()
        ->assertFileDownloaded('Dropedia Seregno-Centro riepilogo 20261201-20261202.xlsx');
});

it('non esporta più di un anno alla volta', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(ElencoStazioni::class)
        ->callTableAction('esporta', Stazione::query()->findOrFail(1), ['tipo' => FileExcel::MISURE, 'da' => '2024-01-01', 'a' => '2025-06-01'])
        ->assertHasTableActionErrors(['a']);
});
