<?php

namespace App\Models\Legacy;

use App\Dati\TipoSorgente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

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
 * @property string $Immagine
 * @property string $ImmagineStazione
 * @property string $MeteoStazione
 * @property string $UrlEnte
 * @property string $link_nominale
 * @property string $VoceMenu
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

    /** Nome da mostrare: alcuni nomi nel DB contengono entità HTML (`Libert&agrave;`) e spazi doppi. */
    public function nomeLeggibile(): string
    {
        return self::testoPulito((string) $this->Nome);
    }

    /** Testo del DB senza entità HTML né spazi doppi. */
    public static function testoPulito(?string $testo): string
    {
        $t = html_entity_decode((string) $testo, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $t));
    }

    /** URL completo di un'immagine salvata nel DB come percorso del vecchio sito (`/StationsData/Images/...`). */
    public static function urlImmagine(?string $percorso): ?string
    {
        $p = trim((string) $percorso);
        if ($p === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $p)) {
            return $p;
        }

        return rtrim((string) config('stazioni.url_vecchio_sito'), '/').'/'.ltrim($p, '/');
    }

    /**
     * Altre stazioni dello stesso comune (menu "Altre stazioni a …").
     *
     * @return Collection<int, Stazione>
     */
    public function stessoComune(): Collection
    {
        return self::query()
            ->where('IdCitta', $this->IdCitta)
            ->whereKeyNot($this->getKey())
            ->orderBy('Nome')
            ->get();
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
