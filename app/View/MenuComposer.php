<?php

namespace App\View;

use App\Models\Pagina;
use App\Stazioni\Indirizzi;
use App\Stazioni\StazioniDismesse;
use Illuminate\View\View;

/** Dati del menu comune a tutte le pagine: stazioni per zona e pagine di contenuto. */
final class MenuComposer
{
    public function __construct(
        private readonly Indirizzi $indirizzi,
        private readonly StazioniDismesse $dismesse,
    ) {}

    public function compose(View $view): void
    {
        /** @var array<string, array<string, string>> $zone */
        $zone = config('stazioni.menu', []);

        $menuStazioni = [];
        foreach ($zone as $zona => $stazioni) {
            foreach ($stazioni as $cartella => $nome) {
                $id = $this->indirizzi->idPerCartella($cartella);
                if ($id !== null && $this->dismesse->contiene($id)) {
                    continue;
                }
                $menuStazioni[$zona][] = (object) [
                    'nome' => $nome,
                    // dinamiche: pagina del portale; statiche: la cartella con le pagine Davis
                    'url' => $id !== null ? $this->indirizzi->url($id) : url('stazioni/'.$cartella).'/',
                ];
            }
        }

        $view->with([
            'menuStazioni' => $menuStazioni,
            'menuPagine' => Pagina::query()->pubblicate()->where('nel_menu', true)->orderBy('ordine_menu')->get(['slug', 'titolo']),
        ]);
    }
}
