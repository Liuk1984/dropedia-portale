@extends('layouts.stazione')

@section('titolo', 'Webcam - Stazione di '.$stazione->nomeLeggibile())

@section('contenuto')
    <p class="torna"><a href="{{ $urlStazione }}">Stazione meteorologica di {{ $stazione->nomeLeggibile() }}</a></p>

    @forelse ($gruppi as $gruppo)
        <h2 class="sezione">{{ $gruppo->nome }}</h2>
        <div class="webcam-elenco">
            @foreach ($gruppo->webcams as $w)
                <figure class="webcam">
                    <figcaption>{{ $w->nome }}</figcaption>
                    @if ($w->url)
                        <a href="{{ $w->url }}" target="_blank" rel="noopener">
                            <img src="{{ $w->url }}" alt="Webcam {{ $w->nome }}" loading="lazy">
                        </a>
                        @if ($w->aggiornata)
                            <p @class(['nota', 'ferma' => $w->aggiornata->diffInHours() >= 3])>
                                Immagine del {{ $w->aggiornata->format('d/m/Y') }} alle {{ $w->aggiornata->format('H:i') }}
                            </p>
                        @endif
                    @else
                        <p class="nota">Immagine non disponibile.</p>
                    @endif
                </figure>
            @endforeach
        </div>
    @empty
        <h2 class="sezione">Webcam</h2>
        <p class="nota">Questa stazione non ha webcam.</p>
    @endforelse

    @include('stazioni.parti.riepiloghi')
@endsection
