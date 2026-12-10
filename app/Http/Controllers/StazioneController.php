<?php

namespace App\Http\Controllers;

use App\Dati\Grafici;
use App\Dati\Periodo;
use App\Dati\SorgenteDati;
use App\Models\Legacy\GruppoWebcam;
use App\Models\Legacy\Stazione;
use App\Stazioni\ImmaginiWebcam;
use App\Stazioni\Indirizzi;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Pagine pubbliche di una stazione: pagina principale e riepiloghi.
 *
 * Le sottopagine hanno i nomi dei file del vecchio portale (RiepilogoMensileDropedia.php, …), così i
 * link relativi e quelli salvati da comuni ed enti continuano a funzionare.
 */
class StazioneController extends Controller
{
    /** Nome della vecchia sottopagina => metodo che la genera. */
    public const SOTTOPAGINE = [
        'RiepilogoMensileDropedia.php' => 'riepilogoMensile',
        'RiepilogoAnnualeDropedia.php' => 'riepilogoAnnuale',
        'GraficiStazioneDropedia.php' => 'paginaGrafici',
        'webcams.php' => 'paginaWebcam',
        'mappa.php' => 'paginaMappa',
    ];

    /** Espressione regolare per le rotte: pagina principale (anche index.*) e sottopagine. */
    public const ESPRESSIONE_PAGINE = 'index\.(php|html?)|RiepilogoMensileDropedia\.php|RiepilogoAnnualeDropedia\.php|GraficiStazioneDropedia\.php|webcams\.php|mappa\.php';

    public function __construct(
        private readonly SorgenteDati $sorgente,
        private readonly Indirizzi $indirizzi,
        private readonly Grafici $grafici,
        private readonly ImmaginiWebcam $immaginiWebcam,
    ) {}

    /** /stazione/{id}/{pagina?} */
    public function mostra(Stazione $stazione, ?string $pagina = null): View
    {
        return $this->smista($stazione, $pagina);
    }

    /**
     * /stazioni/{cartella}/{pagina?} : il vecchio indirizzo, che comuni ed enti linkano.
     *
     * Le cartelle statiche (pagine Davis caricate via FTP) in produzione le serve Apache direttamente.
     * Se la richiesta arriva comunque qui (per esempio con `php artisan serve`, che non apre index.htm
     * da solo), si restituisce il file della cartella.
     */
    public function perCartella(string $cartella, ?string $pagina = null): View|Response
    {
        $id = $this->indirizzi->idPerCartella($cartella);
        if ($id !== null) {
            return $this->smista(Stazione::findOrFail($id), $pagina);
        }

        if ($pagina === null) {
            foreach (['index.htm', 'index.html'] as $file) {
                $percorso = public_path('stazioni/'.$cartella.'/'.$file);
                if (is_file($percorso)) {
                    return response((string) file_get_contents($percorso), 200, ['Content-Type' => 'text/html']);
                }
            }
        }

        abort(404);
    }

    /** /StationsData/<Pagina>.php?idStazione=N : rimanda all'indirizzo attuale della stessa pagina. */
    public function vecchioUrl(Request $request, string $pagina): RedirectResponse
    {
        $id = filter_var($request->query('idStazione'), FILTER_VALIDATE_INT);
        abort_if($id === false || $id <= 0, 404);
        $stazione = Stazione::findOrFail($id);

        $sottopagina = $pagina === 'StationDropedia.php' ? '' : $pagina;

        return redirect()->to($this->indirizzi->url($stazione, $sottopagina), 301);
    }

    private function smista(Stazione $stazione, ?string $pagina): View
    {
        $metodo = self::SOTTOPAGINE[$pagina ?? ''] ?? 'pagina';

        return $this->{$metodo}($stazione);
    }

    private function pagina(Stazione $stazione): View
    {
        return view('stazioni.pagina', $this->datiComuni($stazione) + [
            'osservazione' => $this->sorgente->ultimaOsservazione($stazione->Id, $stazione->IdTipoLink),
            'riepilogo' => $this->sorgente->riepilogoGiorno($stazione->Id, $stazione->IdTipoLink),
            'aria' => $this->sorgente->ultimaQualitaAria($stazione->Id),
            'immagineStazione' => Stazione::urlImmagine($stazione->ImmagineStazione),
            'previsioni' => trim((string) $stazione->MeteoStazione) ?: null,
        ]);
    }

