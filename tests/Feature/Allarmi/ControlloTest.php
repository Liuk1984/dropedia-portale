<?php

use App\Allarmi\Controllo;
use App\Allarmi\Grandezza;
use App\Allarmi\Sms\SmsSimulato;
use App\Allarmi\Sms\SmsTools;
use App\Dati\SorgenteDati;
use App\Models\AllarmeInviato;
use App\Models\RegolaAllarme;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DropediareteDiTest;

uses(DropediareteDiTest::class);

beforeEach(function () {
    $this->preparaDropediarete();
    Mail::fake();
    $db = DB::connection('dropediarete');
    $db->table('StazioniDropedia')->insert(['Id' => 6, 'Nome' => 'Seregno Centro', 'IdTipoLink' => 2, 'IdCitta' => 1, 'Lat' => 0, 'Lng' => 0, 'Alt' => 0, 'Link' => '']);
    $db->table('numeri_telefono')->insert([
        ['numero' => '3331112222', 'persona' => 'Reperibile', 'idStazione' => 6],
        ['numero' => '+393334445555', 'persona' => 'Ufficio', 'idStazione' => 6],
        ['numero' => '3339999999', 'persona' => 'Altra stazione', 'idStazione' => 7],
    ]);
    $this->regola = RegolaAllarme::query()->create([
        'nome' => 'Vento Seregno', 'id_stazione' => 6, 'grandezza' => Grandezza::Raffica, 'confronto' => '>', 'soglia' => 50,
        'messaggio' => 'ALLERTA VENTO STAZIONE {stazione}: raffica {valore} km/h', 'sms' => true, 'email' => true,
        'destinatari_email' => "comune@example.com\nprotezione@example.com", 'conferma_entro_minuti' => 60, 'pausa_ore' => 12,
        'misura_valida_minuti' => 60, 'attiva' => true,
    ]);
    $this->sms = new SmsSimulato;
    $this->controllo = fn (bool $reale = true) => new Controllo(new SorgenteDati(DB::connection('dropediarete')), $this->sms, $reale);
    $this->misura = fn (string $quando, float $raffica) => DB::connection('dropediarete')->table('DatiStazioniDrop')->insert([
        'IdStazione' => 6, 'data' => substr($quando, 0, 10).' 00:00:00', 'ora' => substr($quando, 11).':00', 'TAttu' => '5',
        'WHighSpeed' => (string) $raffica, 'rad_sol' => '0',
    ]);
});

it('manda avviso e conferma come il vecchio script di Seregno, poi tace per 12 ore', function () {
    $c = ($this->controllo)();

    ($this->misura)('2026-12-11 10:00', 30);
    expect($c->controlla($this->regola, CarbonImmutable::parse('2026-12-11 10:02')))->toContain('nessun allarme');

    ($this->misura)('2026-12-11 10:15', 55);
    expect($c->controlla($this->regola, CarbonImmutable::parse('2026-12-11 10:17')))->toStartWith('avviso per 55 km/h: 2 SMS, 2 email');
    // stessa misura al giro dopo: niente
    expect($c->controlla($this->regola, CarbonImmutable::parse('2026-12-11 10:20')))->toContain('avviso già mandato');

    ($this->misura)('2026-12-11 10:30', 62);
    expect($c->controlla($this->regola, CarbonImmutable::parse('2026-12-11 10:32')))->toStartWith('conferma');

    ($this->misura)('2026-12-11 11:00', 70);
    expect($c->controlla($this->regola, CarbonImmutable::parse('2026-12-11 11:02')))->toContain('avviso già mandato');
    ($this->misura)('2026-12-11 22:00', 70);
    expect($c->controlla($this->regola, CarbonImmutable::parse('2026-12-11 22:02')))->toContain('avviso già mandato');
    ($this->misura)('2026-12-11 22:40', 70);
    expect($c->controlla($this->regola, CarbonImmutable::parse('2026-12-11 22:42')))->toStartWith('avviso');

    expect(AllarmeInviato::query()->pluck('tipo')->all())->toBe(['avviso', 'conferma', 'avviso'])
        ->and($this->sms->inviati)->toHaveCount(6)
        ->and($this->sms->inviati[0])->toBe(['numero' => '+393331112222', 'testo' => 'ALLERTA VENTO STAZIONE Seregno Centro: raffica 55,0 km/h'])
        ->and(collect($this->sms->inviati)->pluck('numero')->unique()->values()->all())->toBe(['+393331112222', '+393334445555']);
});

