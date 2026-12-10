<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titolo', 'Dropedia') - Dropedia</title>
    <link rel="stylesheet" href="{{ asset('css/dropedia.css') }}">
    @stack('testa')
</head>
<body>
<div class="contenitore">
    <div class="barra-alta"></div>
    <div class="testata-riga">
        <a class="testata" href="{{ url('/') }}"><span>Dropedia</span></a>
        @yield('ente')
    </div>
    <nav class="menu">
        <a href="{{ url('/') }}" @class(['attiva' => request()->is('/')])>Monitoraggio meteo-climatico</a>
        @yield('menu')
    </nav>
    @yield('sottomenu')
    <main>
        @yield('contenuto')
    </main>
    <footer>Dropedia - Monitoraggio meteo-climatico</footer>
</div>
@stack('script')
</body>
</html>
