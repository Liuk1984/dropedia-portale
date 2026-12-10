@extends('layouts.stazione')

@section('titolo', 'Dati su mappa - Stazione di '.$stazione->nomeLeggibile())

@section('contenuto')
    <p class="torna"><a href="{{ $urlStazione }}">Stazione meteorologica di {{ $stazione->nomeLeggibile() }}</a></p>

    <h2 class="sezione">Dati su mappa</h2>
    <div class="mappa">
        <iframe src="{{ $urlMappa }}" title="Live map MeteoNetwork intorno a {{ $stazione->nomeLeggibile() }}" loading="lazy"></iframe>
    </div>
    <p class="nota">Mappa in tempo reale delle stazioni della rete MeteoNetwork.
        <a href="{{ $urlMappa }}" target="_blank" rel="noopener">Apri a tutto schermo</a></p>

    @include('stazioni.parti.riepiloghi')
@endsection
