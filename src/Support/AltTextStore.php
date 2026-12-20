<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The storage contract. `alt` is either a language-less string or a map
 * `{locale: text}`, where the key `*` holds a language-less text. The
 * decorative flag is `true` or absent. No other custom property is touched.
 */
final class AltTextStore
{
    public const LANGUAGE_LESS = '*';

    public static function altProperty(): string
    {
        $name = config('filament-spatie-media-alt.properties.alt', 'alt');

        return is_string($name) && $name !== '' ? $name : 'alt';
    }

    public static function decorativeProperty(): string
    {
        $name = config('filament-spatie-media-alt.properties.decorative', 'alt_decorative');

        return is_string($name) && $name !== '' ? $name : 'alt_decorative';
    }

    /**
     * Every stored text as a map. A language-less string comes back under `*`.
     *
     * @return array<string, string>
     */
    public static function texts(Media $media): array
    {
        $value = $media->getCustomProperty(self::altProperty());

        if (is_string($value)) {
            $clean = self::clean($value);

            return $clean === null ? [] : [self::LANGUAGE_LESS => $clean];
        }

        if (! is_array($value)) {
            return [];
        }

        $texts = [];

        foreach ($value as $key => $text) {
            if (is_string($key) && is_string($text) && ($clean = self::clean($text)) !== null) {
                $texts[$key] = $clean;
            }
        }

        return $texts;
    }

    /**
     * The stored text of one key (a locale, or `*`), without any fallback.
     */
    public static function text(Media $media, string $key): ?string
    {
        return self::texts($media)[$key] ?? null;
    }

    public static function isDecorative(Media $media): bool
    {
        return $media->getCustomProperty(self::decorativeProperty()) === true;
    }

    /**
     * Merge texts into the media's custom properties. Does not save the model.
     *
     * `$changes` maps a locale (or `*`) to its new text; null or '' removes
     * that key. Keys not in `$changes` stay byte-identical, whatever their
     * value. A language-less field
     * (`$localized = false`) keeps a stored string a string; a localized field
     * moves a stored string to `*`, so it is never lost.
     *
     * @param  array<string, string|null>  $changes
     */
    public static function writeTexts(Media $media, array $changes, bool $localized): void
    {
        if ($changes === []) {
            return;
        }

        $property = self::altProperty();
        $current = $media->getCustomProperty($property);

        if (! $localized && ! is_array($current) && array_keys($changes) === [self::LANGUAGE_LESS]) {
            $text = self::clean($changes[self::LANGUAGE_LESS]);

            $text === null
                ? $media->forgetCustomProperty($property)
                : $media->setCustomProperty($property, $text);

            return;
        }

        // Start from the stored value as is, so keys outside `$changes` keep
        // their exact bytes, even values that texts() would skip when reading.
        $map = match (true) {
            is_array($current) => $current,
            is_string($current) => [self::LANGUAGE_LESS => $current],
            default => [],
        };

        foreach ($changes as $key => $text) {
            $clean = self::clean($text);

            if ($clean === null) {
                unset($map[$key]);
            } else {
                $map[$key] = $clean;
            }
        }

        $map === []
            ? $media->forgetCustomProperty($property)
            : $media->setCustomProperty($property, $map);
    }

    public static function writeDecorative(Media $media, bool $decorative): void
    {
        $decorative
            ? $media->setCustomProperty(self::decorativeProperty(), true)
            : $media->forgetCustomProperty(self::decorativeProperty());
    }

    /**
     * Plain text only: control characters become spaces, whitespace collapses.
     * Empty input gives null.
     */
    public static function clean(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text);
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? null : $text;
    }
}
