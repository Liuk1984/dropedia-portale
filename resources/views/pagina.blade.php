@extends('layouts.dropedia')

@section('titolo', $pagina->titolo)

@section('contenuto')
    <article class="contenuto-pagina">
        <h1>{{ $pagina->titolo }}</h1>
        {{-- Contenuto già ripulito al salvataggio da App\Contenuti\PulisciHtml (modello Pagina) --}}
        {!! $pagina->contenuto !!}
    </article>
@endsection
