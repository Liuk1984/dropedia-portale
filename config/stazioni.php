<?php

/*
 * Pagine pubbliche delle stazioni del vecchio portale: cartella in /stazioni/<cartella>/ => StazioniDropedia.Id.
 * Ricavato l'8 dicembre 2026 da $idStazione in stazioni/<cartella>/index.php della copia di produzione.
 * Le cartelle con pagine statiche caricate via FTP dal software Davis (index.htm, grafici .gif, NOAA*.TXT)
 * non sono qui: il nuovo portale le lascia servire come file statici.
 */

return [
    // Le immagini salvate nel DB come /StationsData/Images/... e /StationsData/Uploads/... sono copiate
    // in public/StationsData (solo file immagine). Vuoto = si servono da qui; in alternativa l'indirizzo
    // di un altro sito che le ha (per esempio il vecchio portale in locale: http://localhost:8080/dropedia).
    'url_vecchio_sito' => env('DROPEDIA_URL_VECCHIO_SITO', ''),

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

    // Pagine statiche caricate via FTP (software Davis WeatherLink): da non sovrascrivere
    'statiche' => [
        'armeno', 'besanabrianza_demeteo', 'giussano', 'Monza5', 'Monza6', 'monzavilloresi',
        'seregnocentro', 'valbrona', 'valfurva', 'villasanta',
    ],
];
