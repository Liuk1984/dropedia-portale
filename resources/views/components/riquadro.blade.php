@props(['titolo'])
<div class="riquadro">
    <h3>{{ $titolo }}</h3>
    <ul>
        {{ $slot }}
    </ul>
</div>
