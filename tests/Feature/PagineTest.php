<?php

use App\Models\Pagina;
use Database\Seeders\PagineSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    $this->seed(PagineSeeder::class);
    config(['stazioni.cartelle' => ['MonzaParco' => 196157]]);
    config(['stazioni.menu' => ['Brianza e Monza' => ['MonzaParco' => 'Monza - Parco', 'giussano' => 'Giussano']]]);
    DB::connection('dropediarete')->table('StazioniDropedia')->insert([
        'Id' => 196157, 'Nome' => 'Parco di Monza', 'IdTipoLink' => 7, 'IdCitta' => 108033,
        'Lat' => 45.58, 'Lng' => 9.27, 'Alt' => 184, 'Link' => '', 'HasPage' => 1,
    ]);
});

it('mostra in home la presentazione recuperata dal WordPress e la tabella delle stazioni', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Dropedia: la tua soluzione per il monitoraggio meteo-ambientale')
        ->assertSee("Cos'è Dropedia")
        ->assertSee('/wp-content/uploads/2011/10/drop_d_blu.png', false)
        ->assertSee('Stazioni meteorologiche: ultimi dati')
        ->assertDontSee('test123', false);       // link nascosto inserito dagli intrusi, tolto
});

it('mostra le pagine di contenuto ai vecchi indirizzi .htm', function () {
    $this->get('/i-nostri-servizi.htm')->assertOk()
        ->assertSee('Perché scegliere i servizi di Dropedia')
        ->assertSee('Se sei un Comune');
    $this->get('/chi-siamo.htm')->assertOk()->assertSee('info&#64;dropedia.it', false);
});

it('rimanda le vecchie pagine WordPress vuote o superate', function (string $da, string $a) {
    $this->get($da)->assertStatus(301)->assertRedirect(url($a));
})->with([
    ['/portfolio.htm', '/'],
    ['/news.htm', '/'],
    ['/home.htm', '/'],
    ['/stazioni-meteo.htm', '/'],
    ['/dropedia.htm', '/chi-siamo.htm'],
    ['/?page_id=29', '/i-nostri-servizi.htm'],
    ['/?p=23', '/chi-siamo.htm'],
    ['/?page_id=9999', '/'],
]);

it('risponde 404 alle pagine sconosciute o non pubblicate', function () {
    $this->get('/06a990908a79-htm.htm')->assertNotFound();
    Pagina::query()->where('slug', 'chi-siamo')->update(['pubblicata' => false]);
    $this->get('/chi-siamo.htm')->assertNotFound();
});

it('ha nel menu le stazioni per zona e le pagine', function () {
    $this->get('/i-nostri-servizi.htm')->assertOk()
        ->assertSee('Stazioni meteo')
        ->assertSee('Brianza e Monza')
        ->assertSee(url('stazioni/MonzaParco').'"', false)      // dinamica: pagina del portale
        ->assertSee(url('stazioni/giussano').'/"', false)       // statica: cartella con le pagine Davis
        ->assertSee(url('chi-siamo.htm'), false);
});

it('il seeder si può rilanciare senza duplicare le pagine', function () {
    $this->seed(PagineSeeder::class);
    expect(Pagina::query()->count())->toBe(3);
});
