<?php

namespace App\Models\Legacy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Gruppo di webcam mostrato nella pagina webcams.php di una stazione (tabella gruppi_webcam).
 *
 * @property int $id
 * @property string $nome_gruppo
 * @property string $nome_menu
 * @property int $id_stazione
 * @property bool $is_principale
 */
class GruppoWebcam extends Model
{
    use SolaLettura;

    protected $connection = 'dropediarete';

    protected $table = 'gruppi_webcam';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['id_stazione' => 'integer', 'is_principale' => 'boolean'];
    }

    /** @return HasMany<Webcam, $this> */
    public function webcams(): HasMany
    {
        return $this->hasMany(Webcam::class, 'id_gruppo')->orderByDesc('is_principale')->orderBy('id');
    }
}