it('senza conferma entro un\'ora riparte con un nuovo avviso', function () {
    $c = ($this->controllo)();
    ($this->misura)('2026-12-11 10:00', 55);
    $c->controlla($this->regola, CarbonImmutable::parse('2026-12-11 10:02'));
    ($this->misura)('2026-12-11 11:30', 56);
    expect($c->controlla($this->regola, CarbonImmutable::parse('2026-12-11 11:32')))->toStartWith('avviso');
});

it('non scatta con una misura vecchia o con la regola spenta', function () {
    ($this->misura)('2026-12-11 08:00', 80);
    expect(($this->controllo)()->controlla($this->regola, CarbonImmutable::parse('2026-12-11 10:00')))->toContain('troppo vecchia');

    $this->regola->update(['attiva' => false]);
    expect(($this->controllo)()->esegui(CarbonImmutable::parse('2026-12-11 08:05')))->toBe([]);
});

it('in prova registra ma non manda niente', function () {
    ($this->misura)('2026-12-11 10:00', 55);
    ($this->controllo)(reale: false)->controlla($this->regola, CarbonImmutable::parse('2026-12-11 10:02'));

    $invio = AllarmeInviato::query()->firstOrFail();
    expect($invio->prova)->toBeTrue()->and($invio->sms_destinatari)->toBe(2)
        ->and($this->sms->inviati)->toBe([]);
    Mail::assertNothingOutgoing();
});

it('manda gli SMS con l\'API di smstools', function () {
    Http::fake(['api.smstools.it/*' => Http::response('{"result":"OK"}')]);

    $esito = (new SmsTools('chiave', 'segreto'))->invia('+393331112222', 'Prova');

    expect($esito)->toStartWith('inviato');
    Http::assertSent(fn ($r) => $r->url() === 'https://api.smstools.it/rest/api/sms/send'
        && $r['to'] === '+393331112222' && $r['from'] === 'dropedia' && $r->hasHeader('Authorization'));
});

it('crea la regola di Seregno dal vecchio script', function () {
    RegolaAllarme::query()->delete();
    $vecchio = tempnam(sys_get_temp_dir(), 'sms').'.php';
    file_put_contents($vecchio, '<?php $i=6; if($raffica>50) { $mailer->addAddress("a@example.com"); $mailer->addAddress("b@example.com"); $mailer->addAddress("a@example.com"); }');

    $this->artisan('dropedia:importa-allarme-seregno', ['file' => $vecchio])
        ->expectsOutputToContain('stazione 6, raffica oltre 50 km/h, 2 destinatari email')
        ->assertExitCode(0);

    $r = RegolaAllarme::query()->firstOrFail();
    expect($r->indirizziEmail())->toBe(['a@example.com', 'b@example.com'])->and($r->conferma_entro_minuti)->toBe(60);
});

it('prepara la regola di Monza Parco spenta dal vecchio AllerteMonzaParco.php', function () {
    $vecchio = tempnam(sys_get_temp_dir(), 'mp').'.php';
    file_put_contents($vecchio, "<?php\n\$i=1;\n\$sql=\"SELECT * FROM StazioniDropedia WHERE Id=196157 ORDER BY Nome\";\nif(\$raffica>30)\n{\n"
        ."  \$mailer->addAddress(\"parco@example.com\");\n  //\$mailer->addAddress(\"vecchio@example.com\");\n  \$mailer->addAddress(\"comune@example.com\");\n}\n");

    $this->artisan('dropedia:importa-allarme', ['file' => $vecchio, '--nome' => 'Vento Monza Parco', '--disattivata' => true])
        ->expectsOutputToContain('DISATTIVATA: stazione 196157, raffica oltre 30 km/h, 2 destinatari email')
        ->assertExitCode(0);

    $r = RegolaAllarme::query()->where('nome', 'Vento Monza Parco')->firstOrFail();
    expect($r->attiva)->toBeFalse()->and($r->indirizziEmail())->toBe(['parco@example.com', 'comune@example.com']);
});
