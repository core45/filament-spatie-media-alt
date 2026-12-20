# core45/filament-spatie-media-alt

**Alt text for Filament's Spatie Media Library uploads, in one modal.**

```php
SpatieMediaLibraryFileUpload::make('photos')
    ->collection('photos')
    ->multiple()
    ->withAltText(locales: ['en', 'pl']);
```

The field gets a hint action, "Image texts (3 of 5 described)". It opens one modal with every saved image of the field, a text input per language and a "Decorative image" switch, and it saves immediately. In your templates:

```blade
<img src="{{ $image->getUrl() }}" alt="{{ MediaAlt::for($image)->altAttribute(app()->getLocale(), $product->name) }}">
```

### Highlights

- **One modal per field, not one field per image.** The action label counts how many images are described, so editors see at a glance what is missing.
- **Per-language texts or a single text.** Pass `locales`, or leave it empty for one language-less text. Required locales only drive the "described" count.
- **Decorative images.** A switch marks an image as decorative so the reader returns `alt=""`. The written texts are kept.
- **Switch it on for the whole app.** `SpatieMediaAlt::enableEverywhere()` covers every upload field that accepts only images. A field can still opt out with `->withAltText(false)`.
- **A button on each image.** Saved images in the upload preview get a small round button that opens the modal for that image only. An amber button means the image is not described yet.
- **Safe to save.** Authorization is checked when the modal opens and again per media on save. Each write locks the media row, re-checks ownership, and refuses to overwrite text that someone else changed in the meantime.
- **Plain storage.** Texts live in the media item's `custom_properties` (`alt`, `alt_decorative`). No table, no migration, and no other custom property is touched.
- **A reader for templates.** `MediaAlt::for($media)` resolves locale, language-less text and fallbacks, and never prints a file name unless you ask for it.

Requires PHP 8.2, Filament 5 with `filament/spatie-laravel-media-library-plugin` ^5, `spatie/laravel-medialibrary` ^11, and Laravel 12 or 13.

## Requirements

| Dependency | Version |
| --- | --- |
| PHP | ^8.2 |
| Laravel | 12 or 13 |
| Filament | ^5.0 |
| `filament/spatie-laravel-media-library-plugin` | ^5.0 |
| `spatie/laravel-medialibrary` | ^11.0 |

## Installation

```bash
composer require core45/filament-spatie-media-alt
```

The service provider is auto-discovered. Optional publish tags:

```bash
php artisan vendor:publish --tag=filament-spatie-media-alt-config         # config/filament-spatie-media-alt.php
php artisan vendor:publish --tag=filament-spatie-media-alt-translations   # lang/vendor/filament-spatie-media-alt/{locale}/messages.php
```

No migration is needed.

## Usage

### Per field

```php
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

SpatieMediaLibraryFileUpload::make('photos')
    ->collection('photos')
    ->multiple()
    ->withAltText(
        condition: true,
        locales: ['en', 'pl'],
        requiredLocales: ['en'],
        decorative: true,
        authorize: fn ($record) => auth()->user()->can('manage-images'),
    );
```

| Argument | Type | Meaning |
| --- | --- | --- |
| `condition` | `bool` | `true` shows the action, `false` removes it. Default `true`. |
| `locales` | `array<string>\|Closure\|null` | Locales to edit. An empty array edits one language-less text. `null` uses the global setting, then the config. A closure may use the usual Filament injections, such as `$record`. |
| `requiredLocales` | `array<string>\|Closure\|null` | Locales that must have text for an image to count as described. The default is the first locale, and a list that names none of the field's `locales` (or is empty) also falls back to the first locale. It only drives the count and the "(description missing)" row label, nothing is blocked. |
| `decorative` | `bool\|Closure\|null` | Whether the "Decorative image" switch is offered. Default is the config value (`true`). |
| `authorize` | `?Closure` | Overrides the global authorization callback for this field. |

