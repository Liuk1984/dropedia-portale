<?php

namespace App\View;

use App\Models\Pagina;
use App\Models\VoceMenu;
use App\Stazioni\Indirizzi;
use App\Stazioni\StazioniDismesse;
use Illuminate\Database\QueryException;
use Illuminate\View\View;

/** Dati del menu comune a tutte le pagine: stazioni per zona e pagine di contenuto. */
final class MenuComposer
{
    /** @var array{menuStazioni: array<string, list<object>>, menuPagine: mixed}|null calcolati una volta per richiesta (home e layout) */
    private ?array $dati = null;

    public function __construct(
        private readonly Indirizzi $indirizzi,
        private readonly StazioniDismesse $dismesse,
    ) {}

    /**
     * Zone e voci dal DB (tabella voci_menu, gestita dal pannello), nell'ordine scelto; la zona segue la
     * sua prima voce. Se la tabella è vuota o manca, si usa config('stazioni.menu').
     *
     * @return array<string, array<string, string>>
     */
    private function zone(): array
    {
        try {
            $voci = VoceMenu::query()->orderBy('ordine')->orderBy('id')->get();
        } catch (QueryException) {
            $voci = collect();
        }

        if ($voci->isEmpty()) {
            /** @var array<string, array<string, string>> */
            return (array) config('stazioni.menu', []);
        }

        $zone = [];
        foreach ($voci as $voce) {
            $zone[$voce->zona][$voce->cartella] = $voce->etichetta;
        }

        return $zone;
    }

    public function compose(View $view): void
    {
        $view->with($this->dati ??= $this->calcola());
    }

    /** @return array{menuStazioni: array<string, list<object>>, menuPagine: mixed} */
    private function calcola(): array
    {
        $menuStazioni = [];
        foreach ($this->zone() as $zona => $stazioni) {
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

        return [
            'menuStazioni' => $menuStazioni,
            'menuPagine' => Pagina::query()->pubblicate()->where('nel_menu', true)->orderBy('ordine_menu')->get(['slug', 'titolo']),
        ];
    }
}
