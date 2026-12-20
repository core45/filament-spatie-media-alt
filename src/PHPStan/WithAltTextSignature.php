<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\PHPStan;

use Closure;

/**
 * Static-analysis-only description of the `withAltText()` macro.
 *
 * The macro is registered at runtime, so PHPStan cannot see it. This class is
 * never instantiated: {@see WithAltTextMethodsClassReflectionExtension} reads the
 * signature below and exposes it on Filament's SpatieMediaLibraryFileUpload.
 * Keep it identical to the macro in FilamentSpatieMediaAltServiceProvider. The
 * parameters are unused on purpose, so rector.php skips this file.
 *
 * @internal
 */
final class WithAltTextSignature
{
    /**
     * @param  array<string>|Closure|null  $locales
     * @param  array<string>|Closure|null  $requiredLocales
     */
    public function withAltText(
        bool $condition = true,
        array|Closure|null $locales = null,
        array|Closure|null $requiredLocales = null,
        bool|Closure|null $decorative = null,
        ?Closure $authorize = null,
    ): static {
        return $this;
    }
}
