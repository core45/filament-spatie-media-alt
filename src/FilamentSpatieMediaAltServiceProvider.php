<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt;

use Closure;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Support\ServiceProvider;

final class FilamentSpatieMediaAltServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-spatie-media-alt.php', 'filament-spatie-media-alt');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filament-spatie-media-alt');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/filament-spatie-media-alt.php' => config_path('filament-spatie-media-alt.php'),
            ], 'filament-spatie-media-alt-config');

            $this->publishes([
                __DIR__.'/../resources/lang' => $this->app->langPath('vendor/filament-spatie-media-alt'),
            ], 'filament-spatie-media-alt-translations');
        }

        /**
         * `->withAltText()` / `->withAltText(false)` / `->withAltText(locales: [...])`.
         *
         * @param  array<string>|Closure|null  $locales
         * @param  array<string>|Closure|null  $requiredLocales
         */
        SpatieMediaLibraryFileUpload::macro('withAltText', function (
            bool $condition = true,
            array|Closure|null $locales = null,
            array|Closure|null $requiredLocales = null,
            bool|Closure|null $decorative = null,
            ?Closure $authorize = null,
        ): SpatieMediaLibraryFileUpload {
            /** @var SpatieMediaLibraryFileUpload $this */ // @phpstan-ignore varTag.nativeType
            return SpatieMediaAlt::attach(
                $this,
                explicit: true,
                enabled: $condition,
                locales: $locales,
                requiredLocales: $requiredLocales,
                decorative: $decorative,
                authorize: $authorize,
            );
        });
    }
}
