<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Voce del menu "Stazioni meteo" (DB portale): una cartella di stazioni/ sotto una zona.
 * Per le cartelle dinamiche il link va alla pagina del portale, per le statiche alla cartella Davis.
 *
 * @property int $id
 * @property string $zona
 * @property string $etichetta
 * @property string $cartella
 * @property int $ordine
 */
class VoceMenu extends Model
{
    protected $table = 'voci_menu';

    protected $fillable = ['zona', 'etichetta', 'cartella', 'ordine'];

    protected function casts(): array
    {
        return ['ordine' => 'integer'];
    }

    /**
     * Cartelle che si possono mettere nel menu: le dinamiche (pagine del portale) e le statiche (pagine Davis).
     *
     * @return array<string, string>
     */
    public static function cartelleDisponibili(): array
    {
        $dinamiche = array_keys((array) config('stazioni.cartelle', []));
        $statiche = (array) config('stazioni.statiche', []);
        $tutte = [];
        foreach ($dinamiche as $c) {
            $tutte[(string) $c] = $c.' (pagina del portale)';
        }
        foreach ($statiche as $c) {
            $tutte[(string) $c] ??= $c.' (pagina Davis)';
        }
        ksort($tutte, SORT_FLAG_CASE | SORT_STRING);

        return $tutte;
    }
}