Calling `withAltText()` more than once on a field is safe: the field keeps one action named `spatieMediaAlt`, and the last call's non-null arguments win. Your own hint actions stay next to it.

Opt a field out, also when the global switch is on:

```php
SpatieMediaLibraryFileUpload::make('documents')->withAltText(false);
```

An explicit `->withAltText()` shows the action on any field, even one that does not declare image types.

Locale codes may contain only letters, digits, `-` and `_` (at most 35 characters). Any other value in `locales` or `requiredLocales`, from the arguments, a closure, `enableEverywhere()` or the config, throws an `InvalidArgumentException` when the action is rendered, so a misconfiguration fails loudly instead of silently editing the wrong key.

### Everywhere

Call this once, for example in a service provider or panel provider:

```php
use Core45\FilamentSpatieMediaAlt\SpatieMediaAlt;

SpatieMediaAlt::enableEverywhere(
    locales: fn () => ['en', 'pl'],
    requiredLocales: ['en'],
    decorative: true,
);
```

The global switch only covers image-only fields: a field whose accepted file types are all `image/*`, which is what `->image()` sets. A field that accepts anything, or any non-image type, is skipped. A field's own `->withAltText(...)` always wins over the global values. `SpatieMediaAlt::disableEverywhere()` stops adding the action to fields built afterwards and forgets the `enableEverywhere()` arguments, and `SpatieMediaAlt::isEnabledEverywhere()` tells you the current state.

`enableEverywhere()`, `authorizeUsing()` and `fallbackLocaleUsing()` store process-global static state. Call them once at boot (a service provider or panel provider), never per request or per user: under Octane, Swoole or RoadRunner the values stay for every later request the worker serves. `SpatieMediaAlt::flush()` resets all of it.

### Per-image buttons

Each saved image in the FilePond preview gets a small round button with a chat-bubble icon, next to FilePond's image-edit pencil when present. It opens the same modal for that one image, with the heading "Image text: {file}". An amber button means the image is not described yet. The hint action stays and still edits all images.

The hint action carries a `data-filament-spatie-media-alt` attribute (HTML-escaped JSON) that lists the field's saved media the user may edit. An inline script and style, added to Filament panel pages through the `PanelsRenderHook::SCRIPTS_AFTER` render hook, place the buttons and call `mountAction()` with `{media: <uuid>}`. No `filament:assets` step is needed. Forms rendered outside a Filament panel get no buttons, but the hint action still works.

The action argument `media` (constant `SpatieMediaAlt::MEDIA_ARGUMENT`) scopes the modal to one uuid. A uuid that is not in the field, or a malformed value, shows an empty modal and saves nothing. Buttons appear only for saved images. A new upload gets one after the form is saved. Set `preview_buttons` to `false` in the config to switch the buttons off.

### Authorization

```php
SpatieMediaAlt::authorizeUsing(function ($record, $media) {
    return auth()->user()?->can('update', $record) ?? false;
});
```

The default is the record's `update` policy when a policy exists for the record, otherwise the action is allowed. **A model without a policy is therefore editable by anyone who can open the form.** If your panel controls access some other way, register a policy for the model or an `authorizeUsing()` callback. The check runs when the modal opens (the action is hidden when it fails) and again for every media item on save. Images the callback denies for a specific media item are left out of the modal, the described count and the per-image buttons. `$media` is `null` for the field-level check (showing the action) and the media item for the per-image checks (listing images and saving). The closure may also ask for `$component` and the other Filament injections. A per-field `authorize` argument wins over the global callback.

### Fallback locale

```php
SpatieMediaAlt::fallbackLocaleUsing(fn (Media $media): ?string => $media->model?->default_locale);
```

Without a callback the reader uses `config('filament-spatie-media-alt.fallback_locale')`, then `app.fallback_locale`.

## Storage contract

Everything lives in the media item's custom properties. The property names come from `properties.alt` and `properties.decorative` in the config, so change them only before any text has been saved.

