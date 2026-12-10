<?php

namespace App\Models\Legacy;

use App\Dati\TipoSorgente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stazione della rete Dropedia (tabella StazioniDropedia di dropediarete).
 *
 * @property int $Id
 * @property string $Nome
 * @property int $IdTipoLink
 * @property int $IdCitta
 * @property float $Lat
 * @property float $Lng
 * @property int $Alt
 * @property bool $HasPage
 * @property bool $HasUv
 * @property bool $HasRadSol
 */
class Stazione extends Model
{
    use SolaLettura;

    protected $connection = 'dropediarete';

    protected $table = 'StazioniDropedia';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'IdTipoLink' => 'integer',
            'IdCitta' => 'integer',
            'Lat' => 'float',
            'Lng' => 'float',
            'Alt' => 'integer',
            'HasPage' => 'boolean',
            'HasUv' => 'boolean',
            'HasRadSol' => 'boolean',
        ];
    }

    /** @return BelongsTo<Comune, $this> */
    public function comune(): BelongsTo
    {
        return $this->belongsTo(Comune::class, 'IdCitta', 'id');
    }

    public function sorgente(): TipoSorgente
    {
        return TipoSorgente::daIdTipoLink($this->IdTipoLink);
    }

    /**
     * `monitored` è un BIT(1): lo si confronta come numero.
     *
     * @param  Builder<Stazione>  $query
     */
    public function scopeMonitorate(Builder $query): void
    {
        $query->whereRaw('monitored = 1');
    }
}
