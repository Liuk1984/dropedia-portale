<?php

namespace Database\Seeders;

use App\Models\Pagina;
use Illuminate\Database\Seeder;

/**
 * Testi recuperati dal vecchio WordPress (DB dropedia, copia dell'8 dicembre 2026), controllati e ripuliti a mano:
 * - home: pagina 54, senza il link nascosto inserito dagli intrusi il 19 agosto 2026;
 * - i-nostri-servizi: pagina 29 (giugno 2015), con l'errore "Sei sei" corretto;
 * - chi-siamo: le pagine 23 e 36 contenevano solo un avviso di manutenzione del 2013, il testo viene dalla home.
 * Si può rilanciare: aggiorna le pagine per slug.
 */
class PagineSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pagine() as $ordine => $pagina) {
            Pagina::query()->updateOrCreate(['slug' => $pagina['slug']], $pagina + ['ordine_menu' => $ordine, 'pubblicata' => true]);
        }
    }

    /** @return list<array{slug: string, titolo: string, nel_menu: bool, contenuto: string}> */
    private function pagine(): array
    {
        return [
            [
                'slug' => 'home',
                'titolo' => 'Dropedia: la tua soluzione per il monitoraggio meteo-ambientale',
                'nel_menu' => false,
                'contenuto' => <<<'HTML'
<img class="logo-d" src="/wp-content/uploads/2011/10/drop_d_blu.png" alt="" width="92" height="119">
<h3>Cos'è Dropedia</h3>
<p>Dropedia nasce da un'idea di <strong>Giovanni Tesauro</strong> e <strong>Alessandro Ceppi</strong>, per fornire
<strong>consulenze di alto livello nel campo meteorologico, climatico, strumentale e divulgativo</strong>.
Il progresso tecnologico nel settore consente al giorno d'oggi una <strong>qualità previsionale altissima</strong>,
consulenze specifiche per la prevenzione di <strong>eventi meteorologici</strong> intensi, installazione di
<strong>stazioni meteorologiche</strong> professionali con un altissimo rapporto qualità/prezzo.</p>
<p class="motto"><em>Dropedia: your best choice for weather and climate monitoring</em></p>
HTML,
            ],
            [
                'slug' => 'i-nostri-servizi',
                'titolo' => 'I nostri servizi',
                'nel_menu' => true,
                'contenuto' => <<<'HTML'
<h3>Perché scegliere i servizi di Dropedia</h3>
<h4>Se sei un Comune, un ente che si occupa di gestione del territorio o un'azienda privata:</h4>
<ul>
    <li>Puoi avvalerti di <strong>servizi personalizzati</strong> per la previsione del rischio neve o ghiaccio, per piogge intense
    o venti forti. Avrai <strong>consulenza diretta</strong>, telefonica o via web, per <strong>pianificare</strong> al meglio lo
    spargimento del sale o il piano neve, chiusure di parchi o allerte per manifestazioni, ottenendo sia un
    <strong>immediato risparmio</strong> nelle spese dei servizi, sia una <strong>gestione alleggerita</strong> dalle competenze degli esperti.
    <strong>Garantiamo assistenza 24 ore su 24 in caso di necessità.</strong></li>
    <li>Puoi <strong>installare una o più stazioni meteorologiche sul territorio</strong>, monitorando così ogni
    <strong>variabile atmosferica in diretta</strong>, su computer o tablet. Gli esperti possono configurare le strumentazioni in
    maniera tale da <strong>emanare allerte</strong> su soglie meteorologiche precise, o per creare
    <strong>archivi personalizzati dei dati</strong>, fondamentali in caso di reanalisi per studi di ogni tipo. Con questi dati
    potrai <strong>dimensionare impianti</strong> fotovoltaici, impianti fognari, progettare isolamenti termici, pianificare e
    <strong>controllare in remoto irrigazioni o colture</strong>.</li>
</ul>
<h4>Se sei una scuola:</h4>
<ul>
    <li>Potrai inserire nel <strong>percorso didattico</strong> corsi specifici su <strong>argomenti meteorologici, climatici o
    ambientali</strong>, al fine di far trattare agli allievi le materie curriculari da un <strong>altro punto di vista</strong>.
    Gli esperti hanno sostenuto negli anni oltre 3000 ore di corsi in scuole di ogni livello e possono progettare
    <strong>percorsi specifici su ogni richiesta</strong> del corpo docente.</li>
</ul>
HTML,
            ],
            [
                'slug' => 'chi-siamo',
                'titolo' => 'Chi siamo',
                'nel_menu' => true,
                'contenuto' => <<<'HTML'
<img class="logo-d" src="/wp-content/uploads/2011/10/drop_d_blu.png" alt="" width="92" height="119">
<p>Dropedia è un progetto di <strong>Alessandro Ceppi</strong> e <strong>Giovanni Tesauro</strong>, nato per fornire
consulenze nel campo meteorologico, climatico, strumentale e divulgativo e per installare e gestire reti di
stazioni meteorologiche professionali per comuni, enti, aziende e scuole.</p>
<p>Per informazioni scrivi a <a href="mailto:info@dropedia.it">info@dropedia.it</a>.</p>
<p class="motto"><em>Dropedia: la tua soluzione per il monitoraggio meteo-climatico</em></p>
HTML,
            ],
        ];
    }
}
