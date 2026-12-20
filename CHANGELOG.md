# Changelog

All notable changes to `core45/filament-spatie-media-alt` are documented in this file, in the format described by
[Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to
[Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-20

### Added

- `SpatieMediaLibraryFileUpload::withAltText()` macro with the arguments `condition`, `locales`, `requiredLocales`,
  `decorative` and `authorize`. `->withAltText(false)` opts a field out.
- A hint action, `spatieMediaAlt`, labelled "Image texts (3 of 5 described)", that opens one modal listing every saved
  image of the field with a preview, one text input per locale (or one language-less input) and a "Decorative image"
  switch. The modal saves immediately, independently of the form's Save button.
- `SpatieMediaAlt::enableEverywhere()` and `SpatieMediaAlt::disableEverywhere()` to switch the action on for every
  upload field that accepts only images. `disableEverywhere()` also forgets the global arguments.
- `SpatieMediaAlt::authorizeUsing()` for a custom authorization callback (default: the record's `update` policy when
  one exists, otherwise allowed) and `SpatieMediaAlt::fallbackLocaleUsing()` for a per-media fallback locale. These and
  `enableEverywhere()` are process-global boot-time settings.
- `requiredLocales` defaults to the first locale, also when the given list names none of the field's locales.
- Invalid locale codes throw an `InvalidArgumentException`.
- `MediaAlt::for($media)` reader with `alt()`, `altAttribute()`, `isDecorative()` and `isMissing()`.
- Storage in the media item's custom properties: `alt` (a string, or a `{locale: text}` map where `*` is the
  language-less text) and `alt_decorative` (`true` or absent). Property names are configurable.
- Safe saving: submitted row uuids are treated as client state and looked up only through the record's own media
  relation; per-media row lock and fresh read in a transaction on the media model's connection; collection and
  media-filter re-checks (the filter runs on the field's whole collection, so positional filters hold); authorization
  re-checked per media; "changed by someone else" conflict detection; plain-text cleaning and a configurable maximum
  length (`max_length`, default 250). Saving changes only the edited keys and leaves other stored locales
  byte-identical.
- Modal rows keyed by media id (`rows.m{id}`), so media deleted or reordered while the modal is open never shift a
  text onto another image.
- Configuration file (`filament-spatie-media-alt-config`) and translations (`filament-spatie-media-alt-translations`)
  for en, pl, de, es, fr, it, pt, lt and hr.
- A PHPStan extension (`extension.neon`, auto-included through `phpstan/extension-installer`) and an IDE helper stub
  (`stubs/_ide_helper.php`) that declare the full `withAltText()` signature, checked in CI against
  `tests/PHPStan/fixture.php` (`composer stan:fixture`).
- Laravel Boost guideline and the `filament-spatie-media-alt-development` skill.
