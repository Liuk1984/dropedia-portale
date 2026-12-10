<?php

namespace App\Models\Anagrafica;

use App\Models\Legacy\Comune;
use App\Models\Legacy\Stazione as StazioneLegacy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Anagrafica di una stazione, MODIFICABILE dal pannello (tabella StazioniDropedia di dropediarete).
 *
 * Usa la connessione `dropediarete_anagrafica`, che in produzione ha un utente MySQL dedicato con i
 * permessi di scrittura solo sulle tabelle dell'anagrafica. Le pagine pubbliche usano invece
 * App\Models\Legacy\Stazione, in sola lettura. Le stazioni non si cancellano: si segnano come dismesse.
 *
 * @property int $Id
 * @property string $Nome
 * @property int $IdTipoLink
 * @property int $IdCitta
 * @property float $Lat
 * @property float $Lng
 * @property int $Alt
 * @property string $Link
 * @property string|null $Note
 * @property string $Immagine
 * @property string $ImmagineStazione
 * @property string $MeteoStazione
 * @property string $UrlEnte
 * @property bool $HasPage
 * @property bool $monitored
 * @property string $link_nominale
 * @property string $VoceMenu
 * @property bool $HasUv
 * @property bool $HasRadSol
 * @property bool $Dismessa
 */
class Stazione extends Model
{
    protected $connection = 'dropediarete_anagrafica';

    protected $table = 'StazioniDropedia';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    /**
     * Tipi di collegamento (IdTipoLink) presenti nel DB e come il portale legge i loro dati.
     * 4 e -2 non hanno un lettore né nel vecchio codice né nel nuovo: le loro stazioni non mostrano dati.
     */
    public const TIPI_COLLEGAMENTO = [
        1 => '1 - File XML',
        2 => '2 - File TXT',
        3 => '3 - File TXT',
        4 => '4 - Nessun dato letto dal portale',
        5 => '5 - WeatherLink v2',
        6 => '6 - WeatherLink v1 (non più attivo)',
        7 => '7 - WeatherLink v2',
        -2 => '-2 - Nessun dato letto dal portale',
    ];

    protected $fillable = [
        'Nome', 'IdTipoLink', 'IdCitta', 'Lat', 'Lng', 'Alt', 'Link', 'Note', 'Immagine', 'ImmagineStazione',
        'MeteoStazione', 'UrlEnte', 'HasPage', 'monitored', 'link_nominale', 'VoceMenu', 'HasUv', 'HasRadSol', 'Dismessa',
    ];

    /** Valori predefiniti delle colonne NOT NULL che il modulo può lasciare vuote. */
    protected $attributes = [
        'Link' => '',
        'Immagine' => '',
        'ImmagineStazione' => '',
        'MeteoStazione' => '',
        'UrlEnte' => '',
        'link_nominale' => '',
        'VoceMenu' => '',
        'IdTemplate' => 1,
    ];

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
            'Dismessa' => 'boolean',
        ];
    }

    /**
     * `monitored` è un BIT(1): MySQL lo restituisce come numero o come byte ("\x01") secondo il driver, e
     * per scriverlo serve un intero (la stringa '1' sarebbe il byte 0x31, fuori misura per BIT(1)).
     *
     * @return Attribute<bool, int>
     */
    protected function monitored(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $valore): bool => is_string($valore) && strlen($valore) === 1 && ! ctype_digit($valore)
                ? ord($valore) === 1
                : (int) $valore === 1,
            set: fn (mixed $valore): int => filter_var($valore, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
        );
    }

    /** Colonne di testo NOT NULL: un campo lasciato vuoto nel modulo si salva come stringa vuota. */
    public const TESTI_NON_NULL = ['Link', 'Immagine', 'ImmagineStazione', 'MeteoStazione', 'UrlEnte', 'link_nominale', 'VoceMenu'];

    public function setAttribute($key, $value)
    {
        if ($value === null && in_array($key, self::TESTI_NON_NULL, true)) {
            $value = '';
        }

        return parent::setAttribute($key, $value);
    }

    /** @return BelongsTo<Comune, $this> */
    public function comune(): BelongsTo
    {
        return $this->belongsTo(Comune::class, 'IdCitta', 'id');
    }

    public function nomeLeggibile(): string
    {
        return StazioneLegacy::testoPulito($this->Nome);
    }
}
