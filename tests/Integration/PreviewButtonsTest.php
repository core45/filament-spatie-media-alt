<?php

declare(strict_types=1);

use Core45\FilamentSpatieMediaAlt\FilamentSpatieMediaAltServiceProvider;
use Core45\FilamentSpatieMediaAlt\SpatieMediaAlt;
use Core45\FilamentSpatieMediaAlt\Tests\Fixtures\EditPost;
use Filament\Forms\Components\TextInput;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Vite;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The decoded JSON of the per-image button attribute, or null when the
 * rendered form has none.
 *
 * @return array<string, mixed>|null
 */
function previewButtonConfig(Testable $testable): ?array
{
    $html = $testable->html();

    if (preg_match('/'.preg_quote(SpatieMediaAlt::PREVIEW_ATTRIBUTE, '/').'="([^"]*)"/', $html, $matches) !== 1) {
        return null;
    }

    $config = json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5), true, flags: JSON_THROW_ON_ERROR);

    return is_array($config) ? $config : null;
}

it('scopes the modal to the image a preview button asked for', function (): void {
    $post = makePost();
    $first = addPhoto($post, name: 'first.jpg');
    $second = addPhoto($post, name: 'second.jpg');
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction()->arguments([SpatieMediaAlt::MEDIA_ARGUMENT => strtoupper((string) $second->uuid)]))
        ->assertActionDataSet(function (array $state) use ($second): array {
            expect(altRowUuids($state))->toBe([$second->uuid]);

            return [];
        })
        ->assertMountedActionModalSee('Image text: second.jpg')
        ->setActionData([altRow($second, 'text') => 'A second photo'])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertActionHasLabel(altAction(), 'Image texts (1 of 2 described)');

    expect($second->refresh()->getCustomProperty('alt'))->toBe('A second photo')
        ->and($first->refresh()->getCustomProperty('alt'))->toBeNull();
});

it('shows nothing for a media argument outside the field', function (mixed $argument): void {
    $post = makePost();
    $own = addPhoto($post);
    $other = addPhoto(makePost('Other'), name: 'other.jpg');
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    $uuid = $argument === 'other' ? $other->uuid : $argument;

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction()->arguments([SpatieMediaAlt::MEDIA_ARGUMENT => $uuid]))
        ->assertActionDataSet(function (array $state): array {
            expect(altRowUuids($state))->toBe([]);

            return [];
        })
        ->assertMountedActionModalSee('This image is not saved in this field, or you may not edit it.')
        ->assertMountedActionModalDontSee('other.jpg')
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($own->refresh()->getCustomProperty('alt'))->toBeNull()
        ->and($other->refresh()->getCustomProperty('alt'))->toBeNull();
})->with([
    'media of another record' => 'other',
    'array instead of a uuid' => [['a', 'b']],
    'malformed string' => '../../etc',
]);

it('describes the saved images for the preview buttons', function (): void {
    $post = makePost();
    $described = addPhoto($post, customProperties: ['alt' => 'A described photo']);
    $missing = addPhoto($post, name: 'missing.jpg');
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    $config = previewButtonConfig(Livewire::test(EditPost::class, ['record' => $post]));

    expect($config)->not->toBeNull()
        ->and($config['action'])->toBe(SpatieMediaAlt::ACTION_NAME)
        ->and($config['argument'])->toBe(SpatieMediaAlt::MEDIA_ARGUMENT)
        ->and($config['context'])->toMatchArray(['schemaComponent' => 'form.photos'])
        ->and($config['label'])->toBe('Edit alt text')
        ->and($config['missingLabel'])->toBe('Alt text missing: edit')
        ->and($config['media'])->toBe([
            strtolower((string) $described->uuid) => true,
            strtolower((string) $missing->uuid) => false,
        ]);
});

