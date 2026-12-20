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
