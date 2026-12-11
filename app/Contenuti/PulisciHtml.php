<?php

namespace App\Contenuti;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Ripulisce l'HTML delle pagine di contenuto prima di salvarlo.
 *
 * Tiene solo gli elementi sicuri (paragrafi, titoli, elenchi, grassetto, link, immagini, tabelle…) e
 * toglie script, iframe, moduli, gestori di eventi (onclick, onerror…), link javascript: e gli
 * attributi `style`. Senza `style` non si può più nascondere un link come fecero gli intrusi nel
 * vecchio WordPress (Documentazione/08). Resta `class`, per le poche classi del foglio di stile.
 */
class PulisciHtml
{
    private readonly HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $this->sanitizer = new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowAttribute('class', '*')
                ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
                ->allowRelativeLinks()
                ->allowMediaSchemes(['http', 'https'])
                ->allowRelativeMedias()
                ->withMaxInputLength(500_000),
        );
    }

    public function pulisci(?string $html): string
    {
        return $this->sanitizer->sanitize((string) $html);
    }
}
