<?php

/*
 * Controllo giornaliero dello spazio su disco (comando dropedia:controlla-disco, schedulato in
 * routes/console.php). Sul server serve la riga di crontab dello scheduler di Laravel:
 *   * * * * * cd /percorso/del/portale && php artisan schedule:run >> /dev/null 2>&1
 */

return [
    // Cartelle da controllare, separate da virgola: per ognuna si misura il disco che la contiene.
    // Predefinita: la cartella del portale. In produzione aggiungere quella dove arrivano i caricamenti
    // FTP delle stazioni e delle webcam e quella dei dati di MySQL, se sono su dischi diversi.
    'cartelle' => array_values(array_filter(array_map('trim', explode(',', (string) env('DROPEDIA_DISCHI_CARTELLE', ''))))) ?: [base_path()],

    // Percentuali di occupazione oltre le quali si manda l'avviso.
    'soglia_avviso' => (int) env('DROPEDIA_DISCHI_SOGLIA_AVVISO', 85),
    'soglia_critica' => (int) env('DROPEDIA_DISCHI_SOGLIA_CRITICA', 95),

    // Destinatari degli avvisi, separati da virgola. Vuoto: l'avviso va solo nel log.
    'destinatari' => array_values(array_filter(array_map('trim', explode(',', (string) env('DROPEDIA_EMAIL_AVVISI', ''))))),

    // Stazioni ferme (comando dropedia:controlla-stazioni-ferme, ogni ora): dopo quante ore senza dati una
    // stazione in servizio è "ferma". L'avviso va ai destinatari qui sopra, solo quando lo stato cambia.
    'ore_stazione_ferma' => (int) env('DROPEDIA_ORE_STAZIONE_FERMA', 3),

    // Ora del controllo giornaliero (fuso di APP_TIMEZONE).
    'ora' => env('DROPEDIA_DISCHI_ORA', '07:00'),
];
