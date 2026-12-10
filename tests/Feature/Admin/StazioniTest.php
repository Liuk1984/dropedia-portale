<?php

use App\Enums\Ruolo;
use App\Filament\Resources\Stazioni\Pages\CreaStazione;
use App\Filament\Resources\Stazioni\Pages\ElencoStazioni;
use App\Filament\Resources\Stazioni\Pages\ModificaStazione;
use App\Models\Anagrafica\Stazione;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 10:30:00', 'Europe/Rome'));

    $db = DB::connection('dropediarete');
    $db->table('comuni')->insert([
        ['id' => 108007, 'nome' => 'Bellusco', 'id_provincia' => 108],
        ['id' => 108005, 'nome' => 'Arcore', 'id_provincia' => 108],
    ]);
    $db->table('StazioniDropedia')->insert([
        ['Id' => 241842, 'Nome' => 'Bellusco', 'IdTipoLink' => 5, 'IdCitta' => 108007, 'Lat' => 45.6, 'Lng' => 9.4, 'Alt' => 200, 'Link' => '', 'HasPage' => 1, 'Dismessa' => 0],
        ['Id' => 7, 'Nome' => 'Arcore vecchia', 'IdTipoLink' => 6, 'IdCitta' => 108005, 'Lat' => 45.6, 'Lng' => 9.3, 'Alt' => 190, 'Link' => '', 'HasPage' => 1, 'Dismessa' => 1],
    ]);
    $db->table('dati_stazioni_wlink2')->insert([
        'id_stazione' => 241842, 'data_inserimento' => '2026-12-07 10:00:00',
        'timestamp' => CarbonImmutable::parse('2026-12-07 10:00:00', 'Europe/Rome')->getTimestamp(), 'temp' => 4,
    ]);
});

function utente(Ruolo $ruolo): User
{
    return User::factory()->ruolo($ruolo)->create();
}

it('mostra le stazioni in servizio con l\'ultimo dato', function () {
    $this->actingAs(utente(Ruolo::Consultazione));

    Livewire::test(ElencoStazioni::class)
        ->assertOk()
        ->assertCanSeeTableRecords(Stazione::query()->whereKey(241842)->get())
        ->assertCanNotSeeTableRecords(Stazione::query()->whereKey(7)->get())
        ->assertSee('07/12/2026 10:00');
});

it('mostra le dismesse con il filtro', function () {
    $this->actingAs(utente(Ruolo::Tecnico));

    Livewire::test(ElencoStazioni::class)
        ->filterTable('Dismessa', true)
        ->assertCanSeeTableRecords(Stazione::query()->whereKey(7)->get())
        ->assertCanNotSeeTableRecords(Stazione::query()->whereKey(241842)->get());
});

it('fa modificare le stazioni solo a tecnici e amministratori', function (Ruolo $ruolo, bool $puo) {
    $utente = utente($ruolo);
    $stazione = Stazione::query()->findOrFail(241842);

    expect($utente->can('update', $stazione))->toBe($puo)
        ->and($utente->can('create', Stazione::class))->toBe($puo)
        ->and($utente->can('delete', $stazione))->toBeFalse()
        ->and($utente->can('viewAny', Stazione::class))->toBeTrue();
})->with([
    'amministratore' => [Ruolo::Amministratore, true],
    'tecnico' => [Ruolo::Tecnico, true],
    'redattore' => [Ruolo::Redattore, false],
    'consultazione' => [Ruolo::Consultazione, false],
]);

it('salva le modifiche in StazioniDropedia', function () {
    $this->actingAs(utente(Ruolo::Tecnico));

    Livewire::test(ModificaStazione::class, ['record' => 241842])
        ->fillForm(['Nome' => 'Bellusco centro', 'monitored' => true, 'VoceMenu' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    $riga = DB::connection('dropediarete')->table('StazioniDropedia')->where('Id', 241842)->first();
    expect($riga->Nome)->toBe('Bellusco centro')
        ->and((int) DB::connection('dropediarete')->selectOne('select monitored+0 as m from StazioniDropedia where Id = 241842')->m)->toBe(1)
        ->and($riga->VoceMenu)->toBe('');

    expect(Stazione::query()->findOrFail(241842)->monitored)->toBeTrue();
});

it('modifica anche le stazioni con un tipo di collegamento senza lettore', function () {
    $this->actingAs(utente(Ruolo::Tecnico));
    DB::connection('dropediarete')->table('StazioniDropedia')->insert(
        ['Id' => 40, 'Nome' => 'Cantu Fecchio', 'IdTipoLink' => 4, 'IdCitta' => 108005, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => ''],
    );

    Livewire::test(ModificaStazione::class, ['record' => 40])
        ->fillForm(['Nome' => 'Cantù Fecchio'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Stazione::query()->findOrFail(40)->IdTipoLink)->toBe(4);
});

it('crea una stazione nuova', function () {
    $this->actingAs(utente(Ruolo::Amministratore));

    Livewire::test(CreaStazione::class)
        ->fillForm(['Nome' => 'Vimercate', 'IdCitta' => 108007, 'IdTipoLink' => 7, 'Lat' => 45.61, 'Lng' => 9.37, 'Alt' => 194])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(DB::connection('dropediarete')->table('StazioniDropedia')->where('Nome', 'Vimercate')->value('IdTipoLink'))->toBe(7);
});

it('dismette e rimette in servizio una stazione', function () {
    $this->actingAs(utente(Ruolo::Tecnico));
    $stazione = Stazione::query()->findOrFail(241842);

    Livewire::test(ElencoStazioni::class)->callTableAction('dismetti', $stazione);
    expect($stazione->refresh()->Dismessa)->toBeTrue();

    Livewire::test(ElencoStazioni::class)->filterTable('Dismessa', true)->callTableAction('dismetti', $stazione);
    expect($stazione->refresh()->Dismessa)->toBeFalse();
});

it('non fa dismettere a chi è in sola consultazione', function () {
    $this->actingAs(utente(Ruolo::Consultazione));

    Livewire::test(ElencoStazioni::class)->assertTableActionHidden('dismetti', Stazione::query()->findOrFail(241842));
});

it('chiede la verifica in due passaggi prima di entrare nel pannello', function () {
    $this->actingAs(utente(Ruolo::Tecnico));

    $this->get('/admin/stazioni')->assertRedirectContains('multi-factor-authentication/set-up');
});

it('non fa entrare gli utenti sospesi', function () {
    config(['dropedia.2fa_obbligatoria' => false]);
    $this->actingAs(User::factory()->sospeso()->ruolo(Ruolo::Amministratore)->create());

    $this->get('/admin/stazioni')->assertForbidden();
});
