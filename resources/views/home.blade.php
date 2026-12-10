@extends('layouts.dropedia')

@section('titolo', 'Monitoraggio meteo-climatico')

@section('contenuto')
    @if ($pagina)
        <article class="contenuto-pagina">
            <h1>{{ $pagina->titolo }}</h1>
            {{-- Contenuto scritto dal seeder (testi controllati a mano): vedi database/seeders/PagineSeeder.php --}}
            {!! $pagina->contenuto !!}
        </article>
    @endif

    <h2 class="sezione" id="stazioni">Stazioni meteorologiche: ultimi dati</h2>

    @if ($righe->isEmpty())
        <p>Nessuna stazione con pagina pubblica.</p>
    @else
        <table class="dati">
            <thead>
            <tr>
                <th>Stazione</th>
                <th>Comune</th>
                <th>Ultimo dato</th>
                <th class="numero">Temperatura</th>
                <th class="numero">Umidità</th>
                <th class="numero">Pioggia oggi</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($righe as $r)
                <tr>
                    <td><a href="{{ $r->url }}">{{ $r->stazione->nomeLeggibile() }}</a></td>
                    <td>{{ $r->stazione->comune?->nome }}</td>
                    <td @class(['ferma' => $r->ferma])>
                        {{ $r->osservazione?->dataOra?->format('d/m/Y H:i') ?? 'nessun dato' }}
                    </td>
                    <td class="numero">{{ \App\Support\Formato::numero($r->osservazione?->temperatura, ' °C') }}</td>
                    <td class="numero">{{ \App\Support\Formato::numero($r->osservazione?->umidita, ' %', 0) }}</td>
                    <td class="numero">{{ \App\Support\Formato::numero($r->osservazione?->pioggia, ' mm') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="nota">In rosso le stazioni senza dati da almeno 2 ore.</p>
    @endif
@endsection
