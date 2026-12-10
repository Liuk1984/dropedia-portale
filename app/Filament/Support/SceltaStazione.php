<?php

namespace App\Filament\Support;

use App\Models\Anagrafica\Stazione;
use Filament\Forms\Components\Select;

/** Campo di scelta della stazione, uguale in tutte le risorse del pannello. */
final class SceltaStazione
{
    /** Valore usato nel vecchio DB per "nessuna stazione" (webcam e gruppi non collegati). */
    public const NESSUNA = -1;

    public static function make(string $campo, bool $ancheNessuna = false): Select
    {
        return Select::make($campo)
            ->label('Stazione')
            ->required()
            ->searchable()
            ->options(fn (): array => self::opzioni($ancheNessuna));
    }

    /** @return array<int, string> */
    public static function opzioni(bool $ancheNessuna = false): array
    {
        $opzioni = Stazione::query()->orderBy('Nome')->get(['Id', 'Nome', 'Dismessa'])
            ->mapWithKeys(fn (Stazione $s): array => [
                $s->Id => $s->nomeLeggibile().' (n. '.$s->Id.')'.($s->Dismessa ? ' - dismessa' : ''),
            ])->all();

        return $ancheNessuna ? [self::NESSUNA => 'Nessuna stazione'] + $opzioni : $opzioni;
    }

    public static function nome(?Stazione $stazione, int $id): string
    {
        if ($id === self::NESSUNA) {
            return 'Nessuna stazione';
        }

        return $stazione?->nomeLeggibile() ?? 'Stazione n. '.$id.' (non trovata)';
    }
}
