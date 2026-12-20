<?php

declare(strict_types=1);

use Core45\FilamentSpatieMediaAlt\SpatieMediaAlt;
use Core45\FilamentSpatieMediaAlt\Tests\Fixtures\EditPost;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

it('adds the action to a field that asks for it', function (): void {
    $post = makePost();
    addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionExists(altAction())
        ->assertActionVisible(altAction())
        ->assertActionEnabled(altAction())
        ->assertActionHasLabel(altAction(), 'Image texts (0 of 1 described)');
});

it('does not add the action without withAltText or the global switch', function (): void {
    $post = makePost();
    EditPost::$components = fn (): array => [photosField()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionDoesNotExist(altAction());
});

it('saves a language-less alt text from the modal', function (): void {
    $post = makePost();
    $media = addPhoto($post, customProperties: ['focal' => 'center']);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->assertActionDataSet([altRow($media, 'uuid') => $media->uuid, altRow($media, 'text') => ''])
        ->setActionData([altRow($media, 'text') => '  A red   car '])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertActionHasLabel(altAction(), 'Image texts (1 of 1 described)');

    $media->refresh();
    expect($media->getCustomProperty('alt'))->toBe('A red car')
        ->and($media->getCustomProperty('focal'))->toBe('center');
});

it('saves per-locale texts and marks only required locales', function (): void {
    $post = makePost();
    $media = addPhoto($post, customProperties: ['alt' => ['de' => 'Wagen']]);
    EditPost::$components = fn (): array => [photosField()->withAltText(locales: ['en', 'pl'], requiredLocales: ['en'])];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'texts.en') => 'Car', altRow($media, 'texts.pl') => 'Samochód'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($media->refresh()->getCustomProperty('alt'))->toBe(['de' => 'Wagen', 'en' => 'Car', 'pl' => 'Samochód']);
});

it('counts an image as described when its required locales have text', function (): void {
    $post = makePost();
    addPhoto($post, customProperties: ['alt' => ['en' => 'Car']]);
    addPhoto($post, customProperties: ['alt' => ['pl' => 'Auto']]);
    addPhoto($post, customProperties: ['alt_decorative' => true]);
    EditPost::$components = fn (): array => [photosField()->withAltText(locales: ['en', 'pl'])];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionHasLabel(altAction(), 'Image texts (2 of 3 described)');
});

it('accepts locales from a closure that receives the record', function (): void {
    $post = makePost('lt');
    $media = addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText(locales: fn (?Model $record): array => [$record?->title ?? 'en'])];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'texts.lt') => 'Automobilis'])
        ->callMountedAction();

    expect($media->refresh()->getCustomProperty('alt'))->toBe(['lt' => 'Automobilis']);
});

it('stores the decorative flag and keeps the texts', function (): void {
    $post = makePost();
    $media = addPhoto($post, customProperties: ['alt' => 'Divider']);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'decorative') => true])
        ->callMountedAction();

    $media->refresh();
    expect($media->getCustomProperty('alt_decorative'))->toBeTrue()
        ->and($media->getCustomProperty('alt'))->toBe('Divider');
});

it('hides the decorative switch when the field turns it off', function (): void {
    $post = makePost();
    addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText(decorative: false)];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->assertMountedActionModalDontSee('Decorative image');
});

it('rejects a text longer than the maximum', function (): void {
    $post = makePost();
    $media = addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'text') => str_repeat('a', 251)])
        ->callMountedAction()
        ->assertHasActionErrors([altRow($media, 'text') => 'max']);
});

it('lists images in the field order and unsaved uploads as pending', function (): void {
    $post = makePost();
    $first = addPhoto($post, name: 'first.jpg');
    $second = addPhoto($post, name: 'second.jpg');
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->set('data.photos.new-upload', UploadedFile::fake()->image('new.jpg'))
        ->mountAction(altAction())
        ->assertActionDataSet(function (array $state) use ($first, $second): array {
            expect(altRowUuids($state))->toBe([$first->uuid, $second->uuid]);

            return [];
        })
        ->assertMountedActionModalSee('1 new file is not saved yet');
});

it('lists images in the field order', function (): void {
    $post = makePost();
    $first = addPhoto($post, name: 'first.jpg');
    $second = addPhoto($post, name: 'second.jpg');
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->set('data.photos', [$second->uuid => $second->uuid, $first->uuid => $first->uuid])
        ->mountAction(altAction())
        ->assertActionDataSet(function (array $state) use ($first, $second): array {
            expect(altRowUuids($state))->toBe([$second->uuid, $first->uuid]);

            return [];
        });
});

it('keeps the app hint actions next to its own', function (): void {
    $post = makePost();
    EditPost::$components = fn (): array => [
        photosField()->hintAction(Action::make('appAction'))->withAltText()->hintActions([]),
    ];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionExists(TestAction::make('appAction')->schemaComponent('photos', schema: 'form'))
        ->assertActionExists(altAction());
});

