<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveParentDelegatingConstructorRector;
use Rector\DeadCode\Rector\StaticCall\RemoveParentCallWithoutParentRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/modules/php',
        __DIR__ . '/gameinfos.inc.php',
    ])
    ->withSkip([
        __DIR__ . '/bga_initial_code_template',
        __DIR__ . '/stubs',

        // === BGA framework safety: skip rules that wreck framework init ===
        //
        // The PHPStan stubs have empty method bodies (Table::__construct, etc.).
        // Rector reads the stubs as the source of truth and concludes that
        // calls like `parent::__construct()` delegate to an empty method,
        // so it removes them. In production, the REAL Table::__construct()
        // does framework init ($this->bga, $this->gamestate, deckFactory…).
        // Skipping these rules keeps the parent calls intact.
        //
        // Symptom if missed: game launches fail on BGA Studio with no
        // explicit error (or a cryptic "Cannot access ... on null" later).
        RemoveParentDelegatingConstructorRector::class,
        RemoveParentCallWithoutParentRector::class,
    ])
    ->withPhpSets(php84: true)
    ->withPreparedSets(
        codeQuality: true,
        deadCode: true,
        codingStyle: false,
        typeDeclarations: false,
        privatization: false,
        naming: false,
        instanceOf: true,
        earlyReturn: true,
        strictBooleans: false,
    )
    ->withImportNames(removeUnusedImports: true);
