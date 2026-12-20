<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\Support;

/**
 * @internal
 */
final class SaveResult
{
    public int $saved = 0;

    public int $conflicts = 0;

    public int $ignored = 0;

    public int $refused = 0;

    public bool $recordMissing = false;

    public bool $unauthorized = false;
}
