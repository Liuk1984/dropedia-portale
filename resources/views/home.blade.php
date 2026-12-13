@extends('layouts.dropedia')

@section('titolo', 'Monitoraggio meteo-climatico')

@php use App\Support\Formato as F; @endphp

@section('contenuto')
<div class="home">
    <div class="home-principale">
        {{-- Riquadro in evidenza, come lo "slider" della vecchia home WordPress --}}
        <section class="vetrina">
            <div class="vetrina-scheda">
                <img src="{{ asset('wp-content/uploads/2011/10/drop_d_blu-150x150.png') }}" alt="" width="150" height="150">
                <div>
                    <h2>Dropedia</h2>
                    <p>La tua soluzione per il monitoraggio meteo-climatico: una rete di stazioni professionali,
                        dati aggiornati ogni pochi minuti e avvisi per gli eventi meteorologici intensi.</p>
                    <p class="vetrina-pulsanti">
                        <a class="pulsante" href="#stazioni">Le stazioni</a>
                        <a class="pulsante pulsante-chiaro" href="{{ url('chi-siamo.htm') }}">Chi siamo</a>
                    </p>
                </div>
            </div>
        </section>

        @if ($pagina)
            <article class="contenuto-pagina riquadro-home">
                <p class="titoletto">Home</p>
                <h1>{{ $pagina->titolo }}</h1>
                {{-- Contenuto ripulito da App\Contenuti\PulisciHtml quando si salva dal pannello --}}
                {!! $pagina->contenuto !!}
            </article>
        @endif

        <h2 class="sezione" id="stazioni">Stazioni meteorologiche: ultimi dati</h2>

        @if ($cerca !== '')
            <p class="filtro">
                Stazioni che contengono «{{ $cerca }}»: {{ $righe->count() + $inattive->count() }}.
                <a href="{{ url('/') }}#stazioni">Mostra tutte</a>
            </p>
        @endif

        @if ($righe->isEmpty() && $inattive->isEmpty())
            <p>Nessuna stazione trovata.</p>
        @else
            @if ($righe->isNotEmpty())
                @include('home.tabella', ['righe' => $righe])
                <p class="nota">In rosso le stazioni senza dati da almeno 2 ore.</p>
            @endif

            @if ($inattive->isNotEmpty())
                <details class="inattive" @if ($cerca !== '') open @endif>
                    <summary>Stazioni senza dati da più di 30 giorni ({{ $inattive->count() }})</summary>
                    @include('home.tabella', ['righe' => $inattive])
                </details>
            @endif
        @endif
    </div>

    <aside class="home-laterale">
        <section class="widget">
            <h3>Stato della rete</h3>
            <div class="widget-corpo">
                <p class="stato"><span class="pallino verde"></span> <strong>{{ $inLinea }}</strong> stazioni in linea</p>
                @if ($senzaDatiRecenti > 0)
                    <p class="stato"><span class="pallino rosso"></span> <strong>{{ $senzaDatiRecenti }}</strong> senza dati recenti</p>
                @endif
                @if ($aggiornamento)
                    <p class="nota">Ultimo dato ricevuto: {{ $aggiornamento->format('d/m/Y H:i') }}</p>
                @endif
            </div>
        </section>

        <section class="widget">
            <h3>Cerca una stazione</h3>
            <div class="widget-corpo">
                <form class="cerca" action="{{ url('/') }}#stazioni" method="get">
                    <input type="search" name="cerca" value="{{ $cerca }}" placeholder="Nome o comune" aria-label="Nome o comune della stazione">
                    <button type="submit">Cerca</button>
                </form>
            </div>
        </section>

        @if ($menuStazioni !== [])
            <section class="widget">
                <h3>Stazioni meteo</h3>
                <div class="widget-corpo">
                    @foreach ($menuStazioni as $zona => $stazioni)
                        <p class="widget-zona">{{ $zona }}</p>
                        <ul>
                            @foreach ($stazioni as $voce)
                                <li><a href="{{ $voce->url }}">{{ $voce->nome }}</a></li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="widget">
            <h3>Contatti</h3>
            <div class="widget-corpo">
                <p>Per informazioni su stazioni, consulenze e servizi:</p>
                <p><a href="mailto:info@dropedia.it">info@dropedia.it</a></p>
                <p><a href="{{ url('i-nostri-servizi.htm') }}">I nostri servizi</a></p>
            </div>
        </section>
    </aside>
</div>
@endsection
