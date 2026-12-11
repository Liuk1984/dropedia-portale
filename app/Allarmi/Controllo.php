<?php

namespace App\Allarmi;

use App\Allarmi\Sms\InviaSms;
use App\Dati\SorgenteDati;
use App\Models\AllarmeInviato;
use App\Models\Anagrafica\NumeroTelefono;
use App\Models\RegolaAllarme;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Controlla le regole di allarme attive sull'ultima misura di ogni stazione e manda gli avvisi.
 *
 * Logica delle ripetizioni (da SendAlarmSmsSeregno.php): primo superamento → avviso; un'altra misura oltre
 * soglia entro conferma_entro_minuti → conferma; dopo la conferma nessun altro avviso per pausa_ore.
 * Se la conferma non arriva, al superamento successivo (passati conferma_entro_minuti) riparte un avviso.
 * Differenza voluta: una misura più vecchia di misura_valida_minuti non fa scattare niente (stazione ferma).
 */
class Controllo
{
    public function __construct(
        private readonly SorgenteDati $sorgente,
        private readonly InviaSms $sms,
        private readonly bool $invioReale,
        private readonly string $prefisso = '+39',
    ) {}

    /** @return list<string> una riga per regola, per il log del comando */
    public function esegui(?CarbonImmutable $adesso = null): array
    {
        $adesso ??= CarbonImmutable::now();
        $righe = [];

        foreach (RegolaAllarme::query()->where('attiva', true)->with('stazione')->get() as $regola) {
            try {
                $righe[] = $regola->nome.': '.$this->controlla($regola, $adesso);
            } catch (Throwable $e) {
                Log::error('Errore nel controllo di una regola di allarme', ['regola' => $regola->id, 'errore' => $e->getMessage()]);
                $righe[] = $regola->nome.': errore '.$e->getMessage();
            }
        }

        return $righe;
    }

    public function controlla(RegolaAllarme $regola, CarbonImmutable $adesso): string
    {
        $stazione = $regola->stazione;
        if ($stazione === null) {
            return 'stazione '.$regola->id_stazione.' non trovata';
        }

        $o = $this->sorgente->ultimaOsservazione($stazione->Id, $stazione->IdTipoLink);
        if ($o?->dataOra === null) {
            return 'nessuna misura';
        }
        if ($o->dataOra->lessThan($adesso->subMinutes($regola->misura_valida_minuti))) {
            return 'ultima misura troppo vecchia ('.$o->dataOra->format('d/m/Y H:i').')';
        }

        $valore = $regola->grandezza->valore($o);
        if ($valore === null) {
            return 'grandezza non misurata';
        }
        if (! $regola->superata($valore)) {
            return "nessun allarme ({$valore} {$regola->grandezza->unita()})";
        }

        $tipo = $this->tipoDiInvio($regola, $o->dataOra, $adesso);
        if ($tipo === null) {
            return "oltre soglia ({$valore}), avviso già mandato";
        }

        $invio = $this->invia($regola, $stazione->nomeLeggibile(), $valore, $o->dataOra, $tipo, $adesso);

        return "{$tipo} ".($invio->prova ? '(prova) ' : '')."per {$valore} {$regola->grandezza->unita()}: "
            ."{$invio->sms_destinatari} SMS, {$invio->email_destinatari} email";
    }

    private function tipoDiInvio(RegolaAllarme $regola, CarbonImmutable $misuratoAlle, CarbonImmutable $adesso): ?string
    {
        $recenti = $regola->invii()->where('inviato_alle', '>', $adesso->subHours($regola->pausa_ore))->orderByDesc('inviato_alle')->get();

        // Senza conferma: un solo avviso per pausa_ore
        if ($regola->conferma_entro_minuti === null) {
            return $recenti->isEmpty() ? AllarmeInviato::AVVISO : null;
        }

        // Episodio già confermato: silenzio fino a fine pausa
        if ($recenti->contains('tipo', AllarmeInviato::CONFERMA)) {
            return null;
        }

        $ultimoAvviso = $recenti->firstWhere('tipo', AllarmeInviato::AVVISO);
        if ($ultimoAvviso !== null && $ultimoAvviso->inviato_alle->greaterThan($adesso->subMinutes($regola->conferma_entro_minuti))) {
            // Serve una misura nuova, non la stessa che ha fatto partire l'avviso
            return $ultimoAvviso->misurato_alle->equalTo($misuratoAlle) ? null : AllarmeInviato::CONFERMA;
        }

        return AllarmeInviato::AVVISO;
    }

    private function invia(RegolaAllarme $regola, string $nomeStazione, float $valore, CarbonImmutable $misuratoAlle, string $tipo, CarbonImmutable $adesso): AllarmeInviato
    {
        $testo = strtr($regola->messaggio, [
            '{stazione}' => $nomeStazione,
            '{valore}' => number_format($valore, 1, ',', ''),
            '{soglia}' => number_format($regola->soglia, 1, ',', ''),
            '{unita}' => $regola->grandezza->unita(),
            '{ora}' => $misuratoAlle->format('H:i'),
        ]);

        $esiti = [];
        $numeri = [];
        if ($regola->sms) {
            $numeri = NumeroTelefono::query()->where('idStazione', $regola->id_stazione)->pluck('numero')
                ->map(fn (string $n): string => str_starts_with($n, '+') ? $n : $this->prefisso.ltrim($n, '0'))
                ->unique()->values()->all();
            foreach ($numeri as $numero) {
                $esiti[] = $numero.': '.($this->invioReale ? $this->sms->invia($numero, $testo) : 'prova');
            }
        }

        $email = $regola->email ? $regola->indirizziEmail() : [];
        if ($email !== []) {
            if ($this->invioReale) {
                try {
                    Mail::raw($testo."\n\nMisura delle {$misuratoAlle->format('d/m/Y H:i')}.\n"
                        .'Messaggio automatico del sistema di monitoraggio delle stazioni Dropedia.', function ($m) use ($email, $regola, $nomeStazione, $tipo): void {
                            $m->to($email)->subject(($tipo === AllarmeInviato::CONFERMA ? 'CONFERMA ' : '').'ALLERTA '.mb_strtoupper($regola->nome).' - '.$nomeStazione);
                        });
                    $esiti[] = count($email).' email inviate';
                } catch (Throwable $e) {
                    $esiti[] = 'email: errore '.mb_substr($e->getMessage(), 0, 200);
                }
            } else {
                $esiti[] = count($email).' email (prova)';
            }
        }

        return AllarmeInviato::query()->create([
            'regola_id' => $regola->id,
            'id_stazione' => $regola->id_stazione,
            'valore' => $valore,
            'misurato_alle' => $misuratoAlle,
            'inviato_alle' => $adesso,
            'tipo' => $tipo,
            'testo' => mb_substr($testo, 0, 400),
            'sms_destinatari' => count($numeri),
            'email_destinatari' => count($email),
            'prova' => ! $this->invioReale,
            'esito' => implode("\n", $esiti),
        ]);
    }
}