it('keeps exactly one action when withAltText runs twice and the last call wins', function (): void {
    $post = makePost();
    $media = addPhoto($post);
    SpatieMediaAlt::enableEverywhere();
    $field = photosField()->withAltText(locales: ['en'])->withAltText(locales: ['pl']);
    EditPost::$components = fn (): array => [$field];

    expect(array_filter($field->getHintActions(), fn (Action $action): bool => $action->getName() === SpatieMediaAlt::ACTION_NAME))->toHaveCount(1);

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'texts.pl') => 'Auto'])
        ->callMountedAction();

    expect($media->refresh()->getCustomProperty('alt'))->toBe(['pl' => 'Auto']);
});

it('opts a field out with withAltText(false), also under the global switch', function (): void {
    $post = makePost();
    SpatieMediaAlt::enableEverywhere();
    EditPost::$components = fn (): array => [photosField()->withAltText(false)];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionDoesNotExist(altAction());
});

it('enables every image field with the global switch and skips non-image fields', function (): void {
    $post = makePost();
    SpatieMediaAlt::enableEverywhere(locales: ['en']);
    EditPost::$components = fn (): array => [
        photosField(),
        SpatieMediaLibraryFileUpload::make('files')->collection('files')->acceptedFileTypes(['application/pdf']),
        SpatieMediaLibraryFileUpload::make('anything')->collection('anything'),
    ];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionExists(altAction())
        ->assertActionDoesNotExist(altAction('files'))
        ->assertActionDoesNotExist(altAction('anything'));
});

it('uses the global locales on a field that only calls withAltText()', function (): void {
    $post = makePost();
    $media = addPhoto($post);
    SpatieMediaAlt::enableEverywhere(locales: fn (): array => ['lt']);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'texts.lt') => 'Automobilis'])
        ->callMountedAction();

    expect($media->refresh()->getCustomProperty('alt'))->toBe(['lt' => 'Automobilis']);
});

it('stops adding the action after disableEverywhere', function (): void {
    $post = makePost();
    SpatieMediaAlt::enableEverywhere();
    SpatieMediaAlt::disableEverywhere();
    EditPost::$components = fn (): array => [photosField()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionDoesNotExist(altAction());
});

it('forgets the global options after disableEverywhere', function (): void {
    $post = makePost();
    $media = addPhoto($post);
    SpatieMediaAlt::enableEverywhere(locales: ['lt'], decorative: false);
    SpatieMediaAlt::disableEverywhere();
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    expect(SpatieMediaAlt::globalOptions())->toBeNull();

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->assertMountedActionModalSee('Decorative image')
        ->setActionData([altRow($media, 'text') => 'Car'])
        ->callMountedAction();

    expect($media->refresh()->getCustomProperty('alt'))->toBe('Car');
});

it('requires the first locale when no required locale is one of the field locales', function (): void {
    $post = makePost();
    addPhoto($post, customProperties: ['alt' => ['pl' => 'Auto']]);
    EditPost::$components = fn (): array => [photosField()->withAltText(locales: ['en', 'pl'], requiredLocales: ['de'])];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionHasLabel(altAction(), 'Image texts (0 of 1 described)');
});

it('throws on an invalid locale code when the action renders', function (): void {
    $post = makePost();
    addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText(locales: ['en us'])];

    try {
        Livewire::test(EditPost::class, ['record' => $post]);
    } catch (Throwable $exception) {
        // Blade wraps the exception in a ViewException.
        while (! $exception instanceof InvalidArgumentException && $exception->getPrevious() instanceof Throwable) {
            $exception = $exception->getPrevious();
        }
    }

    expect($exception ?? null)->toBeInstanceOf(InvalidArgumentException::class)
        ->and($exception->getMessage())->toStartWith('Invalid alt text locale [en us]');
});

it('shows an explicit field even when it does not declare image types', function (): void {
    $post = makePost();
    EditPost::$components = fn (): array => [SpatieMediaLibraryFileUpload::make('photos')->collection('photos')->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionExists(altAction());
});

it('disables the action before the record exists', function (): void {
    EditPost::$components = fn (): array => [TextInput::make('title'), photosField()->withAltText()];

    Livewire::test(EditPost::class)
        ->assertActionDisabled(altAction());
});

it('disables the action on a disabled field and hides it on a hidden field', function (): void {
    $post = makePost();
    EditPost::$components = fn (): array => [
        photosField()->withAltText()->disabled(),
        SpatieMediaLibraryFileUpload::make('gallery')->collection('gallery')->image()->withAltText()->hidden(),
    ];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionDisabled(altAction())
        ->assertActionDoesNotExist(altAction('gallery'));
});

it('disables the action when a parent section is disabled', function (): void {
    $post = makePost();
    EditPost::$components = fn (): array => [
        Section::make('Media')->disabled()->schema([photosField()->withAltText()]),
    ];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionDisabled(altAction());
});