| Property | Value |
| --- | --- |
| `alt` | A string (one language-less text) or a map `{locale: text}`. The key `*` holds a language-less text inside a map. |
| `alt_decorative` | `true`, or absent. It is never stored as `false`. |

Merge rules when the modal saves:

- Only the changed keys are written. Locales that the field does not configure stay as they are.
- A language-less field keeps a stored string a string. If it meets a map it edits the `*` key and keeps the locale keys.
- A localized field moves a stored string to `*`, so the text is never lost.
- An empty text removes its key. When the map becomes empty the whole `alt` property is removed.
- Unticking "Decorative image" removes `alt_decorative`. The texts stay either way.
- No other custom property is read, changed or removed.

## Reading alt text

```php
use Core45\FilamentSpatieMediaAlt\MediaAlt;

$alt = MediaAlt::for($media);

$alt->altAttribute('pl', $product->name); // string for the alt attribute, never null
$alt->alt('pl');                          // ?string, stored text only
$alt->isDecorative();                     // bool
$alt->isMissing('pl');                    // bool
```

- `altAttribute(?string $locale = null, ?string $fallback = null): string` returns `''` for a decorative image. Otherwise it tries, in order: the text for the locale, the language-less text, the text for the fallback locale, your `$fallback` argument, the media `name` (only when `fallback_to_media_name` is `true`), and finally `''`. The locale defaults to `app()->getLocale()`.
- `alt(?string $locale = null): ?string` runs the first three steps and returns `null` when nothing is stored. It ignores the decorative flag.
- `isMissing(?string $locale = null): bool` is `true` when the image is not decorative and has neither a text for the locale nor a language-less text. Fallbacks do not count.
- The file name is never used as alt text unless you turn on `fallback_to_media_name`.

The value is plain text. Print it with Blade's `{{ }}`:

```blade
<img src="{{ $image->getUrl() }}"
     alt="{{ MediaAlt::for($image)->altAttribute(app()->getLocale(), $product->name) }}">
```

## Saving and safety

