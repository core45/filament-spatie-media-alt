<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\Tests\Fixtures;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A media model stored on its own database connection, unlike its owner.
 */
class SeparateConnectionMedia extends Media
{
    protected $connection = 'media_side';
}
