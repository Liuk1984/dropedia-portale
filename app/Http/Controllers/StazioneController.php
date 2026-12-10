<?php

namespace App\Http\Controllers;

use App\Dati\SorgenteDati;
use App\Models\Legacy\Stazione;
use App\Stazioni\Indirizzi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Pagina pubblica di una stazione. */
class StazioneController extends Controller
{
    public function __construct(
        private readonly SorgenteDati $sorgente,
        private readonly Indirizzi $indirizzi,
    ) {}

    /** /stazione/{id} */
    public function mostra(Stazione $stazione): View
    {
        return $this->pagina($stazione);
    }

    /**
     * /stazioni/{cartella}/ : il vecchio indirizzo, che comuni ed enti linkano.
     *
     * Le cartelle statiche (pagine Davis caricate via FTP) in produzione le serve Apache direttamente.
     * Se la richiesta arriva comunque qui (per esempio con `php artisan serve`, che non apre index.htm
     * da solo), si restituisce il file della cartella.
     */
    public function perCartella(string $cartella): View|Response
    {
        $id = $this->indirizzi->idPerCartella($cartella);
        if ($id !== null) {
            return $this->pagina(Stazione::findOrFail($id));
        }

        foreach (['index.htm', 'index.html'] as $file) {
            $percorso = public_path('stazioni/'.$cartella.'/'.$file);
            if (is_file($percorso)) {
                return response((string) file_get_contents($percorso), 200, ['Content-Type' => 'text/html']);
            }
        }

        abort(404);
    }

    /** /StationsData/StationDropedia.php?idStazione=N : rimanda all'indirizzo attuale. */
    public function vecchioUrl(Request $request): RedirectResponse
    {
        $id = filter_var($request->query('idStazione'), FILTER_VALIDATE_INT);
        abort_if($id === false || $id <= 0, 404);
        $stazione = Stazione::findOrFail($id);

        return redirect()->to($this->indirizzi->url($stazione), 301);
    }

    private function pagina(Stazione $stazione): View
    {
        $stazione->loadMissing('comune');

        $altre = $stazione->stessoComune()->map(fn (Stazione $s) => (object) [
            'nome' => Stazione::testoPulito($s->VoceMenu) ?: $s->nomeLeggibile(),
            'url' => $this->indirizzi->url($s),
        ]);

        return view('stazioni.pagina', [
            'stazione' => $stazione,
            'comune' => Stazione::testoPulito($stazione->comune?->nome),
            'osservazione' => $this->sorgente->ultimaOsservazione($stazione->Id, $stazione->IdTipoLink),
            'riepilogo' => $this->sorgente->riepilogoGiorno($stazione->Id, $stazione->IdTipoLink),
            'aria' => $this->sorgente->ultimaQualitaAria($stazione->Id),
            'altreStazioni' => $altre,
            'immagineComune' => Stazione::urlImmagine($stazione->Immagine),
            'immagineStazione' => Stazione::urlImmagine($stazione->ImmagineStazione),
            'urlEnte' => trim((string) $stazione->UrlEnte) ?: null,
            'previsioni' => trim((string) $stazione->MeteoStazione) ?: null,
            'riepiloghi' => [
                'Estremi mensili' => $this->indirizzi->url($stazione, 'RiepilogoMensileDropedia.php'),
                'Estremi annuali' => $this->indirizzi->url($stazione, 'RiepilogoAnnualeDropedia.php'),
                'Grafici' => $this->indirizzi->url($stazione, 'GraficiStazioneDropedia.php'),
                'Dati su mappa' => $this->indirizzi->url($stazione, 'mappa.php'),
            ],
        ]);
    }
}
