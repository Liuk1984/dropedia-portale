<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * I test di tests/Feature avviano l'applicazione Laravel e hanno il DB `portale` ricreato in memoria (SQLite)
 * a ogni test; il DB `dropediarete` di test si prepara con Tests\Support\DropediareteDiTest.
 * I test di tests/Unit sono PHP puro.
 */
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
