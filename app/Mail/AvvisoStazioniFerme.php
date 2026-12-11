<?php

namespace App\Mail;

use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email al team: stazioni che hanno smesso di trasmettere e stazioni ripartite. */
class AvvisoStazioniFerme extends Mailable
{
    /**
     * @param  list<array{nome: string, id: int, ultimo: ?CarbonImmutable}>  $nuoveFerme
     * @param  list<array{nome: string, id: int, ultimo: ?CarbonImmutable, ferma_dal: ?CarbonImmutable}>  $ripartite
     */
    public function __construct(
        public readonly array $nuoveFerme,
        public readonly array $ripartite,
        public readonly int $ore,
    ) {}

    public function envelope(): Envelope
    {
        $parti = [];
        if ($this->nuoveFerme !== []) {
            $parti[] = count($this->nuoveFerme).' '.(count($this->nuoveFerme) === 1 ? 'stazione ferma' : 'stazioni ferme');
        }
        if ($this->ripartite !== []) {
            $parti[] = count($this->ripartite).' '.(count($this->ripartite) === 1 ? 'ripartita' : 'ripartite');
        }

        return new Envelope(subject: 'Dropedia: '.implode(', ', $parti));
    }

    public function content(): Content
    {
        $html = '';
        if ($this->nuoveFerme !== []) {
            $html .= '<p><strong>Non trasmettono da almeno '.$this->ore.' ore:</strong></p><ul>';
            foreach ($this->nuoveFerme as $s) {
                $html .= '<li>'.e($s['nome']).' (n. '.$s['id'].'): ultimo dato '.e($s['ultimo']?->format('d/m/Y H:i') ?? 'mai ricevuto').'</li>';
            }
            $html .= '</ul>';
        }
        if ($this->ripartite !== []) {
            $html .= '<p><strong>Hanno ripreso a trasmettere:</strong></p><ul>';
            foreach ($this->ripartite as $s) {
                $html .= '<li>'.e($s['nome']).' (n. '.$s['id'].'): ultimo dato '.e($s['ultimo']?->format('d/m/Y H:i') ?? '-')
                    .($s['ferma_dal'] !== null ? ', ferma dal '.e($s['ferma_dal']->format('d/m/Y H:i')) : '').'</li>';
            }
            $html .= '</ul>';
        }
        $html .= '<p>Lo stato di tutte le stazioni è nel pannello: '.e(url('/admin/stazioni')).'</p>'
            .'<p>Messaggio automatico del portale Dropedia.</p>';

        return new Content(htmlString: $html);
    }
}