    private function riepilogoMensile(Stazione $stazione): View
    {
        return $this->riepilogo($stazione, Periodo::Mese);
    }

    private function riepilogoAnnuale(Stazione $stazione): View
    {
        return $this->riepilogo($stazione, Periodo::Anno);
    }

    private function riepilogo(Stazione $stazione, Periodo $periodo): View
    {
        $oggi = CarbonImmutable::now();

        return view('stazioni.riepilogo', $this->datiComuni($stazione) + [
            'periodo' => $periodo,
            'descrizionePeriodo' => $periodo->descrizione($oggi),
            'riepilogo' => $this->sorgente->riepilogoPeriodo($stazione->Id, $stazione->IdTipoLink, $periodo, $oggi),
            'urlStazione' => $this->indirizzi->url($stazione),
        ]);
    }

    private function paginaGrafici(Stazione $stazione): View
    {
        return view('stazioni.grafici', $this->datiComuni($stazione) + [
            'serie' => $this->grafici->perStazione($stazione->Id, $stazione->IdTipoLink),
            'urlStazione' => $this->indirizzi->url($stazione),
        ]);
    }

    private function paginaWebcam(Stazione $stazione): View
    {
        $gruppi = GruppoWebcam::query()
            ->where('id_stazione', $stazione->Id)
            ->orderByDesc('is_principale')->orderBy('id')
            ->with('webcams')
            ->get()
            ->map(fn (GruppoWebcam $g) => (object) [
                'nome' => Stazione::testoPulito($g->nome_menu),
                'webcams' => $g->webcams->map(fn ($w) => (object) ([
                    'nome' => Stazione::testoPulito($w->nome),
                ] + $this->immaginiWebcam->attuale($w))),
            ]);

        return view('stazioni.webcam', $this->datiComuni($stazione) + [
            'gruppi' => $gruppi,
            'urlStazione' => $this->indirizzi->url($stazione),
        ]);
    }

    /** Mappa: la live map di MeteoNetwork centrata sulla stazione, come il vecchio mappa.php. */
    private function paginaMappa(Stazione $stazione): View
    {
        /** @var array<int, string> $regioni */
        $regioni = config('stazioni.mappa.regioni', []);
        $parametri = http_build_query([
            're' => $regioni[$stazione->Id] ?? config('stazioni.mappa.regione', 'lmb'),
            'z' => config('stazioni.mappa.zoom', 12),
        ]).'&x='.number_format($stazione->Lat, 4, '.', '').';'.number_format($stazione->Lng, 4, '.', '');

        return view('stazioni.mappa', $this->datiComuni($stazione) + [
            'urlMappa' => rtrim((string) config('stazioni.mappa.url'), '/').'/index.php?'.$parametri,
            'urlStazione' => $this->indirizzi->url($stazione),
        ]);
    }

    /**
     * Dati di testata e menu comuni a tutte le pagine della stazione.
     *
     * @return array<string, mixed>
     */
    private function datiComuni(Stazione $stazione): array
    {
        $stazione->loadMissing('comune');

        return [
            'stazione' => $stazione,
            'comune' => Stazione::testoPulito($stazione->comune?->nome),
            'immagineComune' => Stazione::urlImmagine($stazione->Immagine),
            'urlEnte' => trim((string) $stazione->UrlEnte) ?: null,
            'altreStazioni' => $stazione->stessoComune()->map(fn (Stazione $s) => (object) [
                'nome' => Stazione::testoPulito($s->VoceMenu) ?: $s->nomeLeggibile(),
                'url' => $this->indirizzi->url($s),
            ]),
            'urlWebcam' => GruppoWebcam::query()->where('id_stazione', $stazione->Id)->exists()
                ? $this->indirizzi->url($stazione, 'webcams.php')
                : null,
            'riepiloghi' => [
                'Estremi mensili' => $this->indirizzi->url($stazione, 'RiepilogoMensileDropedia.php'),
                'Estremi annuali' => $this->indirizzi->url($stazione, 'RiepilogoAnnualeDropedia.php'),
                'Grafici' => $this->indirizzi->url($stazione, 'GraficiStazioneDropedia.php'),
                'Dati su mappa' => $this->indirizzi->url($stazione, 'mappa.php'),
            ],
        ];
    }
}
