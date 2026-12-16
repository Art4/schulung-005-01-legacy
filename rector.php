<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src/Theater',
        __DIR__ . '/tests/Unit',
        __DIR__ . '/tests/Integration',
    ])
    ->withPhpSets(php85: true)
    ->withPreparedSets(deadCode: true, codeQuality: true, phpunitCodeQuality: true, typeDeclarations: true)
    ->withComposerBased(phpunit: true)
    ->withAttributesSets(phpunit: true);
