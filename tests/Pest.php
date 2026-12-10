<?php

use Tests\TestCase;

/*
 * I test di tests/Feature avviano l'applicazione Laravel; quelli di tests/Unit sono PHP puro.
 */
pest()->extend(TestCase::class)->in('Feature');
