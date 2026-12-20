<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\Support;

use Core45\FilamentSpatieMediaAlt\Actions\EditAltTextAction;
use Core45\FilamentSpatieMediaAlt\AltTextOptions;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use JsonException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Saves the modal's rows. Every row value, the hidden uuid included, is
 * client state. Per changed row, in one transaction on the media
 * connection: look the uuid up through the record's own media relation and
 * lock it, re-check the field's collection and media filter, check
 * authorization, detect edits made by someone else, then merge only the
 * changed keys.
 *
 * @internal
 */
final class AltTextWriter
{
    /**
     * @param  array<mixed>  $rows
     */
    public static function save(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options, array $rows): SaveResult
    {
        $result = new SaveResult;
        $record = EditAltTextAction::record($upload);
        $fresh = $record instanceof Model
            ? $record->newQuery()->whereKey($record->getKey())->first()
            : null;

        if (! $fresh instanceof Model || ! method_exists($fresh, 'media')) {
            $result->recordMissing = true;

            return $result;
        }

        if (! EditAltTextAction::authorize($upload, $options, $fresh, null)) {
            $result->unauthorized = true;

            return $result;
        }

        $locales = EditAltTextAction::locales($upload, $options);
        $keys = $locales === [] ? [AltTextStore::LANGUAGE_LESS] : $locales;
        $allowsDecorative = EditAltTextAction::allowsDecorative($upload, $options);
        $collection = $upload->getCollection() ?? 'default';

        // The media rows may live on another connection than the record: lock
        // and write them inside a transaction on their own connection.
        $mediaConnection = $fresh->media()->getQuery()->getConnection();

        // Consistency, not authorization: the field state is client-writable,
        // so this only skips rows for media the field no longer shows. The
        // ownership, collection and media filter checks below are the guard.
        $allowed = [];

        foreach ((array) ($upload->getRawState() ?? []) as $value) {
            if (is_string($value) && $value !== '') {
                $allowed[strtolower($value)] = $value;
            }
        }

        foreach ($rows as $row) {
            if (! is_array($row) || ! is_string($row['uuid'] ?? null)) {
                continue;
            }

            $uuid = $allowed[strtolower($row['uuid'])] ?? null;

            if ($uuid === null) {
                self::ignore('uuid is not in the field state', $row['uuid']);

                continue;
            }

            $shown = self::decodeShown($row['shown'] ?? null, $keys);

            if ($shown === null) {
                self::ignore('shown values are missing or invalid', $uuid);

                continue;
            }

            $textChanges = self::textChanges($row, $shown, $locales);
            $decorativeChange = $allowsDecorative && array_key_exists('decorative', $row)
                && (bool) $row['decorative'] !== $shown['decorative']
                    ? (bool) $row['decorative']
                    : null;

            if ($textChanges === [] && $decorativeChange === null) {
                continue;
            }

            $outcome = $mediaConnection->transaction(static function () use ($upload, $options, $fresh, $uuid, $collection, $shown, $textChanges, $decorativeChange, $locales): string {
                // The real guard: only the record's own media relation is searched.
                /** @var MorphMany<Media, Model> $relation */
                $relation = $fresh->media();
                $media = $relation->where('uuid', $uuid)->lockForUpdate()->first();

                if (! $media instanceof Media || $media->collection_name !== $collection) {
                    self::ignore('media does not belong to the record or the collection', $uuid);

                    return 'ignored';
                }

                if ($upload->hasMediaFilter() && ! self::passesMediaFilter($upload, $fresh, $collection, $media)) {
                    self::ignore('media does not pass the field media filter', $uuid);

                    return 'ignored';
                }

                if (! EditAltTextAction::authorize($upload, $options, $fresh, $media)) {
                    return 'unauthorized';
                }

                foreach ($textChanges as $key => $text) {
                    if (AltTextStore::text($media, $key) !== $shown['texts'][$key]) {
                        return 'conflict';
                    }
                }

                if ($decorativeChange !== null && AltTextStore::isDecorative($media) !== $shown['decorative']) {
                    return 'conflict';
                }

                AltTextStore::writeTexts($media, $textChanges, localized: $locales !== []);

                if ($decorativeChange !== null) {
                    AltTextStore::writeDecorative($media, $decorativeChange);
                }

                $media->save();

                return 'saved';
            });

            match ($outcome) {
                'saved' => $result->saved++,
                'conflict' => $result->conflicts++,
                'unauthorized' => $result->refused++,
                default => $result->ignored++,
            };
        }

        if ($record instanceof Model) {
            $record->load('media');
        }

        return $result;
    }

    /**
     * Run the field's media filter the way the field runs it: on the whole
     * collection, read fresh, so positional filters (`take()`, index checks)
     * give the same answer as in the modal.
     */
    private static function passesMediaFilter(SpatieMediaLibraryFileUpload $upload, Model $record, string $collection, Media $media): bool
    {
        if (! method_exists($record, 'getMedia')) {
            return false;
        }

        $record->unsetRelation('media');

        /** @var Collection<int, Media> $all */
        $all = $record->getMedia($collection);

        return $upload->filterMedia($all)->contains(static fn (mixed $item): bool => $item instanceof Media && $item->is($media));
    }

    /**
     * @param  array<mixed>  $row
     * @param  array{texts: array<string, string|null>, decorative: bool}  $shown
     * @param  list<string>  $locales
     * @return array<string, string|null>
     */
    private static function textChanges(array $row, array $shown, array $locales): array
    {
        $submitted = [];

        if ($locales === []) {
            if (array_key_exists('text', $row)) {
                $submitted[AltTextStore::LANGUAGE_LESS] = $row['text'];
            }
        } else {
            $texts = is_array($row['texts'] ?? null) ? $row['texts'] : [];

            foreach ($locales as $locale) {
                if (array_key_exists($locale, $texts)) {
                    $submitted[$locale] = $texts[$locale];
                }
            }
        }

        $changes = [];
        $maxLength = (int) config('filament-spatie-media-alt.max_length', 250);

        foreach ($submitted as $key => $value) {
            if ($value !== null && ! is_string($value)) {
                continue;
            }

            $clean = AltTextStore::clean($value);

            if ($clean !== null && mb_strlen($clean) > $maxLength) {
                $clean = mb_substr($clean, 0, $maxLength);
            }

            if ($clean !== $shown['texts'][$key]) {
                $changes[$key] = $clean;
            }
        }

        return $changes;
    }

    /**
     * @param  list<string>  $keys
     * @return array{texts: array<string, string|null>, decorative: bool}|null
     */
    private static function decodeShown(mixed $shown, array $keys): ?array
    {
        if (! is_string($shown)) {
            return null;
        }

        try {
            $decoded = json_decode($shown, true, 4, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (! is_array($decoded) || ! is_array($decoded['texts'] ?? null)) {
            return null;
        }

        $texts = [];

        foreach ($keys as $key) {
            $value = $decoded['texts'][$key] ?? null;
            $texts[$key] = is_string($value) ? $value : null;
        }

        return ['texts' => $texts, 'decorative' => ($decoded['decorative'] ?? false) === true];
    }

    private static function ignore(string $reason, string $uuid): void
    {
        Log::debug('filament-spatie-media-alt: ignored a submitted row: '.$reason, ['uuid' => $uuid]);
    }
}
