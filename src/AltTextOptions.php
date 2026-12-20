<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt;

use Closure;

/**
 * Options of one upload field. A null value falls back to the global
 * defaults from `SpatieMediaAlt::enableEverywhere()`, then to the config.
 *
 * @internal
 */
final class AltTextOptions
{
    /**
     * @param  array<string>|Closure|null  $locales
     * @param  array<string>|Closure|null  $requiredLocales
     */
    public function __construct(
        public bool $enabled = true,
        public bool $explicit = false,
        public array|Closure|null $locales = null,
        public array|Closure|null $requiredLocales = null,
        public bool|Closure|null $decorative = null,
        public ?Closure $authorize = null,
    ) {}
}
