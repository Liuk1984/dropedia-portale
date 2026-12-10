<?php

use App\Models\Legacy\Webcam;
use App\Stazioni\ImmaginiWebcam;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    config(['stazioni.cartelle' => ['madesimo-motta' => 78268, 'leffe' => 157063]]);

    // Cartella stazioni/ finta con le immagini caricate dalle telecamere
    $this->stazioni = sys_get_temp_dir().'/dropedia-stazioni-'.uniqid();
    mkdir($this->stazioni.'/mottamadesimowebcam', 0777, true);
    mkdir($this->stazioni.'/fracisciowebcam/2026-12-10', 0777, true);
    file_put_contents($this->stazioni.'/mottamadesimowebcam/ovest.jpg', 'jpg');
    touch($this->stazioni.'/mottamadesimowebcam/ovest.jpg', CarbonImmutable::parse('2026-12-10 18:22:00')->getTimestamp());
    foreach (['img_0800.jpg', 'img_0915.jpg', 'note.txt'] as $f) {
        file_put_contents($this->stazioni.'/fracisciowebcam/2026-12-10/'.$f, 'x');
    }
    $this->app->instance(ImmaginiWebcam::class, new ImmaginiWebcam($this->stazioni));

    $db = DB::connection('dropediarete');
    $base = ['Lat' => 46.42, 'Lng' => 9.3538, 'Alt' => 1726, 'Link' => '', 'HasPage' => 1, 'IdCitta' => 14012, 'IdTipoLink' => 5];
    $db->table('StazioniDropedia')->insert($base + ['Id' => 78268, 'Nome' => 'Alpe Motta - Ski Area Madesimo']);
    $db->table('StazioniDropedia')->insert(['Id' => 157063, 'Nome' => 'Leffe', 'Lat' => 45.799, 'Lng' => 9.8852] + $base);
    $db->table('gruppi_webcam')->insert([
        ['id' => 2, 'nome_gruppo' => 'webcam_motta', 'nome_menu' => 'Webcam Motta', 'id_stazione' => 78268, 'is_principale' => 1],
        ['id' => 3, 'nome_gruppo' => 'webcam_mottala', 'nome_menu' => 'Webcam Mottala', 'id_stazione' => -1, 'is_principale' => 0],
    ]);
    $webcam = ['note' => '', 'placeholder' => ' ', 'tipo_stazione' => 2, 'tipo_webcam' => 2, 'is_principale' => 0];
    $db->table('webcams')->insert($webcam + ['id' => 2, 'id_stazione' => 78268, 'percorso' => 'mottamadesimowebcam/[DATA]/',
        'nome' => 'Motta - 1726 m.s.l.m. - ovest', 'percorso_fisso' => 'http://www.dropedia.it/stazioni/mottamadesimowebcam/ovest.jpg', 'id_gruppo' => 2]);
    $db->table('webcams')->insert($webcam + ['id' => 3, 'id_stazione' => 78268, 'percorso' => 'mottamadesimowebcam/[DATA]/',
        'nome' => 'Motta - 1726 m.s.l.m. - nord', 'percorso_fisso' => 'http://www.dropedia.it/stazioni/mottamadesimowebcam/nord.jpg', 'id_gruppo' => 2]);
    $db->table('webcams')->insert($webcam + ['id' => 4, 'id_stazione' => -1, 'percorso' => 'mottalawebcam/',
        'nome' => 'Mottala', 'percorso_fisso' => 'http://www.dropedia.it/stazioni/mottalawebcam/nord.jpg', 'id_gruppo' => 3]);
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->stazioni);
});

it('trova l\'immagine di una webcam a nome fisso e di una a cartella', function () {
    $immagini = new ImmaginiWebcam($this->stazioni);

    $fissa = $immagini->attuale(Webcam::findOrFail(2));
    expect($fissa['url'])->toBe(url('stazioni/mottamadesimowebcam/ovest.jpg'))
        ->and($fissa['aggiornata']->format('d/m/Y H:i'))->toBe('10/12/2026 18:22');

    // nord.jpg non è nella cartella: si usa comunque l'indirizzo, senza data
    expect($immagini->attuale(Webcam::findOrFail(3)))->toBe(['url' => url('stazioni/mottamadesimowebcam/nord.jpg'), 'aggiornata' => null]);

    $cartella = new Webcam;
    $cartella->forceFill(['tipo_webcam' => 1, 'percorso' => 'fracisciowebcam/[DATA]/', 'percorso_fisso' => '']);
    expect($immagini->attuale($cartella, CarbonImmutable::parse('2026-12-10'))['url'])
        ->toBe(url('stazioni/fracisciowebcam/2026-12-10/img_0915.jpg'))
        ->and($immagini->attuale($cartella, CarbonImmutable::parse('2026-12-11'))['url'])->toBeNull();

    $esterna = new Webcam;
    $esterna->forceFill(['tipo_webcam' => 2, 'percorso' => '', 'percorso_fisso' => 'https://altro.example/cam.jpg']);
    expect($immagini->attuale($esterna)['url'])->toBe('https://altro.example/cam.jpg');
});

it('mostra le webcam della stazione e il link nel menu', function () {
    $this->get('/stazioni/madesimo-motta/webcams.php')
        ->assertOk()
        ->assertSee('Webcam Motta')
        ->assertSee('Motta - 1726 m.s.l.m. - ovest')
        ->assertSee(url('stazioni/mottamadesimowebcam/ovest.jpg'), false)
        ->assertSee('Immagine del 10/12/2026 alle 18:22')
        ->assertDontSee('Mottala');

    $this->get('/stazioni/madesimo-motta')->assertOk()->assertSee(url('stazioni/madesimo-motta/webcams.php'), false);
    $this->get('/stazioni/leffe')->assertOk()->assertDontSee('webcams.php', false);
    $this->get('/stazioni/leffe/webcams.php')->assertOk()->assertSee('Questa stazione non ha webcam.');
});

it('mostra la live map MeteoNetwork centrata sulla stazione', function () {
    $this->get('/stazioni/madesimo-motta/mappa.php')
        ->assertOk()
        ->assertSee('https://livemap.meteonetwork.it/index.php?re=lmb&amp;z=12&amp;x=46.4200;9.3538', false);

    config(['stazioni.mappa.regioni' => [157063 => 'lmb129']]);
    $this->get('/stazioni/leffe/mappa.php')->assertOk()->assertSee('re=lmb129', false);
});
