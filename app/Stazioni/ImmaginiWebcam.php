<?php

namespace App\Stazioni;

use App\Models\Legacy\Webcam;
use Carbon\CarbonImmutable;

/**
 * Trova l'immagine attuale di una webcam tra i file caricati via FTP in public/stazioni/.
 *
 * Gli URL salvati nel DB puntano a http://www.dropedia.it/stazioni/...: si servono dallo stesso sito,
 * così funzionano anche in https e in locale.
 */
final class ImmaginiWebcam
{
    private const ESTENSIONI = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function __construct(private readonly string $cartellaStazioni) {}

    public static function predefinita(): self
    {
        return new self(public_path('stazioni'));
    }

    /** @return array{url: ?string, aggiornata: ?CarbonImmutable} */
    public function attuale(Webcam $webcam, ?CarbonImmutable $oggi = null): array
    {
        $relativo = $webcam->tipo_webcam === 2
            ? $this->relativoDaUrl($webcam->percorso_fisso)
            : $this->piuRecente(str_replace('[DATA]', ($oggi ?? CarbonImmutable::now())->toDateString(), $webcam->percorso));

        if ($relativo === null) {
            // URL esterno o immagine non trovata: si usa l'indirizzo salvato, se è un URL
            $fisso = trim($webcam->percorso_fisso);

            return ['url' => $webcam->tipo_webcam === 2 && $fisso !== '' ? $fisso : null, 'aggiornata' => null];
        }

        $file = $this->cartellaStazioni.'/'.$relativo;
        $aggiornata = is_file($file) ? CarbonImmutable::createFromTimestamp((int) filemtime($file), date_default_timezone_get()) : null;

        return ['url' => url('stazioni/'.$relativo), 'aggiornata' => $aggiornata];
    }

    /** "http://www.dropedia.it/stazioni/x/nord.jpg" => "x/nord.jpg"; null se l'URL è di un altro sito. */
    private function relativoDaUrl(string $url): ?string
    {
        if (preg_match('#^https?://(www\.)?dropedia\.it/stazioni/(.+)$#i', trim($url), $m) !== 1) {
            return null;
        }

        return ltrim($m[2], '/');
    }

    /** Ultimo file immagine (per nome, come il vecchio scandir) nella cartella; null se non c'è. */
    private function piuRecente(string $cartella): ?string
    {
        $cartella = trim($cartella, '/');
        $percorso = $this->cartellaStazioni.'/'.$cartella;
        if ($cartella === '' || str_contains($cartella, '..') || ! is_dir($percorso)) {
            return null;
        }

        $immagini = array_filter(
            (array) scandir($percorso, SCANDIR_SORT_DESCENDING),
            fn ($f) => is_string($f) && in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), self::ESTENSIONI, true),
        );

        $ultima = reset($immagini);

        return $ultima === false ? null : $cartella.'/'.$ultima;
    }
}
