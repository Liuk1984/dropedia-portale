<?php

use App\Enums\Ruolo;
use App\Filament\Resources\GruppiWebcam\Pages\GestisciGruppi;
use App\Filament\Resources\NumeriTelefono\Pages\GestisciNumeri;
use App\Filament\Resources\Webcam\Pages\CreaWebcam;
use App\Filament\Resources\Webcam\Pages\ElencoWebcam;
use App\Filament\Resources\Webcam\Pages\ModificaWebcam;
use App\Models\Anagrafica\GruppoWebcam;
use App\Models\Anagrafica\NumeroTelefono;
use App\Models\Anagrafica\Webcam;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $db = DB::connection('dropediarete');
    $base = ['IdTipoLink' => 2, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => ''];
    $db->table('StazioniDropedia')->insert([
        $base + ['Id' => 6, 'Nome' => 'Seregno Centro'],
        $base + ['Id' => 78268, 'Nome' => 'Alpe Motta - Ski Area Madesimo'],
    ]);
    $db->table('numeri_telefono')->insert(['id_numero' => 1, 'numero' => '3331112222', 'persona' => 'Reperibile', 'idStazione' => 6]);
    $db->table('gruppi_webcam')->insert([
        ['id' => 2, 'nome_gruppo' => 'webcam_motta', 'nome_menu' => 'Webcam Motta', 'id_stazione' => 78268, 'is_principale' => 1],
        ['id' => 3, 'nome_gruppo' => 'webcam_vuoto', 'nome_menu' => 'Gruppo vuoto', 'id_stazione' => -1, 'is_principale' => 0],
    ]);
    $db->table('webcams')->insert(['id' => 2, 'id_stazione' => 78268, 'percorso' => 'mottamadesimowebcam/[DATA]/', 'nome' => 'Motta ovest',
        'note' => '', 'placeholder' => ' ', 'tipo_stazione' => 2, 'tipo_webcam' => 2,
        'percorso_fisso' => 'http://www.dropedia.it/stazioni/mottamadesimowebcam/ovest.jpg', 'is_principale' => 0, 'id_gruppo' => 2]);
});

it('elenca i numeri degli allarmi con la loro stazione', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Consultazione)->create());

    Livewire::test(GestisciNumeri::class)
        ->assertOk()
        ->assertSee('Reperibile')
        ->assertSee('Seregno Centro')
        ->assertActionHidden('create')
        ->assertTableActionHidden('edit', NumeroTelefono::query()->findOrFail(1));
});

it('aggiunge un numero togliendo spazi e trattini', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(GestisciNumeri::class)
        ->callAction('create', ['persona' => 'Ufficio tecnico', 'numero' => '+39 333 444-5555', 'idStazione' => 6])
        ->assertHasNoActionErrors();

    expect(DB::connection('dropediarete')->table('numeri_telefono')->where('persona', 'Ufficio tecnico')->value('numero'))
        ->toBe('+393334445555');
});

it('rifiuta numeri non validi', function (string $numero) {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(GestisciNumeri::class)
        ->callAction('create', ['persona' => 'Prova', 'numero' => $numero, 'idStazione' => 6])
        ->assertHasActionErrors(['numero']);
})->with(['lettere' => 'abc123', 'troppo lungo' => '+39 333 444 555 666 777', 'troppo corto' => '123']);

it('modifica e cancella un numero', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Amministratore)->create());
    $numero = NumeroTelefono::query()->findOrFail(1);

    Livewire::test(GestisciNumeri::class)
        ->callTableAction('edit', $numero, ['persona' => 'Nuovo reperibile', 'numero' => '3330000000', 'idStazione' => 6])
        ->assertHasNoTableActionErrors();
    expect($numero->refresh()->persona)->toBe('Nuovo reperibile');

    Livewire::test(GestisciNumeri::class)->callTableAction('delete', $numero);
    expect(DB::connection('dropediarete')->table('numeri_telefono')->count())->toBe(0);
});

it('elenca le webcam con stazione e gruppo', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(ElencoWebcam::class)
        ->assertOk()
        ->assertSee('Motta ovest')
        ->assertSee('Alpe Motta - Ski Area Madesimo')
        ->assertSee('Webcam Motta');
});

it('crea una webcam con immagine a nome fisso', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(CreaWebcam::class)
        ->fillForm(['nome' => 'Motta nord', 'id_stazione' => 78268, 'id_gruppo' => 2, 'tipo_webcam' => 2,
            'percorso_fisso' => 'http://www.dropedia.it/stazioni/mottamadesimowebcam/nord.jpg'])
        ->call('create')
        ->assertHasNoFormErrors();

    $riga = DB::connection('dropediarete')->table('webcams')->where('nome', 'Motta nord')->first();
    expect($riga->percorso)->toBe('')->and($riga->placeholder)->toBe(' ')->and((int) $riga->tipo_stazione)->toBe(1);
});

it('chiede la cartella per le webcam che mostrano l\'immagine più recente', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(CreaWebcam::class)
        ->fillForm(['nome' => 'Prova', 'id_stazione' => -1, 'id_gruppo' => 3, 'tipo_webcam' => 1, 'percorso' => '../segreti/'])
        ->call('create')
        ->assertHasFormErrors(['percorso']);

    Livewire::test(CreaWebcam::class)
        ->fillForm(['nome' => 'Prova', 'id_stazione' => -1, 'id_gruppo' => 3, 'tipo_webcam' => 1, 'percorso' => ''])
        ->call('create')
        ->assertHasFormErrors(['percorso' => 'required']);
});

it('modifica una webcam esistente', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(ModificaWebcam::class, ['record' => 2])
        ->fillForm(['nome' => 'Motta - ovest'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Webcam::query()->findOrFail(2)->nome)->toBe('Motta - ovest');
});

it('non fa cancellare i gruppi che hanno webcam', function () {
    $this->actingAs(User::factory()->ruolo(Ruolo::Tecnico)->create());

    Livewire::test(GestisciGruppi::class)
        ->assertSee('Webcam Motta')
        ->assertTableActionHidden('delete', GruppoWebcam::query()->findOrFail(2))
        ->callTableAction('delete', GruppoWebcam::query()->findOrFail(3));

    expect(GruppoWebcam::query()->pluck('id')->all())->toBe([2]);
});

it('non fa modificare numeri e webcam a redattori e consultazione', function (Ruolo $ruolo) {
    $utente = User::factory()->ruolo($ruolo)->create();

    foreach ([NumeroTelefono::class, Webcam::class, GruppoWebcam::class] as $modello) {
        expect($utente->can('viewAny', $modello))->toBeTrue()
            ->and($utente->can('create', $modello))->toBeFalse();
    }
})->with([Ruolo::Redattore, Ruolo::Consultazione]);
