<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Feature tests run against real MySQL (bahsas_testing, see phpunit.xml),
| never SQLite: row locks and ENUMs behave differently (CLAUDE.md §1, §10).
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
