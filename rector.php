<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;
use Rector\Set\ValueObject\SetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/modules/php',
        __DIR__ . '/gameinfos.inc.php',
    ])
    ->withSkip([
        __DIR__ . '/bga_initial_code_template',
        __DIR__ . '/stubs',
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
