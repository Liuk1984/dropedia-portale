<?php

namespace App\Models\Legacy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Webcam (tabella webcams di dropediarete).
 *
 * tipo_webcam 2: immagine con nome fisso che la telecamera sovrascrive (percorso_fisso, un URL).
 * tipo_webcam 1: si mostra il file più recente della cartella stazioni/<percorso>, dove [DATA] è la data di oggi.
 *
 * @property int $id
 * @property int $id_stazione
 * @property string $percorso
 * @property string $nome
 * @property int $tipo_webcam
 * @property string $percorso_fisso
 * @property bool $is_principale
 * @property int $id_gruppo
 */
class Webcam extends Model
{
    use SolaLettura;

    protected $connection = 'dropediarete';

    protected $table = 'webcams';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'id_stazione' => 'integer',
            'tipo_webcam' => 'integer',
            'is_principale' => 'boolean',
            'id_gruppo' => 'integer',
        ];
    }

    /** @return BelongsTo<GruppoWebcam, $this> */
    public function gruppo(): BelongsTo
    {
        return $this->belongsTo(GruppoWebcam::class, 'id_gruppo');
    }
}
