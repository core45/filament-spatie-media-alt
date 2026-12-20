<?php

declare(strict_types=1);

use Illuminate\Support\Arr;

/**
 * @return array<string, array{string}>
 */
function shippedLocales(): array
{
    $locales = [];

    foreach (glob(dirname(__DIR__, 2).'/resources/lang/*', GLOB_ONLYDIR) ?: [] as $directory) {
        $locales[basename($directory)] = [basename($directory)];
    }

    return $locales;
}

it('ships every language with the keys and placeholders of English', function (string $locale): void {
    $english = Arr::dot(require dirname(__DIR__, 2).'/resources/lang/en/messages.php');
    $translated = Arr::dot(require dirname(__DIR__, 2).'/resources/lang/'.$locale.'/messages.php');

    expect(array_keys($translated))->toBe(array_keys($english));

    foreach ($english as $key => $text) {
        preg_match_all('/:[a-z_]+/', (string) $text, $expected);
        preg_match_all('/:[a-z_]+/', (string) $translated[$key], $actual);

        expect(array_unique($actual[0]))->toEqualCanonicalizing(array_unique($expected[0]), "{$locale}: {$key}");
    }
})->with(shippedLocales());

it('ships Croatian with its plural forms', function (): void {
    app()->setLocale('hr');

    expect(trans_choice('filament-spatie-media-alt::messages.notifications.saved', 0))->toBe('Ništa nije promijenjeno.')
        ->and(trans_choice('filament-spatie-media-alt::messages.notifications.saved', 1, ['count' => 1]))->toBe('Spremljen je 1 tekst slike.')
        ->and(trans_choice('filament-spatie-media-alt::messages.notifications.saved', 3, ['count' => 3]))->toBe('Spremljena su 3 teksta slika.')
        ->and(trans_choice('filament-spatie-media-alt::messages.notifications.saved', 5, ['count' => 5]))->toBe('Spremljeno je 5 tekstova slika.')
        ->and(trans_choice('filament-spatie-media-alt::messages.notifications.saved', 21, ['count' => 21]))->toBe('Spremljen je 21 tekst slike.');
});
