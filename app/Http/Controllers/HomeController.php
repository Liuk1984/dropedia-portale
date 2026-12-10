<?php

namespace App\Http\Controllers;

use App\Dati\SorgenteDati;
use App\Models\Legacy\Stazione;
use App\Stazioni\Indirizzi;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /** Dopo quante ore senza dati una stazione viene segnalata come ferma. */
    private const ORE_PRIMA_DI_FERMA = 2;

    public function __invoke(SorgenteDati $sorgente, Indirizzi $indirizzi): View
    {
        $adesso = CarbonImmutable::now();

        $righe = Stazione::query()
            ->with('comune')
            ->where('HasPage', 1)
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

        return view('home', ['righe' => $righe]);
    }
}
