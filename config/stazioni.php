<?php

/*
 * Le cartelle di /stazioni/ del vecchio portale sono di due tipi (verificato l'8-10 dicembre 2026
 * sulla copia della produzione, vedi Documentazione/03 del progetto Portale 2025):
 *
 * - DINAMICHE ('cartelle'): index.php usa il codice di StationsData; index.htm e index.html sono solo un
 *   redirect JavaScript a index.php. Queste pagine le fa ora il nuovo portale. Al passaggio in produzione
 *   le cartelle vanno TOLTE dalla webroot: se restano, Apache servirebbe il vecchio index.html.
 * - STATICHE ('statiche'): index.htm, grafici .gif e NOAA*.TXT generati dal software Davis e caricati via
 *   FTP, più qualche vecchia pagina .php del 2008-2011 che non usa StationsData. Devono restare file
 *   statici nella cartella stazioni/ della webroot e continuare a ricevere i caricamenti FTP.
 *   Il nuovo portale non le genera: se una cartella esiste in public/stazioni/, la serve com'è.
 *
 * Anche le cartelle delle webcam (immagini caricate via FTP dalle telecamere) stanno in stazioni/ e
 * restano statiche. Non sono nella copia locale (troppo pesanti da scaricare).
 */

return [
    // Le immagini salvate nel DB come /StationsData/Images/... e /StationsData/Uploads/... sono copiate
    // in public/StationsData (solo file immagine). Vuoto = si servono da qui; in alternativa l'indirizzo
    // di un altro sito che le ha (per esempio il vecchio portale in locale: http://localhost:8080/dropedia).
    'url_vecchio_sito' => env('DROPEDIA_URL_VECCHIO_SITO', ''),

    // Stazioni classiche (file XML/TXT): ultimo dato e riepiloghi di giorno, mese e anno calcolati al momento da
    // DatiStazioniDrop (true, M5) invece che dalle tabelle DropediaLastRedData, riepilogogiornalierodropedia e
    // dropediacurrent*riepilogue ricalcolate dai vecchi cron UpdateLastObservations.php e UpdateMonthYearObs.php.
    // Con true quei cron non servono più al nuovo portale. Confronto: php artisan dropedia:confronta-riepiloghi
    'calcolo_diretto' => (bool) env('DROPEDIA_CALCOLO_DIRETTO', true),

    // Giorni dei grafici diversi dai 2 di base (il vecchio portale ne dava 9 a Bellusco)
    'giorni_grafici' => [
        241842 => 9,
    ],

    // Pagina mappa.php: live map di MeteoNetwork centrata sulla stazione (come il vecchio portale)
    'mappa' => [
        'url' => 'https://livemap.meteonetwork.it',
        'zoom' => 12,
        'regione' => 'lmb',
        // regione della live map diversa dalla Lombardia (dal vecchio mappa.php di ogni stazione)
        'regioni' => [
            28 => 'ero',        // Monterenzio
            157063 => 'lmb129', // Leffe
        ],
    ],

    // Menu "Stazioni meteo" di tutte le pagine: cartella di /stazioni/ => nome da mostrare, per zona.
    // Stesse stazioni della pagina di manutenzione (manutenzione/index.html di Portale 2025), cioè quelle attive
    // a dicembre 2026; dinamiche e statiche insieme.
    'menu' => [
        'Brianza e Monza' => [
            'MonzaParco' => 'Monza - Parco, viale Mirabellino',
            'MonzaCentro' => 'Monza - Viale Libertà',
            'Monza1' => 'Monza - via Sgambati',
            'Monza2' => 'Monza - via della Robbia',
            'Monza4' => 'Monza - via Fossati',
            'MonzaVan' => 'Monza - PC Van mobile',
            'arcore' => 'Arcore',
            'bellusco' => 'Bellusco',
            'besanabrianza_demeteo' => 'Besana Brianza',
            'cesanomaderno' => 'Cesano Maderno',
            'giussano' => 'Giussano',
            'giussano_robbiano_suolo' => 'Giussano - Robbiano',
            'SeregnoOvest' => 'Seregno Ovest',
            'seregnocentro' => 'Seregno Centro',
            'usmatevelate' => 'Usmate Velate',
        ],
        'Como e Lecco' => [
            'cantu-fecchio' => 'Cantù - Fecchio',
            'erba' => 'Erba',
            'montorfano' => 'Montorfano',
            'pianorancio' => 'Piano Rancio (Civenna)',
        ],
        'Altre località' => [
            'madesimo-motta' => 'Alpe Motta - Ski Area Madesimo',
            'valfurva' => 'Valfurva',
            'leffe' => 'Leffe',
            'tenutatrenzanesio' => 'Tenuta Trenzanesio (Rodano)',
            'capacciopaestum-depuratore' => 'Capaccio Paestum - Depuratore',
            'monterenzio' => 'Monterenzio',
        ],
    ],

    'cartelle' => [
        'arcore' => 12537,
        'bellusco' => 241842,
        'campodolcino-motta' => 78268,
        'madesimo-motta' => 78268,
        'cantu-fecchio' => 40,
        'capacciopaestum-depuratore' => 38,
        'cesanomaderno' => 180790,
        'erba' => 5,
        'giussano_robbiano_suolo' => 46,
        'leffe' => 157063,
        'monterenzio' => 28,
        'montorfano' => 102124,
        'pianorancio' => 41,
        'tenutatrenzanesio' => 42,
        'usmatevelate' => 23495,
        'Monza1' => 196283,
        'Monza2' => 196287,
        'Monza4' => 202172,
        'MonzaCentro' => 197881,
        'MonzaParco' => 196157,
        'MonzaVan' => 196072,
        'SeregnoOvest' => 206069,
    ],

    // Pagine statiche caricate via FTP dal software Davis: da non toccare né generare.
    // Ultimo aggiornamento visto nella copia dell'8 dicembre 2026 tra parentesi.
    'statiche' => [
        // ancora aggiornate
        'armeno',                   // 8/12/2026 (il titolo dice Seregno)
        'giussano',                 // 8/12/2026
        'seregnocentro',            // 8/12/2026
        'valfurva',                 // 7/12/2026
        'besanabrianza_demeteo',    // 27/11/2026
        'intimiano_centro',         // 15/11/2026
        'Monza5',                   // 27/2/2026
        // ferme da anni
        'Monza3', 'Monza6', 'calco', 'intimiano-centro', 'intimiano-sud', 'intimiano_sud',
        'leffe-old', 'monzavilloresi', 'seregnocomune', 'test', 'valbrona', 'villasanta',
    ],
];
