<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt;

use Core45\FilamentSpatieMediaAlt\Support\AltTextStore;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Read a media item's alt text for rendering.
 *
 * Resolution: decorative gives ''; otherwise the locale's text, then the
 * language-less text, then the fallback locale's text, then `$fallback`,
 * then (only when configured) the media name, then ''. The output is plain
 * text: escape it with Blade's `{{ }}`.
 */
final readonly class MediaAlt
{
    private function __construct(private Media $media) {}

    public static function for(Media $media): self
    {
        return new self($media);
    }

    public function isDecorative(): bool
    {
        return AltTextStore::isDecorative($this->media);
    }

    /**
     * The best stored text for a locale, without the caller's fallback.
     * Null when nothing is stored. Ignores the decorative flag.
     */
    public function alt(?string $locale = null): ?string
    {
        $texts = AltTextStore::texts($this->media);
        $locale ??= app()->getLocale();

        if (isset($texts[$locale])) {
            return $texts[$locale];
        }

        if (isset($texts[AltTextStore::LANGUAGE_LESS])) {
            return $texts[AltTextStore::LANGUAGE_LESS];
        }

        // Nothing stored in any language: the fallback resolver (which may query
        // the database) has nothing to pick from, so it is not called.
        if ($texts === []) {
            return null;
        }

        $fallbackLocale = SpatieMediaAlt::resolveFallbackLocale($this->media);

        return $fallbackLocale !== null ? ($texts[$fallbackLocale] ?? null) : null;
    }

    /**
     * The value for an `alt` attribute. Never null.
     */
    public function altAttribute(?string $locale = null, ?string $fallback = null): string
    {
        if ($this->isDecorative()) {
            return '';
        }

        $text = $this->alt($locale) ?? AltTextStore::clean($fallback);

        if ($text === null && config('filament-spatie-media-alt.fallback_to_media_name') === true) {
            $text = AltTextStore::clean((string) $this->media->name);
        }

        return $text ?? '';
    }

    /**
     * True when the image is not decorative and has no text for the locale.
     * A language-less text counts; fallbacks do not.
     */
    public function isMissing(?string $locale = null): bool
    {
        if ($this->isDecorative()) {
            return false;
        }

        $texts = AltTextStore::texts($this->media);

        return ! isset($texts[$locale ?? app()->getLocale()]) && ! isset($texts[AltTextStore::LANGUAGE_LESS]);
    }
}
