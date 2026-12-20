<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\PHPStan;

/**
 * Static-analysis-only description of the `withAltText()` macro.
 *
 * The macro is registered at runtime, so PHPStan cannot see it. This class is
 * never instantiated: {@see WithAltTextMethodsClassReflectionExtension} reads the
 * signature below and exposes it on Filament's SpatieMediaLibraryFileUpload.
 *
 * @internal
 */
final class WithAltTextSignature
{
    public function withAltText(): static
    {
        return $this;
    }
}
