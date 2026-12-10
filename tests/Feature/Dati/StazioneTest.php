<?php

use App\Dati\TipoSorgente;
use App\Models\Legacy\Stazione;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(fn () => $this->preparaDropediarete());

function stazioneDiProva(array $valori = []): void
{
    DB::connection('dropediarete')->table('StazioniDropedia')->insert(array_merge([
        'Id' => 241842, 'Nome' => 'Bellusco', 'IdTipoLink' => 5, 'IdCitta' => 108007,
        'Lat' => 45.6, 'Lng' => 9.4, 'Alt' => 200, 'Link' => '', 'HasPage' => 1,
    ], $valori));
}

it('legge una stazione con la sua sorgente dati', function () {
    stazioneDiProva();
    DB::connection('dropediarete')->table('comuni')->insert(['id' => 108007, 'nome' => 'Bellusco', 'id_provincia' => 108]);

    $s = Stazione::findOrFail(241842);
    expect($s->Nome)->toBe('Bellusco')
        ->and($s->sorgente())->toBe(TipoSorgente::WeatherLinkV2)
        ->and($s->HasPage)->toBeTrue()
        ->and($s->comune->nome)->toBe('Bellusco');
});

it('filtra le stazioni controllate dai cron (monitored è un BIT)', function () {
    stazioneDiProva();
    stazioneDiProva(['Id' => 25, 'Nome' => 'Monza Parco', 'IdTipoLink' => 2]);
    DB::connection('dropediarete')->statement('UPDATE StazioniDropedia SET monitored = b\'1\' WHERE Id = 25');

    expect(Stazione::monitorate()->pluck('Id')->all())->toBe([25]);
});

it('non permette di scrivere su dropediarete dal modello', function () {
    stazioneDiProva();
    $s = Stazione::findOrFail(241842);
    $s->Nome = 'Altro';

    expect(fn () => $s->save())->toThrow(LogicException::class)
        ->and(fn () => $s->delete())->toThrow(LogicException::class)
        ->and(DB::connection('dropediarete')->table('StazioniDropedia')->value('Nome'))->toBe('Bellusco');
});
