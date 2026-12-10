<?php

use App\Support\Formato;

it('formatta i numeri all\'italiana', function () {
    expect(Formato::numero(4.0, ' °C'))->toBe('4,0 °C')
        ->and(Formato::numero(1013.25, ' hPa'))->toBe('1.013,3 hPa')
        ->and(Formato::numero(80.0, ' %', 0))->toBe('80 %')
        ->and(Formato::numero(null, ' mm'))->toBe('–');
});
