@php
    use App\Support\Formato as F;
    $o = $osservazione;
    $r = $riepilogo;
@endphp
@extends('layouts.dropedia')

@section('titolo', 'Stazione di '.$stazione->nomeLeggibile())

@section('ente')
    @if ($comune !== '' || $immagineComune)
        <div class="ente">
            <p class="ente-nome">Comune di {{ $comune }}</p>
            @if ($immagineComune)
                @if ($urlEnte)<a href="{{ $urlEnte }}" target="_blank" rel="noopener">@endif
                <img src="{{ $immagineComune }}" alt="{{ $comune }}">
                @if ($urlEnte)</a>@endif
            @endif
        </div>
    @endif
@endsection

@section('menu')
    @if ($altreStazioni->isNotEmpty())
        <details class="tendina">
            <summary>Altre stazioni a {{ $comune }}</summary>
            <div>
                @foreach ($altreStazioni as $altra)
                    <a href="{{ $altra->url }}">{{ $altra->nome }}</a>
                @endforeach
            </div>
        </details>
    @endif
@endsection

@section('sottomenu')
    <nav class="sottomenu">
        <a href="#stazione">Stazione meteorologica</a>
        @if ($previsioni)<a href="#previsioni">Previsioni</a>@endif
        <a href="#dati">Dati meteo attuali</a>
        <a href="#estremi">Estremi giornalieri</a>
        @if ($aria)<a href="#aria">Qualità dell'aria</a>@endif
        <a href="#riepilogo">Riepilogo dati</a>
    </nav>
@endsection

