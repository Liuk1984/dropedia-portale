<?php

namespace App\Models\Anagrafica;

use App\Models\Legacy\Webcam as WebcamLegacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Webcam modificabile dal pannello (tabella webcams). Le pagine pubbliche usano App\Models\Legacy\Webcam.
 *
 * tipo_webcam 2: immagine con nome fisso che la telecamera sovrascrive (percorso_fisso, un URL).
 * tipo_webcam 1: si mostra il file più recente della cartella stazioni/<percorso>, dove [DATA] è la data di oggi.
 *
 * @property int $id
 * @property int $id_stazione
 * @property string $percorso
 * @property string $nome
 * @property string|null $note
 * @property string $placeholder
 * @property int $tipo_stazione
 * @property int $tipo_webcam
 * @property string $percorso_fisso
 * @property bool $is_principale
 * @property int $id_gruppo
 */
class Webcam extends Model
{
    public const TIPI = [
        2 => 'Immagine con nome fisso (la telecamera la sovrascrive)',
        1 => 'Immagine più recente della cartella',
    ];

    protected $connection = 'dropediarete_anagrafica';

    protected $table = 'webcams';

    public $timestamps = false;

    protected $fillable = ['id_stazione', 'percorso', 'nome', 'note', 'tipo_webcam', 'percorso_fisso', 'is_principale', 'id_gruppo'];

    /** Colonne NOT NULL che il pannello non mostra o che possono restare vuote. */
    protected $attributes = [
        'percorso' => '',
        'percorso_fisso' => '',
        'placeholder' => ' ',
        'tipo_stazione' => 1,
    ];

    protected function casts(): array
    {
        return [
            'id_stazione' => 'integer',
            'tipo_webcam' => 'integer',
            'is_principale' => 'boolean',
            'id_gruppo' => 'integer',
        ];
    }

    public function setAttribute($key, $value)
    {
        if ($value === null && in_array($key, ['percorso', 'percorso_fisso'], true)) {
            $value = '';
        }

        return parent::setAttribute($key, $value);
    }

    /** @return BelongsTo<Stazione, $this> */
    public function stazione(): BelongsTo
    {
        return $this->belongsTo(Stazione::class, 'id_stazione', 'Id');
    }

    /** @return BelongsTo<GruppoWebcam, $this> */
    public function gruppo(): BelongsTo
    {
        return $this->belongsTo(GruppoWebcam::class, 'id_gruppo');
    }

    /** La stessa webcam come la vede il sito pubblico (per l'anteprima con App\Stazioni\ImmaginiWebcam). */
    public function comeNelSito(): WebcamLegacy
    {
        return (new WebcamLegacy)->forceFill($this->getAttributes());
    }
}
