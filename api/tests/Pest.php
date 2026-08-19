<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case Binding
|--------------------------------------------------------------------------
|
| Every file under tests/Feature boots the full Laravel application (via
| Tests\TestCase) and gets a fresh database per test (via RefreshDatabase —
| with the sqlite :memory: connection from phpunit.xml this is nearly free:
| the schema is migrated once and each test runs inside a transaction).
|
| tests/Unit is deliberately NOT bound here. Unit tests should default to
| plain PHPUnit with no framework boot, so they stay fast and honest about
| their dependencies. A unit test that genuinely needs the framework (for
| example, exercising an Action that persists models) opts in per-file with
| its own uses(TestCase::class, RefreshDatabase::class) call — the exception
| stays visible at the top of the file that needs it.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
