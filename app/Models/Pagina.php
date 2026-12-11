<?php

namespace App\Models;

use App\Contenuti\PulisciHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pagina di contenuto del sito (DB portale).
 *
 * @property int $id
 * @property string $slug
 * @property string $titolo
 * @property string $contenuto HTML
 * @property bool $nel_menu
 * @property int $ordine_menu
 * @property bool $pubblicata
 * @property int|null $modificata_da
 * @property-read User|null $autore chi ha modificato per ultimo dal pannello
 * @property Carbon|null $updated_at
 */
class Pagina extends Model
{
    protected $table = 'pagine';

    protected $fillable = ['slug', 'titolo', 'contenuto', 'nel_menu', 'ordine_menu', 'pubblicata', 'modificata_da'];

    protected function casts(): array
    {
        return ['nel_menu' => 'boolean', 'ordine_menu' => 'integer', 'pubblicata' => 'boolean'];
    }

    /** Slug che non si possono usare: indirizzi del portale o vecchie pagine reindirizzate. */
    public const SLUG_RISERVATI = ['admin', 'stazioni', 'stazione', 'StationsData', 'livewire', 'storage', 'img', 'css', 'js', 'vendor',
        'portfolio', 'news', 'stazioni-meteo', 'dropedia', 'wp-content', 'wp-admin', 'wp-login'];

    /** Il contenuto passa sempre da PulisciHtml: nel database non entra HTML pericoloso, da qualunque parte arrivi. */
    public function setContenutoAttribute(?string $valore): void
    {
        $this->attributes['contenuto'] = app(PulisciHtml::class)->pulisci($valore);
    }

    /** @return BelongsTo<User, $this> */
    public function autore(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modificata_da');
    }

    /** @param  Builder<Pagina>  $query */
    public function scopePubblicate(Builder $query): void
    {
        $query->where('pubblicata', true);
    }

    /** Indirizzo pubblico: la home è "/", le altre "/<slug>.htm" come nel vecchio WordPress. */
    public function url(): string
    {
        return $this->slug === 'home' ? url('/') : url($this->slug.'.htm');
    }
}
