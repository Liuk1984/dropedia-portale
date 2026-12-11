<?php

/*
 * Motore degli allarmi (M5): regole nel pannello (Allarmi → Regole), registro in Allarmi → Registro.
 * Il controllo gira ogni 3 minuti (routes/console.php) come il vecchio SendAlarmSmsSeregno.php.
 */
return [
    // false = PROVA: si decide e si registra tutto, ma non parte nessun SMS né email (registro con "prova").
    // Si passa a true solo dopo il confronto con il vecchio sistema e quando il vecchio cron è spento.
    'invio_reale' => (bool) env('DROPEDIA_ALLARMI_INVIO_REALE', false),

    // Credenziali NUOVE del servizio SMS (smstools.it). Vuote: gli SMS sono solo simulati.
    'sms' => [
        'chiave' => env('DROPEDIA_SMS_CHIAVE', ''),
        'segreto' => env('DROPEDIA_SMS_SEGRETO', ''),
        'mittente' => env('DROPEDIA_SMS_MITTENTE', 'dropedia'),
        'prefisso' => '+39',
    ],

    // Ogni quanti minuti gira il controllo.
    'ogni_minuti' => (int) env('DROPEDIA_ALLARMI_OGNI_MINUTI', 3),
];
