<?php

return [
    // Verifica in due passaggi (app di autenticazione) obbligatoria per gli utenti del pannello.
    '2fa_obbligatoria' => (bool) env('DROPEDIA_2FA_OBBLIGATORIA', true),
];
