<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Custom property names
    |--------------------------------------------------------------------------
    |
    | Where the alt text and the decorative flag live inside each media item's
    | `custom_properties`. Change them only before any text has been saved.
    |
    */

    'properties' => [
        'alt' => 'alt',
        'decorative' => 'alt_decorative',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default field options
    |--------------------------------------------------------------------------
    |
    | Used when neither `->withAltText()` nor `SpatieMediaAlt::enableEverywhere()`
    | sets them. An empty `locales` list edits one language-less text.
    | `required_locales` = null marks the first locale as required.
    |
    */

    'locales' => [],

    'required_locales' => null,

    'decorative' => true,

    'max_length' => 250,

    /*
    |--------------------------------------------------------------------------
    | Per-image buttons
    |--------------------------------------------------------------------------
    |
    | Adds a small button to each saved image in the upload preview that opens
    | the alt text modal for that image only. The hint action above the field
    | stays either way. The script is added to Filament panel pages through a
    | render hook, so forms rendered outside a panel get no buttons.
    |
    */

    'preview_buttons' => true,

    /*
    |--------------------------------------------------------------------------
    | Reader
    |--------------------------------------------------------------------------
    |
    | `fallback_locale` = null uses `app.fallback_locale`. A runtime resolver
    | set with `SpatieMediaAlt::fallbackLocaleUsing()` wins over both.
    | `fallback_to_media_name` lets the reader print the media `name` when no
    | text exists. It is off: file names are rarely good alt text.
    |
    */

    'fallback_locale' => null,

    'fallback_to_media_name' => false,

];
