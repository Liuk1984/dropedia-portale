<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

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
 */
class Pagina extends Model
{
    protected $table = 'pagine';

    protected $fillable = ['slug', 'titolo', 'contenuto', 'nel_menu', 'ordine_menu', 'pubblicata'];

    protected function casts(): array
    {
        return ['nel_menu' => 'boolean', 'ordine_menu' => 'integer', 'pubblicata' => 'boolean'];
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
