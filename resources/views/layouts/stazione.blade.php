@extends('layouts.dropedia')

{{-- Testata (riquadro del comune) e menu comuni a tutte le pagine di una stazione --}}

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
    @if ($urlWebcam)
        <a href="{{ $urlWebcam }}" @class(['attiva' => url()->current() === $urlWebcam])>Webcam</a>
    @endif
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
