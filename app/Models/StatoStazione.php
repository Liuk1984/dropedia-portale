<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Ultimo stato noto di una stazione per l'avviso delle stazioni ferme.
 *
 * @property int $id_stazione
 * @property Carbon|null $ultimo_dato
 * @property bool $ferma
 * @property Carbon|null $ferma_dal
 * @property Carbon $controllata_alle
 */
class StatoStazione extends Model
{
    protected $table = 'stato_stazioni';

    protected $primaryKey = 'id_stazione';

    public $incrementing = false;

    protected $fillable = ['id_stazione', 'ultimo_dato', 'ferma', 'ferma_dal', 'controllata_alle'];

    protected function casts(): array
    {
        return [
            'ultimo_dato' => 'datetime',
            'ferma' => 'boolean',
            'ferma_dal' => 'datetime',
            'controllata_alle' => 'datetime',
        ];
    }
}
