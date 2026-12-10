<?php

namespace App\Models\Anagrafica;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Gruppo di webcam mostrato nella pagina webcams.php di una stazione (tabella gruppi_webcam).
 * Con id_stazione -1 il gruppo non è collegato a nessuna stazione e non compare nel sito.
 *
 * @property int $id
 * @property string $nome_gruppo
 * @property string $nome_menu
 * @property int $id_stazione
 * @property bool $is_principale
 */
class GruppoWebcam extends Model
{
    protected $connection = 'dropediarete_anagrafica';

    protected $table = 'gruppi_webcam';

    public $timestamps = false;

    protected $fillable = ['nome_gruppo', 'nome_menu', 'id_stazione', 'is_principale'];

    protected function casts(): array
    {
        return ['id_stazione' => 'integer', 'is_principale' => 'boolean'];
    }

    /** @return BelongsTo<Stazione, $this> */
    public function stazione(): BelongsTo
    {
        return $this->belongsTo(Stazione::class, 'id_stazione', 'Id');
    }

    /** @return HasMany<Webcam, $this> */
    public function webcams(): HasMany
    {
        return $this->hasMany(Webcam::class, 'id_gruppo');
    }
}
