<?php

declare(strict_types=1);

use Core45\FilamentSpatieMediaAlt\Support\AltTextStore;

it('reads a language-less string as the * key', function (): void {
    expect(AltTextStore::texts(makeMedia(['alt' => 'A red car'])))->toBe(['*' => 'A red car']);
});

it('reads a map and drops empty and non-string values', function (): void {
    $media = makeMedia(['alt' => ['en' => 'Car', 'pl' => '  ', 'de' => null, 'fr' => ['x'], '*' => 'Any']]);

    expect(AltTextStore::texts($media))->toBe(['en' => 'Car', '*' => 'Any']);
});

it('moves a stored string to * when a localized field saves', function (): void {
    $media = makeMedia(['alt' => 'Old text']);

    AltTextStore::writeTexts($media, ['en' => 'Car'], localized: true);

    expect($media->getCustomProperty('alt'))->toBe(['*' => 'Old text', 'en' => 'Car']);
});

it('keeps locales the field does not configure', function (): void {
    $media = makeMedia(['alt' => ['en' => 'Car', 'pl' => 'Samochód', 'lt' => 'Automobilis']]);

    AltTextStore::writeTexts($media, ['en' => 'Red car'], localized: true);

    expect($media->getCustomProperty('alt'))->toBe(['en' => 'Red car', 'pl' => 'Samochód', 'lt' => 'Automobilis']);
});

it('removes a cleared locale and the whole property when the map is empty', function (): void {
    $media = makeMedia(['alt' => ['en' => 'Car', 'pl' => 'Auto']]);

    AltTextStore::writeTexts($media, ['en' => ''], localized: true);
    expect($media->getCustomProperty('alt'))->toBe(['pl' => 'Auto']);

    AltTextStore::writeTexts($media, ['pl' => null], localized: true);
    expect($media->hasCustomProperty('alt'))->toBeFalse();
});

it('keeps a string a string for a language-less field', function (): void {
    $media = makeMedia(['alt' => 'Old']);

    AltTextStore::writeTexts($media, ['*' => 'New'], localized: false);

    expect($media->getCustomProperty('alt'))->toBe('New');
});

it('edits * and keeps locale keys when a language-less field meets a map', function (): void {
    $media = makeMedia(['alt' => ['en' => 'Car']]);

    AltTextStore::writeTexts($media, ['*' => 'Any language'], localized: false);

    expect($media->getCustomProperty('alt'))->toBe(['en' => 'Car', '*' => 'Any language']);
});

it('round-trips string to map and back without losing text', function (): void {
    $media = makeMedia(['alt' => 'Plain']);

    AltTextStore::writeTexts($media, ['en' => 'English'], localized: true);
    AltTextStore::writeTexts($media, ['en' => null], localized: true);

    expect($media->getCustomProperty('alt'))->toBe(['*' => 'Plain']);
    expect(AltTextStore::text($media, '*'))->toBe('Plain');
});

it('keeps untouched keys of the stored map byte-identical', function (): void {
    $stored = ['pl' => "\n", 'de' => ['x'], 7 => 'seven', 'fr' => "Voiture\x07  ", 'lt' => null, 'en' => 'Car'];
    $media = makeMedia(['alt' => $stored]);

    AltTextStore::writeTexts($media, ['en' => 'Red car'], localized: true);
    expect($media->getCustomProperty('alt'))->toBe(array_replace($stored, ['en' => 'Red car']));

    AltTextStore::writeTexts($media, ['en' => null], localized: true);
    $expected = $stored;
    unset($expected['en']);
    expect($media->getCustomProperty('alt'))->toBe($expected);
});

it('keeps a stored string as is when a localized field adds a locale', function (): void {
    $media = makeMedia(['alt' => " Old\ttext "]);

    AltTextStore::writeTexts($media, ['en' => 'Car'], localized: true);

    expect($media->getCustomProperty('alt'))->toBe(['*' => " Old\ttext ", 'en' => 'Car']);
});

it('never touches other custom properties', function (): void {
    $media = makeMedia(['alt' => 'Old', 'focal' => [1, 2], 'caption' => 'Cap']);

    AltTextStore::writeTexts($media, ['en' => 'New'], localized: true);
    AltTextStore::writeDecorative($media, true);
    AltTextStore::writeDecorative($media, false);

    expect($media->getCustomProperty('focal'))->toBe([1, 2])
        ->and($media->getCustomProperty('caption'))->toBe('Cap')
        ->and($media->hasCustomProperty('alt_decorative'))->toBeFalse();
});

it('stores decorative as true or not at all', function (): void {
    $media = makeMedia();

    AltTextStore::writeDecorative($media, true);
    expect($media->getCustomProperty('alt_decorative'))->toBeTrue()
        ->and(AltTextStore::isDecorative($media))->toBeTrue();

    expect(AltTextStore::isDecorative(makeMedia(['alt_decorative' => 'yes'])))->toBeFalse();
});

it('uses the configured property names', function (): void {
    config()->set('filament-spatie-media-alt.properties', ['alt' => 'description', 'decorative' => 'is_decorative']);
    $media = makeMedia();

    AltTextStore::writeTexts($media, ['en' => 'Car'], localized: true);
    AltTextStore::writeDecorative($media, true);

    expect($media->custom_properties)->toBe(['description' => ['en' => 'Car'], 'is_decorative' => true]);
});

it('cleans text to plain single-line text', function (): void {
    expect(AltTextStore::clean("  A\tred\n\ncar \x07 "))->toBe('A red car')
        ->and(AltTextStore::clean('   '))->toBeNull()
        ->and(AltTextStore::clean(null))->toBeNull();
});
