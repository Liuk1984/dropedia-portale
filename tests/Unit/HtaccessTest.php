<?php

/** La regola di public/.htaccess per le cartelle dinamiche deve restare allineata a config/stazioni.php. */
it('manda a Laravel tutte e sole le cartelle dinamiche', function () {
    $htaccess = (string) file_get_contents(dirname(__DIR__, 2).'/public/.htaccess');
    preg_match('~RewriteRule \^stazioni/\(([^)]+)\)~', $htaccess, $m);
    $config = require dirname(__DIR__, 2).'/config/stazioni.php';

    $nelFile = explode('|', $m[1] ?? '');
    $configurate = array_map('strval', array_keys($config['cartelle']));
    sort($nelFile);
    sort($configurate);

    expect($nelFile)->toBe($configurate);
});
