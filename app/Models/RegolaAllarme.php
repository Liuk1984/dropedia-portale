<?php

namespace App\Models;

use App\Allarmi\Grandezza;
use App\Models\Anagrafica\Stazione;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Regola di allarme di un cliente: se la grandezza dell'ultima misura della stazione supera la soglia, si
 * mandano SMS (ai numeri_telefono della stazione) ed email (destinatari_email).
 *
 * Ripetizioni, come SendAlarmSmsSeregno.php: al primo superamento parte l'avviso; se entro
 * conferma_entro_minuti arriva un'altra misura oltre soglia parte la conferma, e poi silenzio per pausa_ore.
 * Senza conferma (null): un solo avviso e poi pausa_ore.
 *
 * @property int $id
 * @property string $nome
 * @property int $id_stazione
 * @property Grandezza $grandezza
 * @property string $confronto '>' oppure '<'
 * @property float $soglia
 * @property string $messaggio con {stazione}, {valore}, {soglia}, {unita}, {ora}
 * @property bool $sms
 * @property bool $email
 * @property string|null $destinatari_email uno per riga
 * @property int|null $conferma_entro_minuti
 * @property int $pausa_ore
 * @property int $misura_valida_minuti
 * @property bool $attiva
 * @property-read Stazione|null $stazione
 */
class RegolaAllarme extends Model
{
    protected $table = 'regole_allarme';

    protected $fillable = ['nome', 'id_stazione', 'grandezza', 'confronto', 'soglia', 'messaggio', 'sms', 'email',
        'destinatari_email', 'conferma_entro_minuti', 'pausa_ore', 'misura_valida_minuti', 'attiva'];

    protected function casts(): array
    {
        return [
            'id_stazione' => 'integer',
            'grandezza' => Grandezza::class,
            'soglia' => 'float',
            'sms' => 'boolean',
            'email' => 'boolean',
            'conferma_entro_minuti' => 'integer',
            'pausa_ore' => 'integer',
            'misura_valida_minuti' => 'integer',
            'attiva' => 'boolean',
        ];
    }

    public function superata(float $valore): bool
    {
        return $this->confronto === '<' ? $valore < $this->soglia : $valore > $this->soglia;
    }

    /** @return list<string> */
    public function indirizziEmail(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/[\s,;]+/', (string) $this->destinatari_email) ?: []),
            fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) !== false,
        ));
    }

    /** @return BelongsTo<Stazione, $this> */
    public function stazione(): BelongsTo
    {
        return $this->belongsTo(Stazione::class, 'id_stazione', 'Id');
    }

    /** @return HasMany<AllarmeInviato, $this> */
    public function invii(): HasMany
    {
        return $this->hasMany(AllarmeInviato::class, 'regola_id');
    }
}
