@extends('layouts.dropedia')

@section('titolo', $pagina->titolo)

@section('contenuto')
    <article class="contenuto-pagina">
        <h1>{{ $pagina->titolo }}</h1>
        {{-- Contenuto scritto dal seeder (testi controllati a mano): vedi database/seeders/PagineSeeder.php --}}
        {!! $pagina->contenuto !!}
    </article>
@endsection
