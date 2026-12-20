---
name: filament-spatie-media-alt-development
description: Build and work with core45/filament-spatie-media-alt features including the withAltText() macro on SpatieMediaLibraryFileUpload, the global enableEverywhere() switch, per-locale and decorative alt texts, authorization, the MediaAlt reader for Blade templates, the alt and alt_decorative media custom properties, and testing the spatieMediaAlt action.
license: MIT
metadata:
  author: core45
---

# Filament Spatie Media Alt Development

## Overview
Use core45/filament-spatie-media-alt to let editors write alt text for images uploaded with Filament's `SpatieMediaLibraryFileUpload`. The package adds a hint action to the field that opens one modal for all saved images, saves immediately, and stores the texts in the media custom properties. A reader class turns the stored text into an `alt` attribute.

## When to Activate
- Activate when adding or changing alt text editing on a Filament Spatie media upload field.
- Activate when code references `->withAltText(`, `Core45\FilamentSpatieMediaAlt\SpatieMediaAlt`, `MediaAlt::for(`, the `spatieMediaAlt` action, `filament-spatie-media-alt` config or translations, or the `alt` / `alt_decorative` media custom properties.
- Activate when rendering `<img alt="...">` for a Spatie media item and the alt text should come from the package.
- Activate when writing tests that open or submit the "Image texts" modal, or when PHPStan or an IDE does not know `withAltText()`.

## Scope
- In scope: the `withAltText()` macro and its arguments, `enableEverywhere()` / `disableEverywhere()`, `authorizeUsing()`, `fallbackLocaleUsing()`, the storage contract, the `MediaAlt` reader, configuration, translations, testing, PHPStan and IDE setup.
- Out of scope: Filament 4, caption or title fields, alt text before the first save, plain `FileUpload`, images inside Filament's rich editor (it has its own alt field), generating alt text with AI.

## Workflow
1. Identify the task: enable on a field, enable globally, change locales or authorization, render in a template, or test.
2. Check what is real before editing: read the package's `src/SpatieMediaAlt.php` and `config/filament-spatie-media-alt.php` in `vendor/core45/filament-spatie-media-alt`.
3. Apply the patterns below. Use the package's reader for output and never write the custom properties by hand.
4. After editing files under `app/Filament`, follow the project's Filament lint rules, then run the affected tests.

## Core Concepts

### Per field and global
`->withAltText(condition: true, locales: null, requiredLocales: null, decorative: null, authorize: null)` adds one hint action named `spatieMediaAlt`. Repeated calls update the same action, the last non-null arguments win, and `->withAltText(false)` removes it. `SpatieMediaAlt::enableEverywhere(locales:, requiredLocales:, decorative:)` adds it to every upload field whose accepted types are all `image/*` (set by `->image()`). An explicit `->withAltText()` shows on any field. Precedence for locales, required locales and decorative: field arguments, then `enableEverywhere()`, then config.

### Locales
An empty `locales` array means one language-less text. With locales, each gets its own input. `requiredLocales` (default: the first locale, also used when the list names none of the field's locales) only drives the "N of M described" label and the row label, it never blocks saving. A language-less text (`*`) counts as covering every locale.

### Storage
The custom property `alt` is a string or a `{locale: text}` map where `*` is the language-less text. `alt_decorative` is `true` or absent. Saving merges only changed keys, keeps unconfigured locales, moves a stored string to `*` for a localized field, removes cleared keys, and never touches other custom properties.

### Per-image buttons
Each saved image in the upload preview gets a small round button that opens the modal for that image only (heading "Image text: {file}"); amber means not described yet. The hint action carries a `data-filament-spatie-media-alt` JSON attribute listing the editable media, and an inline script added through `PanelsRenderHook::SCRIPTS_AFTER` places the buttons and calls `mountAction()` with `{media: <uuid>}` (`SpatieMediaAlt::MEDIA_ARGUMENT`). A uuid not in the field, or a malformed one, shows an empty modal and saves nothing. Forms outside a Filament panel get no buttons. Set `preview_buttons` to `false` to switch them off. Media the `authorize` callback denies are left out of the modal, the described count and the buttons.

### Saved media only
The modal edits saved media. Files uploaded in the current form session appear as "not saved yet", and the action is disabled while the record does not exist.

### Saving is guarded
Every submitted value, the hidden row uuid included, is client state. Each changed row is written in a transaction on the media connection: the uuid is looked up only through the record's own `media()` relation and that row is locked and read fresh, then the package rechecks the field's collection, the field's media filter (run on the whole collection) and authorization. Rows whose uuid left the field's state are skipped for consistency; that check is not authorization. If the stored text differs from what the modal showed, that row is a conflict and is not saved. Text is cleaned to plain single-line text and limited by `max_length`.

### Authorization
Default: the record's `update` policy when a policy exists, otherwise allowed, so a model without a policy is editable by anyone who can open the form. `authorizeUsing()`, `fallbackLocaleUsing()` and `enableEverywhere()` are process-global: call them once at boot. Override globally with `SpatieMediaAlt::authorizeUsing(fn ($record, $media) => ...)` or per field with `authorize:`. `$media` is `null` when the modal opens.

### Reading
`MediaAlt::for($media)->altAttribute($locale, $fallback)` returns a string for the attribute: `''` when decorative, else the locale text, the language-less text, the fallback locale's text, `$fallback`, the media name only if `fallback_to_media_name` is on, else `''`. Also `alt()`, `isDecorative()`, `isMissing()`.

### Testing
```php
$action = TestAction::make('spatieMediaAlt')->schemaComponent('photos', schema: 'form');

Livewire::test(EditPost::class, ['record' => $post])
    ->mountAction($action)
    ->setActionData(["rows.m{$media->id}.text" => 'A red car'])
    ->callMountedAction();
```
Rows are keyed `m` plus the media id. Use `rows.m{id}.texts.{locale}` for localized fields and `rows.m{id}.decorative` for the switch. Call `SpatieMediaAlt::flush()` to reset the static global state between tests.

### Static analysis
`withAltText()` is a macro. The package ships `extension.neon` (auto-included through `phpstan/extension-installer`) and `stubs/_ide_helper.php`.

## Do and Don't
- Do expect per-image buttons only on saved images inside a Filament panel. Don't add a `filament:assets` step for them.
- Do print reader output with `{{ }}`. Don't use `{!! !!}`: the value is plain text.
- Do pass a sensible `$fallback` (for example the record's name) to `altAttribute()`. Don't rely on the file name; it is used only if `fallback_to_media_name` is enabled.
- Do use `->image()` on upload fields that should get the global action. Don't expect the global switch on a field that accepts any file type.
- Do use `SpatieMediaAlt::authorizeUsing()` for custom rules. Don't skip authorization on the assumption that a hidden action is enough: it is checked again on save.
- Do read and write alt text through the package. Don't set `alt` or `alt_decorative` custom properties by hand, and don't store HTML in them.
- Do upload and save the form before describing a new image. Don't expect the modal to edit files that are not saved yet.
- Do call `SpatieMediaAlt::flush()` in tests that change global state. Don't leave static callbacks registered between tests.