it('escapes the preview button attribute', function (): void {
    $post = makePost();
    addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText()];
    app('translator')->addLines(['messages.action.item_label' => 'Say "hi" <b>'], 'en', 'filament-spatie-media-alt');

    $testable = Livewire::test(EditPost::class, ['record' => $post]);

    expect($testable->html())->not->toContain('Say "hi" <b>')
        ->and(previewButtonConfig($testable)['label'] ?? null)->toBe('Say "hi" <b>');
});

it('renders no preview button data while the images cannot be edited', function (): void {
    $post = makePost();
    addPhoto($post);

    EditPost::$components = fn (): array => [TextInput::make('title'), photosField()->withAltText()];
    expect(previewButtonConfig(Livewire::test(EditPost::class)))->toBeNull();

    EditPost::$components = fn (): array => [photosField()->withAltText()->disabled()];
    expect(previewButtonConfig(Livewire::test(EditPost::class, ['record' => $post])))->toBeNull();
});

it('leaves out images the user may not edit, in the buttons and in the modal', function (): void {
    $post = makePost();
    $allowed = addPhoto($post, name: 'allowed.jpg');
    $secret = addPhoto($post, customProperties: ['alt' => 'Secret text'], name: 'secret.jpg');
    EditPost::$components = fn (): array => [
        photosField()->withAltText(authorize: fn (?Media $media): bool => $media?->file_name !== 'secret.jpg'),
    ];

    $testable = Livewire::test(EditPost::class, ['record' => $post]);

    expect(previewButtonConfig($testable)['media'] ?? null)->toBe([strtolower((string) $allowed->uuid) => false]);

    $testable
        ->assertActionHasLabel(altAction(), 'Image texts (0 of 1 described)')
        ->mountAction(altAction())
        ->assertActionDataSet(function (array $state) use ($allowed): array {
            expect(altRowUuids($state))->toBe([$allowed->uuid]);

            return [];
        })
        ->assertMountedActionModalDontSee('Secret text');

    $testable
        ->mountAction(altAction()->arguments([SpatieMediaAlt::MEDIA_ARGUMENT => $secret->uuid]))
        ->assertMountedActionModalDontSee('Secret text')
        ->assertMountedActionModalSee('This image is not saved in this field, or you may not edit it.');
});

it('shows the single-image message for a uuid whose media no longer exists', function (): void {
    $post = makePost();
    $kept = addPhoto($post, name: 'kept.jpg');
    $gone = addPhoto($post, name: 'gone.jpg');
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    $testable = Livewire::test(EditPost::class, ['record' => $post]);
    $gone->delete();

    $testable
        ->mountAction(altAction()->arguments([SpatieMediaAlt::MEDIA_ARGUMENT => $gone->uuid]))
        ->assertMountedActionModalSee('This image is not saved in this field, or you may not edit it.')
        ->assertMountedActionModalDontSee('not saved yet')
        ->assertMountedActionModalDontSee('kept.jpg');
});

it('adds the preview button script to panel pages unless it is switched off', function (): void {
    $post = makePost();
    addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText()];
    $html = FilamentView::renderHook(PanelsRenderHook::SCRIPTS_AFTER)->toHtml();

    expect($html)->toContain(FilamentSpatieMediaAltServiceProvider::previewButtonsMarkup())
        ->and($html)->toContain('window.FilamentSpatieMediaAlt')
        ->and($html)->not->toContain('nonce=');

    config()->set('filament-spatie-media-alt.preview_buttons', false);

    expect(FilamentView::renderHook(PanelsRenderHook::SCRIPTS_AFTER)->toHtml())->not->toContain('FilamentSpatieMediaAlt')
        ->and(previewButtonConfig(Livewire::test(EditPost::class, ['record' => $post])))->toBeNull();
});

it('adds the CSP nonce to the preview button script', function (): void {
    Vite::useCspNonce('test-nonce-123');

    expect(FilamentSpatieMediaAltServiceProvider::previewButtonsMarkup())
        ->toContain('<script data-navigate-once nonce="test-nonce-123">')
        ->toContain('<style nonce="test-nonce-123">');
});
