<?php

namespace App\Stazioni;

use App\Models\Legacy\Stazione;

/**
 * Indirizzi pubblici delle stazioni: le vecchie pagine /stazioni/<cartella>/ (config/stazioni.php)
 * restano l'indirizzo principale; le stazioni senza cartella usano /stazione/<id>.
 */
final class Indirizzi
{
    /** @param  array<string, int>  $cartelle */
    public function __construct(private readonly array $cartelle) {}

    public static function daConfigurazione(): self
    {
        /** @var array<string, int> $cartelle */
        $cartelle = config('stazioni.cartelle', []);

        return new self($cartelle);
    }

    /** Id della stazione di una cartella; il confronto ignora le maiuscole, come Apache su Windows. */
    public function idPerCartella(string $cartella): ?int
    {
        foreach ($this->cartelle as $nome => $id) {
            if (strcasecmp($nome, $cartella) === 0) {
                return $id;
            }
        }

        return null;
    }

    /** Prima cartella associata alla stazione, se c'è. */
    public function cartellaPer(int $idStazione): ?string
    {
        $cartella = array_search($idStazione, $this->cartelle, true);

        return $cartella === false ? null : $cartella;
    }

    /** URL della pagina della stazione, eventualmente di una sua sottopagina (es. RiepilogoMensileDropedia.php). */
    public function url(Stazione|int $stazione, string $pagina = ''): string
    {
        $id = $stazione instanceof Stazione ? $stazione->Id : $stazione;
        $cartella = $this->cartellaPer($id);

        if ($cartella === null) {
            return route('stazione', ['stazione' => $id]).($pagina === '' ? '' : '/'.$pagina);
        }

        return url('stazioni/'.$cartella.'/'.$pagina);
    }
}
