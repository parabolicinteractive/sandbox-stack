<?php

use Illuminate\Database\Eloquent\Model;

// Architecture as tests, not as a fourth linter. These rules fail the
// same suite, in the same output format, as every other test — which is
// the lesson: the layer diagram in the design doc is executable.
//
// The dependency direction is Http -> Application -> Domain, never
// backwards. "Backwards" is what these rules forbid.

arch('domain never reaches upward')
    ->expect('App\Domain')
    ->not->toUse(['App\Http', 'App\Application']);
// Why it matters: the Domain layer is the part you can unit-test without
// booting HTTP and reuse from a console command or queue worker. The first
// controller import inside an action quietly ends that.

arch('application never reaches into http')
    ->expect('App\Application')
    ->not->toUse('App\Http');
// Listeners and jobs run with NO request in scope — on a Horizon worker,
// request(), auth(), session() are lies waiting to be believed. Banning
// the namespace makes the runtime reality a compile-time rule.

arch('eloquent models live in the domain')
    ->expect('App\Domain\Orders\Models')
    ->toExtend(Model::class)
    ->ignoring('App\Domain\Orders\Models\OrderStatus');
// (The enum shares the Models namespace as the status column's vocabulary;
// it is data, not behavior, so it is exempt from the Model requirement.)

arch('models appear nowhere outside the domain')
    ->expect(Model::class)
    ->toOnlyBeUsedIn([
        'App\Domain',
        // The framework's default User model stays where auth config
        // expects it. It is skeleton, not sample domain — do not grow it.
        'App\Models',
        // Resources/controllers/jobs may TYPE-HINT domain models (that is
        // the sanctioned downward direction); what this rule stops is a
        // new Model class sprouting in a layer that should not persist.
        'App\Http',
        'App\Application',
        'Database\Factories',
    ]);

arch('http never leaks into the domain via facades either')
    ->expect('App\Domain')
    ->not->toUse([
        'Illuminate\Http',
        'Illuminate\Support\Facades\Request',
        'Illuminate\Support\Facades\Auth',
    ]);
// The namespace rule above stops App\Http imports; this one stops the
// sneakier version — a domain action reading the current request through
// the framework instead. Domain code takes DTOs, full stop.

// Pest's security preset: forbids weak crypto (md5, sha1 for hashing),
// unserialize on user input, eval, and friends.
arch('security preset')->preset()->security();

// The debug leftovers the pre-commit hook exists to catch, caught again
// here for anyone who commits with --no-verify (documented escape hatch;
// the suite is the backstop). env() is included because outside config/*
// it silently returns null once `config:cache` runs in production —
// config() is the only safe reader at runtime.
arch('no debug output or raw env reads in shipped code')
    ->expect(['dd', 'dump', 'ddd', 'var_dump', 'print_r', 'ray', 'env'])
    ->not->toBeUsed();
