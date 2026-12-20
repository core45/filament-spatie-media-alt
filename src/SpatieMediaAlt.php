<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt;

use Closure;
use Core45\FilamentSpatieMediaAlt\Actions\EditAltTextAction;
use Filament\Actions\Action;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Support\Components\ComponentManager;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use WeakMap;

/**
 * Global entry point: switch alt editing on for every image upload, and set
 * the authorization and fallback-locale resolvers.
 */
final class SpatieMediaAlt
{
    public const ACTION_NAME = 'spatieMediaAlt';

    /**
     * Action argument that scopes the modal to one media item (its uuid).
     */
    public const MEDIA_ARGUMENT = 'media';

    /**
     * Attribute on the hint action that the per-image preview buttons read.
     */
    public const PREVIEW_ATTRIBUTE = 'data-filament-spatie-media-alt';

    /** @var WeakMap<SpatieMediaLibraryFileUpload, AltTextOptions>|null */
    private static ?WeakMap $options = null;

    private static bool $enabledEverywhere = false;

    /** @var WeakMap<object, true>|null */
    private static ?WeakMap $managersWithCallback = null;

    private static ?AltTextOptions $globalOptions = null;

    private static ?Closure $authorizeUsing = null;

    private static ?Closure $fallbackLocaleResolver = null;

    /**
     * Show the alt text action on every `SpatieMediaLibraryFileUpload` that
     * accepts only images. A field's own `->withAltText(...)` overrides this.
     *
     * @param  array<string>|Closure|null  $locales
     * @param  array<string>|Closure|null  $requiredLocales
     */
    public static function enableEverywhere(
        array|Closure|null $locales = null,
        array|Closure|null $requiredLocales = null,
        bool|Closure|null $decorative = null,
    ): void {
        self::$enabledEverywhere = true;
        self::$globalOptions = new AltTextOptions(
            locales: $locales,
            requiredLocales: $requiredLocales,
            decorative: $decorative,
        );

        // Filament keeps configuration callbacks per component manager (one per
        // application, cloned per Octane request). Register once per manager;
        // a second registration would be harmless because attach() is idempotent.
        $manager = ComponentManager::resolve();
        self::$managersWithCallback ??= new WeakMap;

        if (isset(self::$managersWithCallback[$manager])) {
            return;
        }

        self::$managersWithCallback[$manager] = true;

        SpatieMediaLibraryFileUpload::configureUsing(static function (SpatieMediaLibraryFileUpload $upload): void {
            if (self::$enabledEverywhere) {
                self::attach($upload, explicit: false);
            }
        });
    }

    public static function disableEverywhere(): void
    {
        self::$enabledEverywhere = false;
        self::$globalOptions = null;
    }

    public static function isEnabledEverywhere(): bool
    {
        return self::$enabledEverywhere;
    }

    /**
     * Decide whether the current user may edit the texts of a record's media.
     * The closure may ask for `$record`, `$media` (null for the field-level
     * check that shows the action; the media item when images are listed for
     * the modal, the count and the per-image buttons, and again on save), and
     * the usual Filament injections such as `$component`. Do not treat a
     * non-null `$media` as "saving".
     */
    public static function authorizeUsing(?Closure $callback): void
    {
        self::$authorizeUsing = $callback;
    }

    public static function getAuthorizeUsing(): ?Closure
    {
        return self::$authorizeUsing;
    }

    /**
     * Resolve the fallback locale per media item, e.g. a site's own default
     * language in a multi-site app.
     *
     * @param  (Closure(Media): ?string)|null  $callback
     */
    public static function fallbackLocaleUsing(?Closure $callback): void
    {
        self::$fallbackLocaleResolver = $callback;
    }

    public static function resolveFallbackLocale(Media $media): ?string
    {
        if (self::$fallbackLocaleResolver instanceof Closure) {
            return (self::$fallbackLocaleResolver)($media);
        }

        $locale = config('filament-spatie-media-alt.fallback_locale') ?? config('app.fallback_locale');

        return is_string($locale) && $locale !== '' ? $locale : null;
    }

    public static function globalOptions(): ?AltTextOptions
    {
        return self::$globalOptions;
    }

    /**
     * Attach the action to one upload, or update its options. Idempotent:
     * a field never gets a second action, whatever the number of calls.
     *
     * @param  array<string>|Closure|null  $locales
     * @param  array<string>|Closure|null  $requiredLocales
     */
    public static function attach(
        SpatieMediaLibraryFileUpload $upload,
        bool $explicit,
        bool $enabled = true,
        array|Closure|null $locales = null,
        array|Closure|null $requiredLocales = null,
        bool|Closure|null $decorative = null,
        ?Closure $authorize = null,
    ): SpatieMediaLibraryFileUpload {
        self::$options ??= new WeakMap;

        $options = self::$options[$upload] ?? null;

        if (! $options instanceof AltTextOptions) {
            $options = new AltTextOptions;
            self::$options[$upload] = $options;

            $upload->hintAction(static fn (SpatieMediaLibraryFileUpload $component): ?Action => EditAltTextAction::for($component, $options));

            // Clones (repeater items) share the options of their original.
            $upload->afterCloned(function (SpatieMediaLibraryFileUpload $clone) use ($options): void {
                self::$options ??= new WeakMap;
                self::$options[$clone] = $options;
            });
        }

        if (! $explicit) {
            // The global switch never overrides what the field set itself.
            if (! $options->explicit) {
                $options->enabled = true;
            }

            return $upload;
        }

        $options->explicit = true;
        $options->enabled = $enabled;
        $options->locales = $locales ?? $options->locales;
        $options->requiredLocales = $requiredLocales ?? $options->requiredLocales;
        $options->decorative = $decorative ?? $options->decorative;
        $options->authorize = $authorize ?? $options->authorize;

        return $upload;
    }

    public static function optionsFor(SpatieMediaLibraryFileUpload $upload): ?AltTextOptions
    {
        return self::$options[$upload] ?? null;
    }

    /**
     * Reset all global state. For tests and long-running workers.
     */
    public static function flush(): void
    {
        self::$enabledEverywhere = false;
        self::$globalOptions = null;
        self::$authorizeUsing = null;
        self::$fallbackLocaleResolver = null;
        self::$options = null;
    }
}
