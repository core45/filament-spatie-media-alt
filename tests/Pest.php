<?php

declare(strict_types=1);

use Core45\FilamentSpatieMediaAlt\SpatieMediaAlt;
use Core45\FilamentSpatieMediaAlt\Tests\Fixtures\Post;
use Core45\FilamentSpatieMediaAlt\Tests\TestCase;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

uses(TestCase::class)->in('Unit', 'Integration');

function altAction(string $field = 'photos', string $schema = 'form'): TestAction
{
    return TestAction::make(SpatieMediaAlt::ACTION_NAME)->schemaComponent($field, schema: $schema);
}

function photosField(): SpatieMediaLibraryFileUpload
{
    return SpatieMediaLibraryFileUpload::make('photos')->collection('photos')->multiple()->image();
}

function makePost(string $title = 'A post'): Post
{
    return Post::query()->create(['title' => $title]);
}

/**
 * @param  array<string, mixed>  $customProperties
 */
function addPhoto(Post $post, string $collection = 'photos', array $customProperties = [], string $name = 'photo.jpg'): Media
{
    return $post->addMedia(UploadedFile::fake()->image($name, 20, 20))
        ->preservingOriginal()
        ->withCustomProperties($customProperties)
        ->toMediaCollection($collection);
}

/**
 * @param  array<string, mixed>  $customProperties
 */
function makeMedia(array $customProperties = [], string $name = 'photo'): Media
{
    $media = new Media;
    $media->name = $name;
    $media->custom_properties = $customProperties;

    return $media;
}

/**
 * State path of one media item's row in the alt text modal, e.g. `rows.m12.text`.
 */
function altRow(Media $media, string $path = ''): string
{
    return 'rows.m'.$media->getKey().($path === '' ? '' : '.'.$path);
}

/**
 * Uuids of the modal's rows, in the order the modal lists them.
 *
 * @param  array<string, mixed>  $state
 * @return list<mixed>
 */
function altRowUuids(array $state): array
{
    $rows = is_array($state['rows'] ?? null) ? $state['rows'] : [];

    return array_values(array_map(static fn (mixed $row): mixed => is_array($row) ? ($row['uuid'] ?? null) : null, $rows));
}
