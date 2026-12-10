<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    config([
        'stazioni.url_vecchio_sito' => 'http://vecchio.test',
        'stazioni.cartelle' => ['bellusco' => 241842, 'MonzaParco' => 196157],
    ]);

    $db = DB::connection('dropediarete');
    $db->table('comuni')->insert([
        ['id' => 108007, 'nome' => 'Bellusco', 'id_provincia' => 108],
        ['id' => 108033, 'nome' => 'Monza', 'id_provincia' => 108],
    ]);
    $base = ['Lat' => 45.6123, 'Lng' => 9.4111, 'Alt' => 210, 'Link' => '', 'HasPage' => 1];
    foreach ([
        $base + ['Id' => 241842, 'Nome' => 'Bellusco', 'IdTipoLink' => 5, 'IdCitta' => 108007,
            'Immagine' => '/StationsData/Images/bellusco.jpeg', 'ImmagineStazione' => ' /StationsData/Images/Stations/b.jpeg',
            'HasUv' => 1, 'HasRadSol' => 1],
        $base + ['Id' => 196157, 'Nome' => 'Parco di Monza, viale Mirabellino', 'IdTipoLink' => 7, 'IdCitta' => 108033,
            'MeteoStazione' => 'https://dropwidget.meteo.expert/widget.php?id=108033'],
        $base + ['Id' => 197881, 'Nome' => 'Monza Viale  Libert&agrave;', 'IdTipoLink' => 7, 'IdCitta' => 108033],
    ] as $riga) {
        $db->table('StazioniDropedia')->insert($riga);
    }
    $db->table('dati_stazioni_wlink2')->insert([
        'id_stazione' => 241842, 'data_inserimento' => '2026-12-07 10:20:00',
        'timestamp' => CarbonImmutable::parse('2026-12-07 10:15:00', 'Europe/Rome')->getTimestamp(),
        'temp' => 20.6, 'ur' => 52, 'pressure' => 1030.2, 'w_speed_last' => 11.3, 'w_dir_last' => 135,
        'uv' => 1.7, 'rad_sol' => 315,
    ]);
});

it('mostra la pagina della stazione al vecchio indirizzo /stazioni/<cartella>/', function () {
    $this->get('/stazioni/bellusco/')
        ->assertOk()
        ->assertSee('Situazione meteoclimatica a Bellusco')
        ->assertSee('Comune di Bellusco')
        ->assertSee('http://vecchio.test/StationsData/Images/bellusco.jpeg', false)
        ->assertSee('http://vecchio.test/StationsData/Images/Stations/b.jpeg', false)
        ->assertSee('07/12/2026, ore 10:15')
        ->assertSee('Temperatura: 20,6 °C')
        ->assertSee('Pressione: 1.030,2 hPa')
        ->assertSee('11,3 km/h da SE')
        ->assertSee('Radiazione solare: 315,0 W/m²')
        ->assertSee('Radiazione UV: 1,7 (indice)')
        ->assertSee('/stazioni/bellusco/RiepilogoMensileDropedia.php', false);
});

it('accetta anche index.php e le maiuscole diverse nella cartella', function (string $url) {
    $this->get($url)->assertOk()->assertSee('Situazione meteoclimatica a Bellusco');
})->with(['/stazioni/bellusco/index.php', '/stazioni/Bellusco']);

it('risponde 404 per una cartella sconosciuta', function () {
    $this->get('/stazioni/inesistente/')->assertNotFound();
});

it('mostra una stazione senza cartella al nuovo indirizzo e la tendina delle altre stazioni del comune', function () {
    $this->get('/stazione/197881')
        ->assertOk()
        ->assertSee('Situazione meteoclimatica a Monza Viale Libertà')
        ->assertSee('Altre stazioni a Monza')
        ->assertSee('/stazioni/MonzaParco"', false)
        ->assertSee('Parco di Monza, viale Mirabellino')
        ->assertSee('Nessun dato disponibile');
});

it('mostra le previsioni solo se la stazione ha il riquadro', function () {
    $this->get('/stazioni/MonzaParco/')->assertOk()->assertSee('Previsioni su Monza')
        ->assertSee('dropwidget.meteo.expert/widget.php?id=108033', false);
    $this->get('/stazioni/bellusco/')->assertOk()->assertDontSee('Previsioni su');
});