@section('contenuto')
    <section id="stazione" class="scheda-stazione">
        <div>
            <h1>Situazione meteoclimatica a {{ $stazione->nomeLeggibile() }}</h1>
            <p>
                {{ $stazione->nomeLeggibile() }} - lat: {{ number_format($stazione->Lat, 2, ',', '') }} N
                | long: {{ number_format($stazione->Lng, 2, ',', '') }} E
                | alt: {{ $stazione->Alt }} m s.l.m.
            </p>
            <p class="aggiornamento">
                @if ($o?->dataOra)
                    Data ultimo aggiornamento: {{ $o->dataOra->format('d/m/Y') }}, ore {{ $o->dataOra->format('H:i') }}
                    (dati aggiornati ogni 15 minuti)
                @else
                    Nessun dato disponibile per questa stazione.
                @endif
            </p>
        </div>
        @if ($immagineStazione)
            <a class="foto-stazione" href="{{ $immagineStazione }}" target="_blank" rel="noopener">
                <img src="{{ $immagineStazione }}" alt="Foto della stazione di {{ $stazione->nomeLeggibile() }}">
            </a>
        @endif
    </section>

    @if ($previsioni)
        <h2 class="sezione" id="previsioni">Previsioni su {{ $comune }}</h2>
        <div class="previsioni">
            <iframe src="{{ $previsioni }}" title="Previsioni su {{ $comune }}" loading="lazy"></iframe>
        </div>
    @endif

    <h2 class="sezione" id="dati">Dati meteo attuali</h2>
    <div class="riquadri">
        <x-riquadro titolo="Dati generali">
            <li>Temperatura: {{ F::numero($o?->temperatura, ' °C') }}</li>
            <li>Umidità: {{ F::numero($o?->umidita, ' %', 0) }}</li>
            <li>Pressione: {{ F::numero($o?->pressione, ' hPa') }}</li>
            @if ($stazione->HasRadSol)
                <li>Radiazione solare: {{ F::numero($o?->radiazioneSolare, ' W/m²') }}</li>
            @endif
            @if ($stazione->HasUv)
                <li>Radiazione UV: {{ F::numero($o?->uv, ' (indice)') }}</li>
            @endif
        </x-riquadro>
        <x-riquadro titolo="Precipitazioni">
            <li>Giornaliera: {{ F::numero($o?->pioggia, ' mm') }}</li>
            <li>Intensità: {{ F::numero($o?->intensitaPioggia, ' mm/h') }}</li>
        </x-riquadro>
        <x-riquadro titolo="Vento">
            <li>Attuale: {{ F::numero($o?->ventoVelocita, ' km/h') }}@if ($o?->ventoDirezione) da {{ $o->ventoDirezione }}@endif</li>
            <li>Wind chill: {{ F::numero($o?->windChill, ' °C') }}</li>
        </x-riquadro>
        <x-riquadro titolo="Parametri derivati">
            <li>Indice di calore: {{ F::numero($o?->heatIndex, ' °C') }}</li>
            <li>Punto di rugiada: {{ F::numero($o?->puntoRugiada, ' °C') }}</li>
        </x-riquadro>
    </div>

    <h2 class="sezione" id="estremi">Estremi giornalieri</h2>
    <div class="riquadri">
        <x-riquadro titolo="Temperatura e umidità">
            <li>Temperatura minima:<br>{{ F::numero($r?->temperaturaMin, ' °C') }}</li>
            <li>Temperatura massima:<br>{{ F::numero($r?->temperaturaMax, ' °C') }}</li>
            <li>Umidità minima:<br>{{ F::numero($r?->umiditaMin, ' %', 0) }}</li>
            <li>Umidità massima:<br>{{ F::numero($r?->umiditaMax, ' %', 0) }}</li>
        </x-riquadro>
        <x-riquadro titolo="Pressione e pioggia">
            <li>Pressione minima:<br>{{ F::numero($r?->pressioneMin, ' hPa') }}</li>
            <li>Pressione massima:<br>{{ F::numero($r?->pressioneMax, ' hPa') }}</li>
            <li>Intensità massima di pioggia:<br>{{ F::numero($r?->intensitaPioggiaMax, ' mm/h') }}</li>
        </x-riquadro>
        <x-riquadro :titolo="$stazione->HasRadSol ? 'Vento e radiazione' : 'Vento'">
            <li>Raffica massima:<br>{{ F::numero($r?->rafficaMax, ' km/h') }}</li>
            <li>Wind chill minimo:<br>{{ F::numero($r?->windChillMin, ' °C') }}</li>
            @if ($stazione->HasRadSol)
                <li>Radiazione solare massima:<br>{{ F::numero($r?->radiazioneSolareMax, ' W/m²') }}</li>
            @endif
            @if ($stazione->HasUv)
                <li>Radiazione UV massima:<br>{{ F::numero($r?->uvMax, ' (indice)') }}</li>
            @endif
        </x-riquadro>
        <x-riquadro titolo="Parametri derivati">
            <li>Indice di calore massimo:<br>{{ F::numero($r?->heatIndexMax, ' °C') }}</li>
            <li>Punto di rugiada minimo:<br>{{ F::numero($r?->puntoRugiadaMin, ' °C') }}</li>
            <li>Punto di rugiada massimo:<br>{{ F::numero($r?->puntoRugiadaMax, ' °C') }}</li>
        </x-riquadro>
    </div>

    @if ($aria)
        <h2 class="sezione" id="aria">Dati di qualità dell'aria</h2>
        <div class="riquadri">
            <x-riquadro titolo="Concentrazioni">
                <li>PM1:<br>{{ F::numero($aria->pm1, ' µg/m³', 2) }}</li>
                <li>PM2,5:<br>{{ F::numero($aria->pm25, ' µg/m³', 2) }}</li>
                <li>PM10:<br>{{ F::numero($aria->pm10, ' µg/m³', 2) }}</li>
            </x-riquadro>
            <x-riquadro titolo="Indice di qualità (AQI)">
                <li>Attuale:<br>{{ F::numero($aria->aqi, '', 2) }} @if ($aria->aqiDescrizione)({{ $aria->aqiDescrizione }})@endif</li>
                <li>Ultima ora:<br>{{ F::numero($aria->aqiUnOra, '', 2) }} @if ($aria->aqiUnOraDescrizione)({{ $aria->aqiUnOraDescrizione }})@endif</li>
                <li>Nowcast:<br>{{ F::numero($aria->aqiNowcast, '', 2) }} @if ($aria->aqiNowcastDescrizione)({{ $aria->aqiNowcastDescrizione }})@endif</li>
            </x-riquadro>
        </div>
    @endif

    <h2 class="sezione" id="riepilogo">Riepilogo dati</h2>
    <div class="riepiloghi">
        @foreach ($riepiloghi as $titolo => $url)
            <a href="{{ $url }}">{{ $titolo }}</a>
        @endforeach
    </div>
@endsection
