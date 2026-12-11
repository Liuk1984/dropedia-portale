<?php

use App\Enums\Ruolo;
use App\Filament\Resources\VociMenu\Pages\GestisciVociMenu;
use App\Models\User;
use App\Models\VoceMenu;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('parte con le voci copiate dalla configurazione', function () {
    $configurate = collect(config('stazioni.menu'))->flatten()->count();

    expect(VoceMenu::query()->count())->toBe($configurate)
        ->and(VoceMenu::query()->where('cartella', 'bellusco')->value('zona'))->toBe('Brianza e Monza');
});

it('mostra nel sito il menu preso dal database', function () {
    VoceMenu::query()->delete();
    VoceMenu::query()->create(['zona' => 'Zona di prova', 'etichetta' => 'Bellusco centro', 'cartella' => 'bellusco', 'ordine' => 10]);
    VoceMenu::query()->create(['zona' => 'Zona di prova', 'etichetta' => 'Valfurva Davis', 'cartella' => 'valfurva', 'ordine' => 20]);

    $this->get('/')->assertOk()
        ->assertSee('Zona di prova')
        ->assertSee('Bellusco centro')
        ->assertSee(url('stazioni/valfurva').'/', false)
        ->assertDontSee('Brianza e Monza');
});

it('torna alla configurazione se il menu è vuoto', function () {
    VoceMenu::query()->delete();

    $this->get('/')->assertOk()->assertSee('Brianza e Monza');
});

it('aggiunge una voce scegliendo tra le cartelle esistenti', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());
    VoceMenu::query()->where('cartella', 'armeno')->delete();

    Livewire::test(GestisciVociMenu::class)
        ->callAction('create', ['zona' => 'Piemonte', 'etichetta' => 'Armeno', 'cartella' => 'armeno', 'ordine' => 500])
        ->assertHasNoActionErrors();

    expect(VoceMenu::query()->where('cartella', 'armeno')->value('zona'))->toBe('Piemonte');
});

it('rifiuta cartelle inesistenti o già nel menu', function (string $cartella) {
    $this->actingAs(User::factory()->ruolo(Ruolo::Amministratore)->create());

    Livewire::test(GestisciVociMenu::class)
        ->callAction('create', ['zona' => 'X', 'etichetta' => 'X', 'cartella' => $cartella, 'ordine' => 1])
        ->assertHasActionErrors(['cartella']);
})->with(['../segreti', 'bellusco']);

it('non fa modificare il menu a redattori e consultazione', function (Ruolo $ruolo) {
    $utente = User::factory()->ruolo($ruolo)->create();

    expect($utente->can('viewAny', VoceMenu::class))->toBeTrue()->and($utente->can('create', VoceMenu::class))->toBeFalse();
})->with([Ruolo::Redattore, Ruolo::Consultazione]);

it('mostra le zone nell\'ordine del sito', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(GestisciVociMenu::class)->assertSeeInOrder(['Brianza e Monza', 'Como e Lecco', 'Altre località']);
});
