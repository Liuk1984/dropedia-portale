<?php

namespace App\Http\Controllers;

use App\Models\Pagina;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Pagine di contenuto agli indirizzi del vecchio WordPress: /<slug>.htm */
class PaginaController extends Controller
{
    /** Vecchie pagine WordPress senza contenuto utile => pagina che le sostituisce. */
    public const VECCHI_SLUG = [
        'home' => 'home',
        'portfolio' => 'home',
        'news' => 'home',
        'stazioni-meteo' => 'home',
        'dropedia' => 'chi-siamo',
    ];

    /** ID delle vecchie pagine WordPress (?page_id=N, ?p=N) => slug attuale. */
    public const VECCHI_ID = [
        54 => 'home', 23 => 'chi-siamo', 29 => 'i-nostri-servizi', 36 => 'home', 45 => 'home', 123 => 'chi-siamo', 129 => 'home',
    ];

    public function mostra(string $slug): View|RedirectResponse
    {
        if (isset(self::VECCHI_SLUG[$slug])) {
            return redirect()->to(self::urlSlug(self::VECCHI_SLUG[$slug]), 301);
        }

        $pagina = Pagina::query()->pubblicate()->where('slug', $slug)->firstOrFail();

        return view('pagina', ['pagina' => $pagina]);
    }

    public static function urlSlug(string $slug): string
    {
        return $slug === 'home' ? url('/') : url($slug.'.htm');
    }
}
