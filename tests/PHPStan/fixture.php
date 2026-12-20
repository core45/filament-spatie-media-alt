<?php

declare(strict_types=1);

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Analysed by `composer stan:fixture` (phpstan.fixture.neon) with the
 * package's PHPStan extension. Every call must type-check; without the
 * extension each one is an undefined-method error.
 */
function acceptsUpload(SpatieMediaLibraryFileUpload $upload): void
{
    echo $upload->getName();
}

acceptsUpload(SpatieMediaLibraryFileUpload::make('none')->withAltText()->image());
acceptsUpload(SpatieMediaLibraryFileUpload::make('off')->withAltText(false));
acceptsUpload(SpatieMediaLibraryFileUpload::make('positional')->withAltText(true, ['en', 'pl'], ['en'], false, static fn (): bool => true));
acceptsUpload(SpatieMediaLibraryFileUpload::make('named')->withAltText(locales: ['en'])->image());
acceptsUpload(SpatieMediaLibraryFileUpload::make('all-named')->withAltText(
    condition: true,
    locales: static fn (): array => ['en'],
    requiredLocales: static fn (): array => ['en'],
    decorative: static fn (): bool => true,
    authorize: static fn (Model $record, ?Media $media): bool => ! $media instanceof Media || $record->exists,
));
acceptsUpload(SpatieMediaLibraryFileUpload::make('mixed')->withAltText(true, decorative: true));
