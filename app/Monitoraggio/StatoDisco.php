<?php

namespace App\Monitoraggio;

/** Esito del controllo di una cartella. */
final class StatoDisco
{
    public const OK = 'ok';

    public const AVVISO = 'avviso';

    public const CRITICO = 'critico';

    public const ILLEGGIBILE = 'illeggibile';

    public function __construct(
        public readonly string $cartella,
        public readonly string $livello,
        public readonly ?float $percentualeUsata = null,
        public readonly ?float $liberoGb = null,
        public readonly ?float $totaleGb = null,
    ) {}

    public function daSegnalare(): bool
    {
        return $this->livello !== self::OK;
    }

    public function descrizione(): string
    {
        if ($this->livello === self::ILLEGGIBILE) {
            return "{$this->cartella}: cartella non trovata o spazio non leggibile";
        }

        return sprintf(
            '%s: %s%% occupato, %s GB liberi su %s GB (%s)',
            $this->cartella,
            number_format((float) $this->percentualeUsata, 1, ',', '.'),
            number_format((float) $this->liberoGb, 1, ',', '.'),
            number_format((float) $this->totaleGb, 1, ',', '.'),
            $this->livello,
        );
    }
}
