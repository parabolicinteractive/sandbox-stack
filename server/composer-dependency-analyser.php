<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

return (new Configuration)
    // laravel/tinker is a REPL: used from the artisan CLI, never referenced in code.
    ->ignoreErrorsOnPackage('laravel/tinker', [ErrorType::UNUSED_DEPENDENCY])
    // laravel/octane is the application server: the `octane:start` command runs
    // it and config/octane.php configures it. Application code never imports it.
    ->ignoreErrorsOnPackage('laravel/octane', [ErrorType::UNUSED_DEPENDENCY])
    // The training exercises live under app/ so each is self-contained, but
    // they are teaching material with their own tests — dev territory, so
    // their PHPUnit/Pest usage is not "dev dependency in production code".
    ->addPathToScan(__DIR__.'/app/Training', isDev: true)
    // Exercise dirs are numbered (02LogicBug) but PHP identifiers cannot start
    // with a digit, so their classes (LogicBug02) sit outside PSR-4 and load
    // via explicit requires in each exercise. Unknowable to the analyser.
    ->ignoreUnknownClassesRegex('~^App\\\\Training\\\\~');
