<?php

declare(strict_types=1);

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

SpatieMediaLibraryFileUpload::make('x')->withAltText(locales: ['en'])->image();
