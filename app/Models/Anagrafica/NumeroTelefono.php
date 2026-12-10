<?php

namespace App\Models\Anagrafica;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Numero di telefono che riceve gli SMS di allarme di una stazione (tabella numeri_telefono).
 * Lo leggono gli script SendAlarmSmsSeregno.php, SendAlarmSmsParchi.php e AllerteMonzaParco.php con
 * `SELECT * FROM numeri_telefono WHERE idStazione = ...`. Sono SIM aziendali dei clienti, riassegnate ogni anno.
 *
 * @property int $id_numero
 * @property string $numero
 * @property string $persona
 * @property int $idStazione
 */
class NumeroTelefono extends Model
{
    protected $connection = 'dropediarete_anagrafica';

    protected $table = 'numeri_telefono';

    protected $primaryKey = 'id_numero';

    public $timestamps = false;

    protected $fillable = ['numero', 'persona', 'idStazione'];

    protected function casts(): array
    {
        return ['idStazione' => 'integer'];
    }

    /** Il numero si salva senza spazi né trattini, come lo vuole il servizio SMS. */
    public function setNumeroAttribute(?string $valore): void
    {
        $this->attributes['numero'] = (string) preg_replace('/[\s\-\.\/]/', '', (string) $valore);
    }

    /** @return BelongsTo<Stazione, $this> */
    public function stazione(): BelongsTo
    {
        return $this->belongsTo(Stazione::class, 'idStazione', 'Id');
    }
}
