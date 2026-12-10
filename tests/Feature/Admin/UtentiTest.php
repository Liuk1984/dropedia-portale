<?php

use App\Enums\Ruolo;
use App\Filament\Resources\Utenti\Pages\CreaUtente;
use App\Filament\Resources\Utenti\Pages\ElencoUtenti;
use App\Filament\Resources\Utenti\Pages\ModificaUtente;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(fn () => Filament::setCurrentPanel(Filament::getPanel('admin')));

it('fa gestire gli utenti solo agli amministratori', function (Ruolo $ruolo, bool $puo) {
    $utente = User::factory()->ruolo($ruolo)->create();

    expect($utente->can('viewAny', User::class))->toBe($puo)
        ->and($utente->can('create', User::class))->toBe($puo);
})->with([
    'amministratore' => [Ruolo::Amministratore, true],
    'tecnico' => [Ruolo::Tecnico, false],
    'redattore' => [Ruolo::Redattore, false],
    'consultazione' => [Ruolo::Consultazione, false],
]);

it('crea un utente con ruolo e password cifrata', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Amministratore)->create());

    Livewire::test(CreaUtente::class)
        ->fillForm(['name' => 'Mario Rossi', 'email' => 'mario@example.com', 'password' => 'unapassword123', 'ruolo' => 'tecnico'])
        ->call('create')
        ->assertHasNoFormErrors();

    $mario = User::query()->where('email', 'mario@example.com')->firstOrFail();
    expect($mario->ruolo)->toBe(Ruolo::Tecnico)
        ->and($mario->attivo)->toBeTrue()
        ->and(Hash::check('unapassword123', $mario->password))->toBeTrue();
});

it('rifiuta le password deboli', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Amministratore)->create());

    Livewire::test(CreaUtente::class)
        ->fillForm(['name' => 'Mario', 'email' => 'mario@example.com', 'password' => 'corta', 'ruolo' => 'tecnico'])
        ->call('create')
        ->assertHasFormErrors(['password']);
});

it('non lascia a un amministratore togliersi il ruolo o sospendersi', function () {
    $io = User::factory()->ruolo(Ruolo::Amministratore)->create();
    $this->actingAs($io);

    Livewire::test(ModificaUtente::class, ['record' => $io->getKey()])
        ->assertFormFieldIsDisabled('ruolo')
        ->assertFormFieldIsDisabled('attivo')
        ->fillForm(['name' => 'Nuovo nome'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($io->refresh())->ruolo->toBe(Ruolo::Amministratore)->attivo->toBeTrue()->name->toBe('Nuovo nome');
    expect($io->can('delete', $io))->toBeFalse();
});

it('azzera la verifica in due passaggi di un utente', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Amministratore)->create());
    $altro = User::factory()->create();
    $altro->saveAppAuthenticationSecret('SEGRETO');
    $altro->saveAppAuthenticationRecoveryCodes(['a', 'b']);

    Livewire::test(ModificaUtente::class, ['record' => $altro->getKey()])->callAction('azzera2fa');

    expect($altro->refresh()->getAppAuthenticationSecret())->toBeNull()
        ->and($altro->getAppAuthenticationRecoveryCodes())->toBeNull();
});

it('non mostra gli utenti a un tecnico', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(ElencoUtenti::class)->assertForbidden();
});

it('crea il primo amministratore da riga di comando', function () {
    $this->artisan('dropedia:crea-utente', ['email' => 'admin@example.com', '--nome' => 'Luca', '--ruolo' => 'amministratore'])
        ->expectsQuestion('Password (almeno 12 caratteri, lettere e numeri)', 'passwordsicura123')
        ->assertExitCode(0);

    expect(User::query()->where('email', 'admin@example.com')->firstOrFail()->ruolo)->toBe(Ruolo::Amministratore);
});

it('salva la data dell\'ultimo accesso', function () {
    $utente = User::factory()->create();
    event(new Login('web', $utente, false));

    expect($utente->refresh()->ultimo_accesso_at)->not->toBeNull();
});
