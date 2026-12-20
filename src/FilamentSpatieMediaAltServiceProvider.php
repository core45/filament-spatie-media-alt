<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt;

use Closure;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Vite;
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

        // Inline, so host apps need no `filament:assets` publish step. The
        // config is read when the page renders, so it can change at runtime.
        FilamentView::registerRenderHook(
            PanelsRenderHook::SCRIPTS_AFTER,
            static fn (): string => config('filament-spatie-media-alt.preview_buttons', true)
                ? self::previewButtonsMarkup()
                : '',
        );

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

    /**
     * The per-image button script and its styles. The files are read once per
     * process; the CSP nonce (Laravel's `Vite::cspNonce()`) is added per request
     * when the app uses one.
     */
    public static function previewButtonsMarkup(): string
    {
        static $css = null;
        static $js = null;

        $css ??= (string) file_get_contents(__DIR__.'/../resources/css/preview-buttons.css');
        $js ??= (string) file_get_contents(__DIR__.'/../resources/js/preview-buttons.js');

        $nonce = Vite::cspNonce();
        $nonceAttribute = filled($nonce) ? ' nonce="'.e($nonce).'"' : '';

        return '<style'.$nonceAttribute.'>'.$css.'</style>'
            .'<script data-navigate-once'.$nonceAttribute.'>'.$js.'</script>';
    }
}
