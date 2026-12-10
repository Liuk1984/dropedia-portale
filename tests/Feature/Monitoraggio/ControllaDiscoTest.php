<?php

use App\Mail\AvvisoSpazioDisco;
use App\Monitoraggio\LettoreDisco;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;

/** Sostituisce il lettore con dischi finti: percorso => [totale, libero] in GB, null = illeggibile. */
function dischiFinti(array $dischi): void
{
    app()->instance(LettoreDisco::class, new class($dischi) extends LettoreDisco
    {
        public function __construct(private array $dischi) {}

        public function spazio(string $cartella): ?array
        {
            $d = $this->dischi[$cartella] ?? null;

            return $d === null ? null : ['totale' => $d[0] * 1024 ** 3, 'libero' => $d[1] * 1024 ** 3];
        }
    });
}

beforeEach(function () {
    Mail::fake();
    config([
        'monitoraggio.soglia_avviso' => 85,
        'monitoraggio.soglia_critica' => 95,
        'monitoraggio.destinatari' => ['tecnico@example.com'],
    ]);
});

it('non manda avvisi se i dischi sono sotto soglia', function () {
    config(['monitoraggio.cartelle' => ['/var/www']]);
    dischiFinti(['/var/www' => [100, 40]]);

    $this->artisan('dropedia:controlla-disco')
        ->expectsOutputToContain('60,0% occupato')
        ->assertExitCode(0);

    Mail::assertNothingOutgoing();
});

it('manda un avviso quando un disco supera la soglia', function () {
    config(['monitoraggio.cartelle' => ['/var/www', '/srv/ftp']]);
    dischiFinti(['/var/www' => [100, 40], '/srv/ftp' => [200, 20]]);

    $this->artisan('dropedia:controlla-disco')->assertExitCode(1);

    Mail::assertSent(AvvisoSpazioDisco::class, function (AvvisoSpazioDisco $m) {
        $html = $m->render();

        return ! $m->critico && str_contains($html, '/srv/ftp: 90,0% occupato') && ! str_contains($html, '/var/www');
    });
});

it('segnala come critico un disco oltre la soglia critica o illeggibile', function (array $dischi) {
    config(['monitoraggio.cartelle' => array_keys($dischi)]);
    dischiFinti($dischi);

    $this->artisan('dropedia:controlla-disco')->assertExitCode(1);

    Mail::assertSent(AvvisoSpazioDisco::class, fn (AvvisoSpazioDisco $m) => $m->critico
        && $m->hasTo('tecnico@example.com')
        && str_starts_with($m->envelope()->subject, '[CRITICO]'));
})->with([
    'pieno' => [['/var/www' => [100, 2]]],
    'illeggibile' => [['/non/esiste' => null]],
]);

it('con --senza-email non manda niente', function () {
    config(['monitoraggio.cartelle' => ['/var/www']]);
    dischiFinti(['/var/www' => [100, 1]]);

    $this->artisan('dropedia:controlla-disco --senza-email')->assertExitCode(1);

    Mail::assertNothingOutgoing();
});

it('legge davvero il disco della cartella del portale', function () {
    expect((new LettoreDisco)->spazio(base_path()))->toHaveKeys(['totale', 'libero'])
        ->and((new LettoreDisco)->spazio('/cartella/che/non/esiste'))->toBeNull();
});

it('è schedulato una volta al giorno', function () {
    $eventi = collect(app(Schedule::class)->events())
        ->filter(fn ($e) => str_contains((string) $e->command, 'dropedia:controlla-disco'));

    expect($eventi)->toHaveCount(1)
        ->and($eventi->first()->expression)->toBe('0 7 * * *');
});
