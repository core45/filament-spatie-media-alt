<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;

class PostPolicy
{
    public static bool $allowUpdate = true;

    public function update(Authenticatable $user, Post $post): bool
    {
        return self::$allowUpdate;
    }
}