- The modal saves immediately when you press "Save texts". It does not wait for the form's Save button.
- Everything the modal submits is client state, the hidden media uuid of each row included. The server never trusts it to pick a media item.
- For each changed row, in one transaction on the media model's connection: the uuid is looked up only through the record's own `media()` relation, and that row is locked and read fresh. The package then checks that the media is in the field's collection and passes the field's media filter (run on the field's whole collection, so positional filters such as `take(3)` give the same answer as in the modal), then authorization runs for that media. These checks are the guard.
- Rows whose uuid is no longer in the field's current state are skipped. The field state is client-writable too, so this only keeps the save consistent with what the field shows; it is not an authorization check.
- Rows are keyed by media id, so an image deleted or reordered while the modal is open never moves a text onto another image.
- If the stored text no longer equals what the modal showed when it opened, the row is a conflict: it is not saved, and a notification says it was changed by someone else. Reopen the modal to see the new text.
- Text is cleaned to plain single-line text (control characters become spaces, whitespace collapses). The modal input is limited to `max_length` (default 250), and the server truncates to the same length.
- A submitted uuid that is not part of the field, or a media item that is not the record's, in another collection or hidden by the media filter, is ignored and logged at debug level.
- Saving changes only the keys you edited. Other locales in the stored map stay byte-identical, even values the reader would skip.
- Escaping is the template's job. See [SECURITY.md](SECURITY.md).

## Configuration

`config/filament-spatie-media-alt.php`:

| Key | Default | Meaning |
| --- | --- | --- |
| `properties.alt` | `'alt'` | Custom property that holds the text or the locale map. |
| `properties.decorative` | `'alt_decorative'` | Custom property that holds the decorative flag. |
| `locales` | `[]` | Default locales. Empty edits one language-less text. |
| `required_locales` | `null` | Default required locales. `null` marks the first locale as required. |
| `decorative` | `true` | Whether the decorative switch is offered by default. |
| `max_length` | `250` | Maximum characters per text. |
| `fallback_locale` | `null` | Reader fallback locale. `null` uses `app.fallback_locale`. |
| `fallback_to_media_name` | `false` | Let the reader print the media `name` when no text exists. |
| `preview_buttons` | `true` | Show a per-image button in the upload preview. |

Precedence for `locales`, `required_locales` and `decorative`: the field's own `->withAltText()` argument, then the `enableEverywhere()` argument, then this config.

## Limits

- Alt text can be edited only for **saved** media. Upload the file and save the form first. The modal lists unsaved files as "not saved yet", and the action is disabled while the record does not exist.
- Filament 5 only.
- Alt text and the decorative flag only. There is no caption or title field yet.
- Images inside Filament's rich editor use the editor's own alt field, which this package does not touch.

## IDE and static analysis

`withAltText()` is a macro, so static analysis cannot see it. The package ships:

- `extension.neon`, declared under `extra.phpstan.includes` in `composer.json`. With `phpstan/extension-installer` it is included automatically. Without it, add the file to your `phpstan.neon` `includes`.
- `stubs/_ide_helper.php`, a stub that declares the macro for your IDE.

Both declare the full signature, so named and positional arguments type-check. The package's CI analyses `tests/PHPStan/fixture.php` with the extension (`composer stan:fixture`) to keep the declaration in step with the macro.

## Translations

The package ships `en`, `pl`, `de`, `es`, `fr`, `it`, `pt`, `lt` and `hr` under the `filament-spatie-media-alt::messages` namespace. Publish them with the `filament-spatie-media-alt-translations` tag to override a string or add a language.

## Testing in your app

The action is a normal Filament action on the field, named `spatieMediaAlt` (also `SpatieMediaAlt::ACTION_NAME`):

```php
use Core45\FilamentSpatieMediaAlt\SpatieMediaAlt;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

$action = TestAction::make('spatieMediaAlt')->schemaComponent('photos', schema: 'form');

Livewire::test(EditPost::class, ['record' => $post])
    ->mountAction($action)
    ->assertActionDataSet(["rows.m{$media->id}.uuid" => $media->uuid, "rows.m{$media->id}.text" => ''])
    ->setActionData(["rows.m{$media->id}.text" => 'A red car'])
    ->callMountedAction()
    ->assertHasNoActionErrors();

expect($media->refresh()->getCustomProperty('alt'))->toBe('A red car');
```

Rows are keyed `m` plus the media id (`rows.m12`) and listed in the field's order. A language-less field uses `rows.m{id}.text`, a localized one uses `rows.m{id}.texts.{locale}`, and the switch is `rows.m{id}.decorative`. Call `SpatieMediaAlt::flush()` in your test setup if a test changes global state, since the global switch, authorization and fallback callbacks are static.

## Supported matrix

CI runs every row below. Each row was first proven resolvable with `composer update --dry-run` at that PHP version.

| PHP | Laravel | Testbench | Pest | Dependencies |
|---|---|---|---|---|
| 8.2 | 12 | 10 | 3 | stable |
| 8.3 | 12 | 10 | 4 | stable, lowest |
| 8.3 | 13 | 11 | 4 | stable |
| 8.4 | 13 | 11 | 5 | stable |
| 8.5 | 13 | 11 | 5 | stable, lowest |

Laravel 11 is not supported: Composer refuses every `laravel/framework` 11.x release because of published security advisories, so no Laravel 11 row can be installed or tested. Filament 4 is not supported in 1.x.

## Versioning and license

The package follows [Semantic Versioning](https://semver.org/). Changes are listed in [CHANGELOG.md](CHANGELOG.md). Report vulnerabilities as described in [SECURITY.md](SECURITY.md). Released under the [MIT license](LICENSE.md).

## Credits

The idea of editing image metadata next to Filament uploads comes from [asignua/filament-image-meta](https://github.com/asignua/filament-image-meta). This package takes a different approach (a hint action on the upload field) and copies no code from it.
