<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titolo', 'Dropedia') - Dropedia</title>
    <link rel="icon" href="{{ asset('wp-content/uploads/2011/10/drop_favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/dropedia.css') }}">
    @stack('testa')
</head>
<body>
<div class="contenitore">
    <div class="barra-alta">
        <a class="icona-posta" href="mailto:info@dropedia.it" title="Scrivi a Dropedia">
            <img src="{{ asset('wp-content/uploads/2011/10/mail_icon.png') }}" alt="Email" width="28" height="28">
        </a>
        <form class="cerca-alto" action="{{ url('/') }}#stazioni" method="get" role="search">
            <input type="search" name="cerca" placeholder="Cerca una stazione" aria-label="Cerca una stazione">
        </form>
    </div>
    <div class="testata-riga">
        <a class="testata" href="{{ url('/') }}"><span>Dropedia</span></a>
        @yield('ente')
    </div>
    <nav class="menu">
        <a href="{{ url('/') }}" @class(['attiva' => request()->is('/')])>Home</a>
        @if ($menuStazioni !== [])
            <details class="tendina">
                <summary>Stazioni meteo</summary>
                <div class="tendina-zone">
                    @foreach ($menuStazioni as $zona => $stazioni)
                        <p class="tendina-zona">{{ $zona }}</p>
                        @foreach ($stazioni as $voce)
                            <a href="{{ $voce->url }}">{{ $voce->nome }}</a>
                        @endforeach
                    @endforeach
                </div>
            </details>
        @endif
        @foreach ($menuPagine as $voce)
            <a href="{{ $voce->url() }}" @class(['attiva' => request()->is($voce->slug.'.htm')])>{{ $voce->titolo }}</a>
        @endforeach
        @yield('menu')
    </nav>
    @yield('sottomenu')
    <main>
        @yield('contenuto')
    </main>
    <footer>
        <div>
            <p class="piede-titolo">Dropedia - monitoraggio meteo-climatico</p>
            <p>© {{ date('Y') }} Alessandro Ceppi e Giovanni Tesauro · <a href="mailto:info@dropedia.it">info@dropedia.it</a></p>
        </div>
        <p class="piede-destra"><a href="#">Torna su</a></p>
    </footer>
</div>
@stack('script')
</body>
</html>
