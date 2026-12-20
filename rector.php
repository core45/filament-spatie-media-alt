<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPublicMethodParameterRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withSkip([
        // Declares the withAltText() macro signature for PHPStan: the parameters are the point.
        RemoveUnusedPublicMethodParameterRector::class => [__DIR__.'/src/PHPStan/WithAltTextSignature.php'],
        // Analysed by phpstan.fixture.neon exactly as written.
        __DIR__.'/tests/PHPStan',
    ])
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
    );
