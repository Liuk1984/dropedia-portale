<?php

namespace App\Http\Controllers;

use App\Dati\SorgenteDati;
use App\Models\Legacy\Stazione;
use App\Models\Pagina;
use App\Stazioni\Indirizzi;
use App\Stazioni\StazioniDismesse;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** Dopo quante ore senza dati una stazione viene segnalata come ferma. */
    private const ORE_PRIMA_DI_FERMA = 2;

    /** Dopo quanti giorni senza dati una stazione finisce tra le "non attive", in fondo e chiuse. */
    private const GIORNI_PRIMA_DI_INATTIVA = 30;

    public function __invoke(Request $request, SorgenteDati $sorgente, Indirizzi $indirizzi, StazioniDismesse $dismesse): View|RedirectResponse
    {
        // Vecchi link di WordPress: /?page_id=N e /?p=N
        $vecchioId = filter_var($request->query('page_id', $request->query('p')), FILTER_VALIDATE_INT);
        if ($vecchioId !== false) {
            $slug = PaginaController::VECCHI_ID[$vecchioId] ?? 'home';

            return redirect()->to(PaginaController::urlSlug($slug), 301);
        }

        $adesso = CarbonImmutable::now();
        $cerca = trim((string) $request->query('cerca', ''));

        $righe = Stazione::query()
            ->with('comune')
            ->where('HasPage', 1)
            ->whereNotIn('Id', $dismesse->ids())
            ->orderBy('Nome')
            ->get()
            ->filter(fn (Stazione $s) => $cerca === ''
                || str_contains(mb_strtolower($s->nomeLeggibile().' '.$s->comune?->nome), mb_strtolower($cerca)))
            ->map(function (Stazione $s) use ($sorgente, $indirizzi, $adesso) {
                $o = $sorgente->ultimaOsservazione($s->Id, $s->IdTipoLink);

                return (object) [
                    'stazione' => $s,
                    'url' => $indirizzi->url($s),
                    'osservazione' => $o,
                    'ferma' => $o?->dataOra === null || $o->dataOra->diffInHours($adesso) >= self::ORE_PRIMA_DI_FERMA,
                    'inattiva' => $o?->dataOra === null || $o->dataOra->diffInDays($adesso) >= self::GIORNI_PRIMA_DI_INATTIVA,
                ];
            })
            ->values();

        [$inattive, $attive] = $righe->partition(fn (object $r) => $r->inattiva);

        return view('home', [
            'righe' => $attive->values(),
            'inattive' => $inattive->values(),
            'cerca' => $cerca,
            'inLinea' => $attive->where('ferma', false)->count(),
            'senzaDatiRecenti' => $attive->where('ferma', true)->count(),
            'aggiornamento' => $attive->pluck('osservazione.dataOra')->filter()->max(),
            'pagina' => Pagina::query()->pubblicate()->where('slug', 'home')->first(),
        ]);
    }
}
