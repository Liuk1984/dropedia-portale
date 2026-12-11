<?php

use App\Enums\Ruolo;
use App\Filament\Resources\RegistroAllarmi\Pages\ElencoAllarmi;
use App\Filament\Resources\RegoleAllarme\Pages\CreaRegola;
use App\Filament\Resources\RegoleAllarme\Pages\ElencoRegole;
use App\Models\AllarmeInviato;
use App\Models\RegolaAllarme;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    DB::connection('dropediarete')->table('StazioniDropedia')->insert(['Id' => 6, 'Nome' => 'Seregno Centro', 'IdTipoLink' => 2, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '']);
});

it('crea una regola dal pannello', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(CreaRegola::class)
        ->fillForm(['nome' => 'Gelo Seregno', 'id_stazione' => 6, 'grandezza' => 'temperatura', 'confronto' => '<', 'soglia' => 0,
            'destinatari_email' => "strade@example.com\nprotezione@example.com", 'conferma_entro_minuti' => null])
        ->call('create')
        ->assertHasNoFormErrors();

    $r = RegolaAllarme::query()->firstOrFail();
    expect($r->superata(-0.5))->toBeTrue()->and($r->superata(1.0))->toBeFalse()
        ->and($r->conferma_entro_minuti)->toBeNull()->and($r->indirizziEmail())->toHaveCount(2);
});

it('rifiuta indirizzi email sbagliati', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Amministratore)->create());

    Livewire::test(CreaRegola::class)
        ->fillForm(['nome' => 'X', 'id_stazione' => 6, 'grandezza' => 'raffica', 'confronto' => '>', 'soglia' => 50, 'destinatari_email' => 'non-una-email'])
        ->call('create')
        ->assertHasFormErrors(['destinatari_email']);
});

it('mostra registro e regole a tutti ma le fa modificare solo a tecnici e amministratori', function () {
    $regola = RegolaAllarme::query()->create(['nome' => 'Vento Seregno', 'id_stazione' => 6, 'grandezza' => 'raffica', 'soglia' => 50, 'messaggio' => 'm']);
    AllarmeInviato::query()->create(['regola_id' => $regola->id, 'id_stazione' => 6, 'valore' => 55, 'misurato_alle' => now(), 'inviato_alle' => now(),
        'tipo' => 'avviso', 'testo' => 'ALLERTA', 'prova' => true]);
    $this->actingAs(User::factory()->ruolo(Ruolo::Consultazione)->create());

    Livewire::test(ElencoRegole::class)->assertOk()->assertSee('Vento Seregno')->assertActionHidden('create');
    Livewire::test(ElencoAllarmi::class)->assertOk()->assertSee('Prova')->assertSee('Vento Seregno');
});
