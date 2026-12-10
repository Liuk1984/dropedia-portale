<?php

use App\Dati\SorgenteDati;
use App\Dati\TipoSorgente;

it('sceglie la sorgente dal tipo di collegamento come le pagine /stazioni/', function (int $idTipoLink, TipoSorgente $attesa) {
    expect(TipoSorgente::daIdTipoLink($idTipoLink))->toBe($attesa);
})->with([
    'XML' => [1, TipoSorgente::Classica],
    'TXT' => [2, TipoSorgente::Classica],
    'TXT 3' => [3, TipoSorgente::Classica],
    'tipo 4' => [4, TipoSorgente::Classica],
    'WeatherLink v2' => [5, TipoSorgente::WeatherLinkV2],
    'WeatherLink v1' => [6, TipoSorgente::WeatherLinkV1],
    'WeatherLink v2 Monza' => [7, TipoSorgente::WeatherLinkV2],
]);

it('converte i gradi in punto cardinale con le soglie del vecchio codice', function (mixed $gradi, ?string $atteso) {
    expect(SorgenteDati::puntoCardinale($gradi))->toBe($atteso);
})->with([
    [0, 'N'], [22.4, 'N'], [22.5, 'NE'], [67.5, 'E'], [112.5, 'SE'], [157.5, 'S'],
    [202.5, 'SW'], [247.5, 'W'], [292.5, 'NW'], [314.9, 'NW'], [315, 'N'], [359, 'N'],
    ['200', 'S'], ['NNE', 'NNE'], [null, null], ['', null],
]);
