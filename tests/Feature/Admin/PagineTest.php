<?php

use App\Enums\Ruolo;
use App\Filament\Resources\Pagine\Pages\CreaPagina;
use App\Filament\Resources\Pagine\Pages\ElencoPagine;
use App\Filament\Resources\Pagine\Pages\ModificaPagina;
use App\Models\Pagina;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->home = Pagina::query()->create(['slug' => 'home', 'titolo' => 'Benvenuti', 'contenuto' => '<p>Testo della home</p>', 'pubblicata' => true]);
    $this->servizi = Pagina::query()->create(['slug' => 'i-nostri-servizi', 'titolo' => 'I nostri servizi', 'contenuto' => '<p>Servizi</p>', 'nel_menu' => true, 'pubblicata' => true]);
});

it('ripulisce il contenuto da script, stili e link pericolosi', function () {
    $pagina = Pagina::query()->create(['slug' => 'prova', 'titolo' => 'Prova', 'contenuto' => '<p class="motto" style="display:none">Ciao <a href="https://spam.example" style="display:none">spam</a>'
        .'<a href="javascript:alert(1)">x</a><script>alert(1)</script><img src="/img/a.png" alt="a" onerror="alert(1)"><iframe src="https://x.example"></iframe></p>']);

    expect($pagina->contenuto)
        ->toContain('<p class="motto">Ciao')
        ->toContain('<a href="https://spam.example">spam</a>')
        ->not->toContain('style=')
        ->not->toContain('script')
        ->not->toContain('javascript')
        ->not->toContain('onerror')
        ->not->toContain('iframe');
});

it('fa modificare le pagine a redattori e amministratori', function (Ruolo $ruolo, bool $modifica, bool $cancella) {
    $utente = User::factory()->ruolo($ruolo)->create();

    expect($utente->can('viewAny', Pagina::class))->toBeTrue()
        ->and($utente->can('update', $this->servizi))->toBe($modifica)
        ->and($utente->can('delete', $this->servizi))->toBe($cancella)
        ->and($utente->can('delete', $this->home))->toBeFalse();
})->with([
    'amministratore' => [Ruolo::Amministratore, true, true],
    'redattore' => [Ruolo::Redattore, true, false],
    'tecnico' => [Ruolo::Tecnico, false, false],
    'consultazione' => [Ruolo::Consultazione, false, false],
]);

it('salva una pagina dall\'editor, ripulita, con l\'autore', function () {
    $redattore = User::factory()->ruolo(Ruolo::Redattore)->create(['name' => 'Anna Redattrice']);
    $this->actingAs($redattore);

    Livewire::test(ModificaPagina::class, ['record' => $this->servizi->getKey()])
        ->fillForm(['titolo' => 'Servizi per i comuni', 'contenuto' => '<p>Nuovo <strong>testo</strong><script>x()</script></p>'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->servizi->refresh();
    expect($this->servizi->titolo)->toBe('Servizi per i comuni')
        ->and($this->servizi->contenuto)->toContain('<strong>testo</strong>')->not->toContain('script')
        ->and($this->servizi->modificata_da)->toBe($redattore->id);

    $this->get('/i-nostri-servizi.htm')->assertOk()->assertSee('Servizi per i comuni')->assertSee('Nuovo');
});

it('crea una pagina nuova e la pubblica al suo indirizzo', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Amministratore)->create());

    Livewire::test(CreaPagina::class)
        ->fillForm(['titolo' => 'Contatti', 'slug' => 'contatti', 'contenuto' => '<p>Scrivete a info@dropedia.it</p>', 'pubblicata' => true, 'nel_menu' => true, 'ordine_menu' => 30])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->get('/contatti.htm')->assertOk()->assertSee('Scrivete a info&#64;dropedia.it', false);
});

it('rifiuta indirizzi riservati o già usati', function (string $slug) {
    $this->actingAs(User::factory()->ruolo(Ruolo::Amministratore)->create());

    Livewire::test(CreaPagina::class)
        ->fillForm(['titolo' => 'X', 'slug' => $slug, 'contenuto' => '<p>x</p>'])
        ->call('create')
        ->assertHasFormErrors(['slug']);
})->with(['admin', 'portfolio', 'i-nostri-servizi', 'con spazi']);

it('non lascia cambiare indirizzo o togliere dalla pubblicazione la home', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Amministratore)->create());

    Livewire::test(ModificaPagina::class, ['record' => $this->home->getKey()])
        ->assertFormFieldIsDisabled('slug')
        ->assertFormFieldIsDisabled('pubblicata')
        ->assertActionHidden('delete');
});

it('elenca le pagine e nasconde le modifiche a chi non può farle', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(ElencoPagine::class)
        ->assertOk()
        ->assertSee('I nostri servizi')
        ->assertActionHidden('create')
        ->assertTableActionHidden('edit', $this->servizi);
});
