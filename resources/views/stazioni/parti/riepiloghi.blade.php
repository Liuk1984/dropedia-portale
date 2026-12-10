<h2 class="sezione" id="riepilogo">Riepilogo dati</h2>
<div class="riepiloghi">
    @foreach ($riepiloghi as $titolo => $url)
        <a href="{{ $url }}" @class(['attiva' => url()->current() === $url])>{{ $titolo }}</a>
    @endforeach
</div>
