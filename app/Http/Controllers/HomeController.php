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

    public function __invoke(Request $request, SorgenteDati $sorgente, Indirizzi $indirizzi, StazioniDismesse $dismesse): View|RedirectResponse
    {
        // Vecchi link di WordPress: /?page_id=N e /?p=N
        $vecchioId = filter_var($request->query('page_id', $request->query('p')), FILTER_VALIDATE_INT);
        if ($vecchioId !== false) {
            $slug = PaginaController::VECCHI_ID[$vecchioId] ?? 'home';

            return redirect()->to(PaginaController::urlSlug($slug), 301);
        }

        $adesso = CarbonImmutable::now();

        $righe = Stazione::query()
            ->with('comune')
            ->where('HasPage', 1)
            ->whereNotIn('Id', $dismesse->ids())
            ->orderBy('Nome')
            ->get()
            ->map(function (Stazione $s) use ($sorgente, $indirizzi, $adesso) {
                $o = $sorgente->ultimaOsservazione($s->Id, $s->IdTipoLink);

                return (object) [
                    'stazione' => $s,
                    'url' => $indirizzi->url($s),
                    'osservazione' => $o,
                    'ferma' => $o?->dataOra === null || $o->dataOra->diffInHours($adesso) >= self::ORE_PRIMA_DI_FERMA,
                ];
            });

        return view('home', [
            'righe' => $righe,
            'pagina' => Pagina::query()->pubblicate()->where('slug', 'home')->first(),
        ]);
    }
}
