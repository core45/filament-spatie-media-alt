<?php

declare(strict_types=1);

use Core45\FilamentSpatieMediaAlt\MediaAlt;
use Core45\FilamentSpatieMediaAlt\SpatieMediaAlt;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function (): void {
    config()->set('app.fallback_locale', 'en');
    app()->setLocale('pl');
});

it('resolves the locale, then *, then the fallback locale, then the fallback', function (): void {
    expect(MediaAlt::for(makeMedia(['alt' => ['pl' => 'Auto', '*' => 'Any', 'en' => 'Car']]))->altAttribute())->toBe('Auto')
        ->and(MediaAlt::for(makeMedia(['alt' => ['*' => 'Any', 'en' => 'Car']]))->altAttribute())->toBe('Any')
        ->and(MediaAlt::for(makeMedia(['alt' => ['en' => 'Car']]))->altAttribute())->toBe('Car')
        ->and(MediaAlt::for(makeMedia(['alt' => ['de' => 'Wagen']]))->altAttribute(fallback: 'Product name'))->toBe('Product name')
        ->and(MediaAlt::for(makeMedia())->altAttribute())->toBe('');
});

it('takes an explicit locale', function (): void {
    expect(MediaAlt::for(makeMedia(['alt' => ['pl' => 'Auto', 'de' => 'Wagen']]))->altAttribute('de'))->toBe('Wagen');
});

it('gives an empty alt for a decorative image whatever is stored', function (): void {
    $alt = MediaAlt::for(makeMedia(['alt' => ['pl' => 'Auto'], 'alt_decorative' => true]));

    expect($alt->altAttribute(fallback: 'Name'))->toBe('')
        ->and($alt->isDecorative())->toBeTrue()
        ->and($alt->isMissing())->toBeFalse()
        ->and($alt->alt())->toBe('Auto');
});

it('never prints the media name unless configured', function (): void {
    $media = makeMedia(name: 'IMG_1234');

    expect(MediaAlt::for($media)->altAttribute())->toBe('');

    config()->set('filament-spatie-media-alt.fallback_to_media_name', true);

    expect(MediaAlt::for($media)->altAttribute())->toBe('IMG_1234')
        ->and(MediaAlt::for($media)->altAttribute(fallback: 'Given'))->toBe('Given');
});

it('uses a runtime fallback locale resolver over the config', function (): void {
    $media = makeMedia(['alt' => ['en' => 'Car', 'lt' => 'Automobilis']]);

    SpatieMediaAlt::fallbackLocaleUsing(fn (Media $media): string => 'lt');
    expect(MediaAlt::for($media)->altAttribute())->toBe('Automobilis');

    SpatieMediaAlt::fallbackLocaleUsing(null);
    config()->set('filament-spatie-media-alt.fallback_locale', 'en');
    expect(MediaAlt::for($media)->altAttribute())->toBe('Car');
});

it('does not call the fallback locale resolver for media without any text', function (): void {
    $calls = 0;
    SpatieMediaAlt::fallbackLocaleUsing(function (Media $media) use (&$calls): string {
        $calls++;

        return 'lt';
    });

    expect(MediaAlt::for(makeMedia())->altAttribute(fallback: 'Given'))->toBe('Given')
        ->and($calls)->toBe(0);

    expect(MediaAlt::for(makeMedia(['alt' => ['lt' => 'Automobilis']]))->altAttribute('en'))->toBe('Automobilis')
        ->and($calls)->toBe(1);
});

it('reports missing text per locale; a language-less text counts', function (): void {
    expect(MediaAlt::for(makeMedia(['alt' => ['en' => 'Car']]))->isMissing('pl'))->toBeTrue()
        ->and(MediaAlt::for(makeMedia(['alt' => ['en' => 'Car']]))->isMissing('en'))->toBeFalse()
        ->and(MediaAlt::for(makeMedia(['alt' => 'Plain']))->isMissing('pl'))->toBeFalse();
});

it('returns the text raw; escaping is the template job', function (): void {
    expect(MediaAlt::for(makeMedia(['alt' => '<b>"x"</b>']))->altAttribute())->toBe('<b>"x"</b>');
});
