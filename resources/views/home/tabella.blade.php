@php use App\Support\Formato as F; @endphp
<table class="dati">
    <thead>
    <tr>
        <th>Stazione</th>
        <th>Ultimo dato</th>
        <th class="numero">Temp.</th>
        <th class="numero">Umidità</th>
        <th class="numero">Pioggia oggi</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($righe as $r)
        <tr>
            <td>
                <a href="{{ $r->url }}">{{ $r->stazione->nomeLeggibile() }}</a>
                @if ($r->stazione->comune && $r->stazione->comune->nome !== $r->stazione->nomeLeggibile())
                    <span class="comune">{{ $r->stazione->comune->nome }}</span>
                @endif
            </td>
            <td @class(['ferma' => $r->ferma])>
                {{ $r->osservazione?->dataOra?->format('d/m/Y H:i') ?? 'nessun dato' }}
            </td>
            <td class="numero">{{ F::numero($r->osservazione?->temperatura, ' °C') }}</td>
            <td class="numero">{{ F::numero($r->osservazione?->umidita, ' %', 0) }}</td>
            <td class="numero">{{ F::numero($r->osservazione?->pioggia, ' mm') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