it('mostra la qualità dell\'aria se la stazione la misura', function () {
    DB::connection('dropediarete')->table('dati_stazioni_qaria')->insert([
        'id_stazione' => 241842, 'timestamp' => CarbonImmutable::parse('2026-12-07 10:00:00')->getTimestamp(),
        'pm_1' => 3.123, 'pm_2p5' => 5.5, 'pm_10' => 8, 'aqi_val' => 23.4, 'aqi_desc' => 'Good',
    ]);

    $this->get('/stazioni/bellusco/')->assertOk()
        ->assertSee("Dati di qualità dell'aria", false)
        ->assertSee('PM1:<br>3,12 µg/m³', false)
        ->assertSee('23,40 (Good)');
});

it('rimanda il vecchio indirizzo di StationsData a quello attuale', function () {
    $this->get('/StationsData/StationDropedia.php?idStazione=241842')
        ->assertRedirect(url('stazioni/bellusco/'))
        ->assertStatus(301);
    $this->get('/StationsData/StationDropedia.php?idStazione=197881')->assertRedirect(route('stazione', 197881));
    $this->get('/StationsData/StationDropedia.php?idStazione=abc')->assertNotFound();
    $this->get('/StationsData/StationDropedia.php?idStazione=999')->assertNotFound();
});

it('collega le stazioni dalla home alla loro pagina', function () {
    $this->get('/')->assertOk()
        ->assertSee(url('stazioni/bellusco/'), false)
        ->assertSee('Monza Viale Libertà');
});

it('serve com\'è una cartella statica presente in public/stazioni', function () {
    $cartella = public_path('stazioni/_prova_statica');
    @mkdir($cartella, 0777, true);
    file_put_contents($cartella.'/index.htm', '<html><title>Pagina Davis</title></html>');

    try {
        $this->get('/stazioni/_prova_statica/')->assertOk()->assertSee('Pagina Davis', false);
    } finally {
        @unlink($cartella.'/index.htm');
        @rmdir($cartella);
        @rmdir(public_path('stazioni'));
    }
});

it('mostra gli estremi mensili e annuali agli indirizzi del vecchio portale', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 12:00:00', 'Europe/Rome'));

    $this->get('/stazioni/bellusco/RiepilogoMensileDropedia.php')
        ->assertOk()
        ->assertSee('Dati meteo: estremi mensili (dicembre 2026)')
        ->assertSee('Temperatura massima:<br>20,6 °C', false)
        ->assertSee('Stazione meteorologica di Bellusco');

    $this->get('/stazioni/bellusco/RiepilogoAnnualeDropedia.php')
        ->assertOk()
        ->assertSee('Dati meteo: estremi annuali (2026)')
        ->assertSee("Precipitazione dell'anno");
});

it('mostra i riepiloghi anche al nuovo indirizzo e senza dati', function () {
    $this->get('/stazione/197881/RiepilogoMensileDropedia.php')
        ->assertOk()
        ->assertSee('Nessun dato disponibile per questo periodo.');
});

it('rimanda i vecchi riepiloghi di StationsData agli indirizzi attuali', function () {
    $this->get('/StationsData/RiepilogoAnnualeDropedia.php?idStazione=241842')
        ->assertStatus(301)
        ->assertRedirect(url('stazioni/bellusco/RiepilogoAnnualeDropedia.php'));
});

it('risponde 404 alle sottopagine non ancora fatte', function () {
    $this->get('/stazioni/bellusco/mappa.php')->assertNotFound();
});

it('mostra la pagina dei grafici con i dati per ECharts', function () {
    $this->get('/stazioni/bellusco/GraficiStazioneDropedia.php')
        ->assertOk()
        ->assertSee('vendor/echarts/echarts.common.min.js', false)
        ->assertSee('id="grafico-temperatura"', false)
        ->assertSee('Temperatura [°C]')
        ->assertSee('"id":"temperatura"', false)
        ->assertSee('Dati dal 28/11/2026 10:15 al 07/12/2026 10:15');

    $this->get('/stazione/197881/GraficiStazioneDropedia.php')->assertOk()->assertSee('Nessun dato disponibile per questa stazione.');

    $this->get('/StationsData/GraficiStazioneDropedia.php?idStazione=241842')
        ->assertRedirect(url('stazioni/bellusco/GraficiStazioneDropedia.php'));
});
