<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Registro degli allarmi: uno per ogni avviso mandato (o che sarebbe stato mandato, se prova).
 *
 * @property int $id
 * @property int $regola_id
 * @property int $id_stazione
 * @property float $valore
 * @property Carbon $misurato_alle
 * @property Carbon $inviato_alle
 * @property string $tipo 'avviso' oppure 'conferma'
 * @property string $testo
 * @property int $sms_destinatari
 * @property int $email_destinatari
 * @property bool $prova
 * @property string|null $esito
 * @property-read RegolaAllarme|null $regola
 */
class AllarmeInviato extends Model
{
    public const AVVISO = 'avviso';

    public const CONFERMA = 'conferma';

    protected $table = 'allarmi_inviati';

    protected $fillable = ['regola_id', 'id_stazione', 'valore', 'misurato_alle', 'inviato_alle', 'tipo', 'testo',
        'sms_destinatari', 'email_destinatari', 'prova', 'esito'];

    protected function casts(): array
    {
        return [
            'valore' => 'float',
            'misurato_alle' => 'datetime',
            'inviato_alle' => 'datetime',
            'prova' => 'boolean',
        ];
    }

    /** @return BelongsTo<RegolaAllarme, $this> */
    public function regola(): BelongsTo
    {
        return $this->belongsTo(RegolaAllarme::class, 'regola_id');
    }
}
