<?php

namespace App\Mail;

use App\Monitoraggio\StatoDisco;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email di avviso del controllo giornaliero dello spazio su disco. */
class AvvisoSpazioDisco extends Mailable
{
    public readonly bool $critico;

    /** @param  list<StatoDisco>  $problemi */
    public function __construct(public readonly array $problemi)
    {
        $this->critico = array_filter($problemi, fn (StatoDisco $e) => $e->livello !== StatoDisco::AVVISO) !== [];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->critico ? '[CRITICO]' : '[AVVISO]').' Dropedia: spazio su disco');
    }

    public function content(): Content
    {
        $righe = array_map(fn (StatoDisco $e) => '<li>'.e($e->descrizione()).'</li>', $this->problemi);

        return new Content(htmlString: '<p>Controllo dello spazio su disco di '.e((string) config('app.url')).':</p>'
            .'<ul>'.implode('', $righe).'</ul>'
            .'<p>Soglie: avviso '.(int) config('monitoraggio.soglia_avviso').'%, critica '
            .(int) config('monitoraggio.soglia_critica').'%.</p>');
    }
}
