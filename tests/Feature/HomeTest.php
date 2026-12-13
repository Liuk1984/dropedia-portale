<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(fn () => $this->preparaDropediarete());

it('mostra le stazioni con pagina pubblica e i loro ultimi dati', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 10:30:00', 'Europe/Rome'));
    $db = DB::connection('dropediarete');
    $db->table('comuni')->insert(['id' => 108007, 'nome' => 'Bellusco', 'id_provincia' => 108]);
    $db->table('StazioniDropedia')->insert([
        ['Id' => 241842, 'Nome' => 'Bellusco', 'IdTipoLink' => 5, 'IdCitta' => 108007, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '', 'HasPage' => 1],
        ['Id' => 5, 'Nome' => 'Erba', 'IdTipoLink' => 4, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '', 'HasPage' => 1],
        ['Id' => 99, 'Nome' => 'Senza pagina', 'IdTipoLink' => 2, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '', 'HasPage' => 0],
    ]);
    $db->table('dati_stazioni_wlink2')->insert([
        'id_stazione' => 241842, 'data_inserimento' => '2026-12-07 10:00:00',
        'timestamp' => CarbonImmutable::parse('2026-12-07 10:00:00', 'Europe/Rome')->getTimestamp(),
        'temp' => 4.04, 'ur' => 80, 'rain_day' => 1.2,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Bellusco')
        ->assertSee('07/12/2026 10:00')
        ->assertSee('4,0 °C')
        ->assertSee('Erba')
        ->assertSee('nessun dato')
        ->assertDontSee('Senza pagina');
});

it('non mostra le stazioni dismesse', function () {
    $db = DB::connection('dropediarete');
    $db->table('StazioniDropedia')->insert([
        ['Id' => 1, 'Nome' => 'In servizio', 'IdTipoLink' => 2, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '', 'HasPage' => 1, 'Dismessa' => 0],
        ['Id' => 2, 'Nome' => 'Vecchia dismessa', 'IdTipoLink' => 2, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '', 'HasPage' => 1, 'Dismessa' => 1],
    ]);

    $this->get('/')->assertOk()->assertSee('In servizio')->assertDontSee('Vecchia dismessa');
    $this->get('/stazione/2')->assertOk()->assertSee('Vecchia dismessa');
});

it('ha la struttura della vecchia home: vetrina, colonna laterale e ricerca', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 10:30:00', 'Europe/Rome'));
    $db = DB::connection('dropediarete');
    $db->table('StazioniDropedia')->insert([
        ['Id' => 241842, 'Nome' => 'Bellusco', 'IdTipoLink' => 5, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '', 'HasPage' => 1],
        ['Id' => 5, 'Nome' => 'Erba', 'IdTipoLink' => 4, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '', 'HasPage' => 1],
    ]);
    $db->table('dati_stazioni_wlink2')->insert([
        'id_stazione' => 241842, 'data_inserimento' => '2026-12-07 10:00:00',
        'timestamp' => CarbonImmutable::parse('2026-12-07 10:00:00', 'Europe/Rome')->getTimestamp(), 'temp' => 4.0, 'ur' => 80,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('class="vetrina"', false)
        ->assertSee('Stato della rete')
        ->assertSee('1</strong> stazioni in linea', false)
        ->assertSee('Stazioni senza dati da più di 30 giorni (1)')
        ->assertSee('Cerca una stazione');

    $this->get('/?cerca=bellus')
        ->assertOk()
        ->assertSee('Stazioni che contengono «bellus»: 1.', false)
        ->assertDontSee('Stazioni senza dati da più di 30 giorni');
});
