@php
    use App\Dati\Periodo;
    use App\Support\Formato as F;
    $r = $riepilogo;
    $titolo = $periodo === Periodo::Mese ? 'Estremi mensili' : 'Estremi annuali';
    $pioggia = $periodo === Periodo::Mese ? 'Precipitazione del mese' : "Precipitazione dell'anno";
@endphp
@extends('layouts.stazione')

@section('titolo', $titolo.' - Stazione di '.$stazione->nomeLeggibile())

@section('contenuto')
    <p class="torna"><a href="{{ $urlStazione }}">Stazione meteorologica di {{ $stazione->nomeLeggibile() }}</a></p>

    <h2 class="sezione">Dati meteo: {{ mb_strtolower($titolo) }} ({{ $descrizionePeriodo }})</h2>

    @if ($r === null)
        <p class="nota">Nessun dato disponibile per questo periodo.</p>
    @else
        <div class="riquadri">
            <x-riquadro titolo="Temperatura e umidità">
                <li>Temperatura minima:<br>{{ F::numero($r->temperaturaMin, ' °C') }}</li>
                <li>Temperatura massima:<br>{{ F::numero($r->temperaturaMax, ' °C') }}</li>
                <li>Umidità minima:<br>{{ F::numero($r->umiditaMin, ' %', 0) }}</li>
                <li>Umidità massima:<br>{{ F::numero($r->umiditaMax, ' %', 0) }}</li>
            </x-riquadro>
            <x-riquadro titolo="Pressione e pioggia">
                <li>Pressione minima:<br>{{ F::numero($r->pressioneMin, ' hPa') }}</li>
                <li>Pressione massima:<br>{{ F::numero($r->pressioneMax, ' hPa') }}</li>
                <li>Intensità massima di pioggia:<br>{{ F::numero($r->intensitaPioggiaMax, ' mm/h') }}</li>
                <li>{{ $pioggia }}:<br>{{ F::numero($r->pioggiaTotale, ' mm') }}</li>
            </x-riquadro>
            <x-riquadro :titolo="$stazione->HasRadSol ? 'Vento e radiazione' : 'Vento'">
                <li>Raffica massima:<br>{{ F::numero($r->rafficaMax, ' km/h') }}</li>
                <li>Wind chill minimo:<br>{{ F::numero($r->windChillMin, ' °C') }}</li>
                @if ($stazione->HasRadSol)
                    <li>Radiazione solare massima:<br>{{ F::numero($r->radiazioneSolareMax, ' W/m²') }}</li>
                @endif
                @if ($stazione->HasUv)
                    <li>Radiazione UV massima:<br>{{ F::numero($r->uvMax, ' (indice)') }}</li>
                @endif
            </x-riquadro>
            <x-riquadro titolo="Parametri derivati">
                <li>Indice di calore massimo:<br>{{ F::numero($r->heatIndexMax, ' °C') }}</li>
                <li>Punto di rugiada minimo:<br>{{ F::numero($r->puntoRugiadaMin, ' °C') }}</li>
                <li>Punto di rugiada massimo:<br>{{ F::numero($r->puntoRugiadaMax, ' °C') }}</li>
            </x-riquadro>
        </div>
    @endif

    @include('stazioni.parti.riepiloghi')
@endsection
