@extends('layouts.stazione')

@section('titolo', 'Grafici - Stazione di '.$stazione->nomeLeggibile())

@push('testa')
    <script src="{{ asset('vendor/echarts/echarts.common.min.js') }}" defer></script>
    <script src="{{ asset('vendor/echarts/langIT.js') }}" defer></script>
@endpush

@section('contenuto')
    <p class="torna"><a href="{{ $urlStazione }}">Stazione meteorologica di {{ $stazione->nomeLeggibile() }}</a></p>

    <h2 class="sezione">Grafici</h2>

    @if ($serie['grafici'] === [])
        <p class="nota">Nessun dato disponibile per questa stazione.</p>
    @else
        <p class="nota">
            Dati dal {{ $serie['da']->format('d/m/Y H:i') }} al {{ $serie['a']->format('d/m/Y H:i') }}.
            Con la rotella del mouse o due dita si ingrandisce un tratto del grafico.
        </p>
        <div class="grafici">
            @foreach ($serie['grafici'] as $g)
                <figure class="grafico">
                    <figcaption>{{ $g['titolo'] }} [{{ $g['unita'] }}]</figcaption>
                    <div class="grafico-area" id="grafico-{{ $g['id'] }}" role="img" aria-label="{{ $g['titolo'] }}"></div>
                </figure>
            @endforeach
        </div>
    @endif

    @include('stazioni.parti.riepiloghi')
@endsection

@push('script')
    <script type="application/json" id="dati-grafici">@json($serie['grafici'])</script>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const grafici = JSON.parse(document.getElementById('dati-grafici').textContent);
            const numero = (v, d = 1) => v === null || v === undefined ? '–'
                : Number(v).toLocaleString('it-IT', { minimumFractionDigits: d, maximumFractionDigits: d });
            const cardinali = { 0: 'N', 45: 'NE', 90: 'E', 135: 'SE', 180: 'S', 225: 'SW', 270: 'W', 315: 'NW', 360: 'N' };
            const blu = '#1f6eb6';

            const istanze = grafici.map((g) => {
                const el = document.getElementById('grafico-' + g.id);
                const chart = echarts.init(el, null, { locale: 'IT', renderer: 'svg' });
                const giornaliero = g.tipo === 'barre-giorno';
                const direzione = g.tipo === 'direzione';
                const decimali = g.unita === '%' || direzione ? 0 : 1;

                chart.setOption({
                    animation: false,
                    grid: { left: 52, right: 16, top: 14, bottom: 50 },
                    tooltip: {
                        trigger: direzione ? 'item' : 'axis',
                        valueFormatter: (v) => numero(v, decimali) + ' ' + g.unita,
                    },
                    xAxis: {
                        type: 'time',
                        axisLabel: { hideOverlap: true },
                    },
                    yAxis: direzione
                        ? { type: 'value', min: 0, max: 360, interval: 45,
                            axisLabel: { formatter: (v) => cardinali[v] ?? v } }
                        : { type: 'value', scale: g.unita !== 'mm' && g.unita !== 'mm/h',
                            axisLabel: { formatter: (v) => numero(v, Number.isInteger(v) ? 0 : 1) } },
                    dataZoom: [{ type: 'inside' }, { type: 'slider', height: 16, bottom: 6 }],
                    series: [{
                        name: g.titolo,
                        type: direzione ? 'scatter' : (g.tipo.startsWith('barre') ? 'bar' : 'line'),
                        data: g.punti,
                        color: blu,
                        symbolSize: direzione ? 4 : undefined,
                        showSymbol: false,
                        barMaxWidth: giornaliero ? 14 : 4,
                        lineStyle: { width: 1.5 },
                    }],
                });

                return chart;
            });

            window.addEventListener('resize', () => istanze.forEach((c) => c.resize()));
        });
    </script>
@endpush
