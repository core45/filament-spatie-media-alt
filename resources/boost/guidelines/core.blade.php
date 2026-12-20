{{-- Filament Spatie Media Alt Guidelines for AI Code Assistants --}}
{{-- Source: https://github.com/core45/filament-spatie-media-alt --}}
{{-- License: MIT | (c) core45 --}}

## Filament Spatie Media Alt

- `core45/filament-spatie-media-alt` adds alt text editing to `SpatieMediaLibraryFileUpload`: a hint action (`spatieMediaAlt`, "Image texts (3 of 5 described)") opens one modal for all saved images of the field, with per-locale texts and a decorative switch, and saves immediately.
- Enable it per field with `->withAltText(condition:, locales:, requiredLocales:, decorative:, authorize:)`, or app-wide with `Core45\FilamentSpatieMediaAlt\SpatieMediaAlt::enableEverywhere(locales:, requiredLocales:, decorative:)`. Opt a field out with `->withAltText(false)`.
- The global switch only covers fields whose accepted types are all `image/*` (use `->image()`). An explicit `->withAltText()` shows the action on any field. A field's own arguments win over the global ones, and repeated calls keep a single action.
- An empty `locales` array edits one language-less text. `requiredLocales` only drives the "described" count, it never blocks saving; the default is the first locale.
- Alt text can be edited only for saved media. A new upload gets its text after the form is saved first, and the action is disabled while the record does not exist.
- Storage is the media custom property `alt` (a string, or a `{locale: text}` map where `*` is the language-less text) and `alt_decorative` (`true` or absent). Property names come from the `properties` config. Never write these properties by hand and never touch other custom properties; saving only merges the changed keys.
- Read with `Core45\FilamentSpatieMediaAlt\MediaAlt::for($media)`: `altAttribute($locale, $fallback)` always returns a string, `alt($locale)` returns stored text or null, `isDecorative()`, `isMissing($locale)`. A decorative image gives `alt=""`. The file name is never used unless `fallback_to_media_name` is on.
- Always print the reader's output with Blade's `{{ }}`, never `{!! !!}`: the value is plain text and escaping is the template's job.
- Authorization defaults to the record's `update` policy when a policy exists, otherwise allowed. Replace it with `SpatieMediaAlt::authorizeUsing()` or the field's `authorize` closure. It runs when the modal opens and again per media on save.
- A model without a policy is editable by anyone who can open the form; register a policy or `authorizeUsing()` when access is controlled another way. Call `enableEverywhere()`, `authorizeUsing()` and `fallbackLocaleUsing()` once at boot: they are process-global (Octane workers keep them).
- Saving treats every submitted value, row uuids included, as client state: it looks media up only through the record's `media()` relation, locks the row, rechecks collection and media filter, and refuses to overwrite text changed by someone else (a "changed by someone else" conflict). Texts are cleaned to plain single-line text and limited by `max_length` (default 250).
- Use `SpatieMediaAlt::fallbackLocaleUsing()` for a per-media fallback locale; otherwise the reader uses `fallback_locale` from the config, then `app.fallback_locale`.
- `withAltText()` is a macro: static analysis needs the shipped `extension.neon` (auto-included through `phpstan/extension-installer`) and the `stubs/_ide_helper.php` IDE stub.
- Test with `TestAction::make('spatieMediaAlt')->schemaComponent('photos', schema: 'form')`. Rows are keyed by media id: `rows.m{id}.text` (language-less) or `rows.m{id}.texts.{locale}`. Call `SpatieMediaAlt::flush()` to reset the static global state between tests.
- Not supported in v1: Filament 4, caption or title, alt before the first save. Rich editor images use Filament's own alt field.
- Always activate the `filament-spatie-media-alt-development` skill when working with `withAltText()`, `SpatieMediaAlt`, `MediaAlt`, the `spatieMediaAlt` action, or the `alt` and `alt_decorative` media custom properties.
