<?php

namespace App\Monitoraggio;

/** Confronta l'occupazione dei dischi con le soglie. */
class ControlloDisco
{
    public function __construct(
        private readonly LettoreDisco $lettore,
        private readonly int $sogliaAvviso,
        private readonly int $sogliaCritica,
    ) {}

    /**
     * @param  list<string>  $cartelle
     * @return list<StatoDisco>
     */
    public function controlla(array $cartelle): array
    {
        $esiti = [];

        foreach ($cartelle as $cartella) {
            $spazio = $this->lettore->spazio($cartella);

            if ($spazio === null) {
                $esiti[] = new StatoDisco($cartella, StatoDisco::ILLEGGIBILE);

                continue;
            }

            $usata = 100 * (1 - $spazio['libero'] / $spazio['totale']);
            $livello = match (true) {
                $usata >= $this->sogliaCritica => StatoDisco::CRITICO,
                $usata >= $this->sogliaAvviso => StatoDisco::AVVISO,
                default => StatoDisco::OK,
            };

            $esiti[] = new StatoDisco(
                $cartella,
                $livello,
                round($usata, 1),
                round($spazio['libero'] / 1024 ** 3, 1),
                round($spazio['totale'] / 1024 ** 3, 1),
            );
        }

        return $esiti;
    }
}
