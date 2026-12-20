<?php

declare(strict_types=1);

use Core45\FilamentSpatieMediaAlt\SpatieMediaAlt;
use Core45\FilamentSpatieMediaAlt\Tests\Fixtures\EditPost;
use Core45\FilamentSpatieMediaAlt\Tests\Fixtures\Post;
use Core45\FilamentSpatieMediaAlt\Tests\Fixtures\PostPolicy;
use Core45\FilamentSpatieMediaAlt\Tests\Fixtures\SeparateConnectionMedia;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

function shownJson(?string $text = null, bool $decorative = false): string
{
    return json_encode(['texts' => ['*' => $text], 'decorative' => $decorative], JSON_THROW_ON_ERROR);
}

/**
 * A row whose hidden `uuid` (client state) was rewritten to point at another
 * media item: the attack surface of the modal.
 *
 * @return array{uuid: string, shown: string, text: string}
 */
function forgedRow(Media $target, string $text = 'Hacked'): array
{
    return ['uuid' => (string) $target->uuid, 'shown' => shownJson(), 'text' => $text];
}

/**
 * Asserts the modal lists exactly these media, in this order.
 *
 * @param  list<Media>  $media
 */
function expectRows(array $media): Closure
{
    return function (array $state) use ($media): array {
        expect(altRowUuids($state))->toBe(array_map(static fn (Media $item): string => (string) $item->uuid, $media));

        return [];
    };
}

it('refuses media of another record forged into the field state and a row uuid', function (): void {
    $post = makePost();
    $own = addPhoto($post);
    $foreign = addPhoto(makePost('Other'));
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->set('data.photos', [$own->uuid => $own->uuid, $foreign->uuid => $foreign->uuid])
        ->mountAction(altAction())
        ->assertActionDataSet(expectRows([$own]))
        ->setActionData([altRow($own) => forgedRow($foreign)])
        ->callMountedAction();

    expect($foreign->refresh()->hasCustomProperty('alt'))->toBeFalse()
        ->and($own->refresh()->hasCustomProperty('alt'))->toBeFalse();
});

it('ignores a row uuid that is not in the field state', function (): void {
    $post = makePost();
    $kept = addPhoto($post);
    $removed = addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->set('data.photos', [$kept->uuid => $kept->uuid])
        ->mountAction(altAction())
        ->assertActionDataSet(expectRows([$kept]))
        ->setActionData([altRow($kept) => forgedRow($removed)])
        ->callMountedAction();

    expect($removed->refresh()->hasCustomProperty('alt'))->toBeFalse();
});

it('refuses media of another collection forged into the field state and a row uuid', function (): void {
    $post = makePost();
    $photo = addPhoto($post);
    $document = addPhoto($post, collection: 'documents');
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->set('data.photos', [$photo->uuid => $photo->uuid, $document->uuid => $document->uuid])
        ->mountAction(altAction())
        ->assertActionDataSet(expectRows([$photo]))
        ->setActionData([altRow($photo) => forgedRow($document)])
        ->callMountedAction();

    expect($document->refresh()->hasCustomProperty('alt'))->toBeFalse();
});

it('refuses media hidden by the field media filter forged into the field state and a row uuid', function (): void {
    $post = makePost();
    $visible = addPhoto($post, customProperties: ['group' => 'a']);
    $filtered = addPhoto($post, customProperties: ['group' => 'b']);
    EditPost::$components = fn (): array => [
        photosField()
            ->filterMediaUsing(fn (Collection $media): Collection => $media->filter(fn (Media $item): bool => $item->getCustomProperty('group') === 'a'))
            ->withAltText(),
    ];

    Livewire::test(EditPost::class, ['record' => $post])
        ->set('data.photos', [$visible->uuid => $visible->uuid, $filtered->uuid => $filtered->uuid])
        ->mountAction(altAction())
        ->assertActionDataSet(expectRows([$visible]))
        ->setActionData([altRow($visible) => forgedRow($filtered)])
        ->callMountedAction();

    expect($filtered->refresh()->hasCustomProperty('alt'))->toBeFalse();
});

it('applies a positional media filter to the whole collection on save', function (): void {
    $post = makePost();
    $shown = addPhoto($post, name: 'shown.jpg');
    $hidden = addPhoto($post, name: 'hidden.jpg');
    EditPost::$components = fn (): array => [
        photosField()->filterMediaUsing(fn (Collection $media): Collection => $media->take(1))->withAltText(),
    ];

    Livewire::test(EditPost::class, ['record' => $post])
        ->set('data.photos', [$shown->uuid => $shown->uuid, $hidden->uuid => $hidden->uuid])
        ->mountAction(altAction())
        ->assertActionDataSet(expectRows([$shown]))
        ->setActionData([altRow($shown) => forgedRow($hidden)])
        ->callMountedAction();

    expect($hidden->refresh()->hasCustomProperty('alt'))->toBeFalse();
});

it('still saves through a positional media filter', function (): void {
    $post = makePost();
    $shown = addPhoto($post, name: 'shown.jpg');
    addPhoto($post, name: 'hidden.jpg');
    EditPost::$components = fn (): array => [
        photosField()->filterMediaUsing(fn (Collection $media): Collection => $media->take(1))->withAltText(),
    ];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($shown, 'text') => 'Shown'])
        ->callMountedAction();

    expect($shown->refresh()->getCustomProperty('alt'))->toBe('Shown');
});

it('saves the other rows when an image is deleted while the modal is open', function (): void {
    $post = makePost();
    $first = addPhoto($post, name: 'first.jpg');
    $second = addPhoto($post, name: 'second.jpg');
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    $component = Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($first, 'text') => 'First', altRow($second, 'text') => 'Second']);

    Media::query()->findOrFail($first->id)->delete();

    $component->callMountedAction();

    expect($second->refresh()->getCustomProperty('alt'))->toBe('Second');
});

it('runs the save transaction on the connection of the media model', function (): void {
    config()->set('database.connections.media_side', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    $default = DB::getDefaultConnection();
    DB::setDefaultConnection('media_side');
    (require __DIR__.'/../database/migrations/2024_01_01_000001_create_media_table.php')->up();
    DB::setDefaultConnection($default);
    config()->set('media-library.media_model', SeparateConnectionMedia::class);

    $post = makePost();
    $media = addPhoto($post);
    $levels = [];
    SpatieMediaAlt::authorizeUsing(function (?Media $media) use (&$levels): bool {
        if ($media instanceof Media) {
            $levels[] = DB::connection('media_side')->transactionLevel();
        }

        return true;
    });
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'text') => 'Car'])
        ->callMountedAction();

    // Rendering also authorizes each image (outside any transaction, level 0);
    // the writer's check is the only one inside the save transaction.
    expect($media)->toBeInstanceOf(SeparateConnectionMedia::class)
        ->and(array_values(array_filter($levels)))->toBe([1])
        ->and($media->refresh()->getCustomProperty('alt'))->toBe('Car');
});

it('does not overwrite a text someone else saved meanwhile', function (): void {
    $post = makePost();
    $media = addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    $component = Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'text') => 'Mine']);

    $other = Media::query()->findOrFail($media->id);
    $other->setCustomProperty('alt', 'Theirs')->save();

    $component->callMountedAction()->assertNotified();

    expect($media->refresh()->getCustomProperty('alt'))->toBe('Theirs');
});

it('merges only the changed locale when another locale changed meanwhile', function (): void {
    $post = makePost();
    $media = addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText(locales: ['en', 'pl'])];

    $component = Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'texts.en') => 'Car']);

    Media::query()->findOrFail($media->id)->setCustomProperty('alt', ['pl' => 'Auto'])->save();

    $component->callMountedAction();

    expect($media->refresh()->getCustomProperty('alt'))->toBe(['pl' => 'Auto', 'en' => 'Car']);
});

it('hides the action from a user the policy refuses', function (): void {
    Gate::policy(Post::class, PostPolicy::class);
    PostPolicy::$allowUpdate = false;
    $this->actingAs(new GenericUser(['id' => 1]));
    $post = makePost();
    addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionDoesNotExist(altAction());
});

it('checks the policy again on submit', function (): void {
    Gate::policy(Post::class, PostPolicy::class);
    $this->actingAs(new GenericUser(['id' => 1]));
    $post = makePost();
    $media = addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    $component = Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'text') => 'Allowed?']);

    PostPolicy::$allowUpdate = false;
    $component->callMountedAction();

    expect($media->refresh()->hasCustomProperty('alt'))->toBeFalse();
});

it('uses an app authorization callback with record and media', function (): void {
    $post = makePost();
    $allowed = addPhoto($post, name: 'allowed.jpg');
    $locked = addPhoto($post, name: 'locked.jpg');
    SpatieMediaAlt::authorizeUsing(fn (Model $record, ?Media $media): bool => $media?->file_name !== 'locked.jpg');
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($allowed, 'text') => 'One', altRow($locked, 'text') => 'Two'])
        ->callMountedAction()
        ->assertNotified();

    expect($allowed->refresh()->getCustomProperty('alt'))->toBe('One')
        ->and($locked->refresh()->hasCustomProperty('alt'))->toBeFalse();
});

it('lets a field authorize callback win over the global one', function (): void {
    $post = makePost();
    addPhoto($post);
    SpatieMediaAlt::authorizeUsing(fn (): bool => true);
    EditPost::$components = fn (): array => [photosField()->withAltText(authorize: fn (): bool => false)];

    Livewire::test(EditPost::class, ['record' => $post])
        ->assertActionDoesNotExist(altAction());
});

it('saves nothing when the record was soft-deleted after the modal opened', function (): void {
    $post = makePost();
    $media = addPhoto($post);
    EditPost::$components = fn (): array => [photosField()->withAltText()];

    $component = Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction())
        ->setActionData([altRow($media, 'text') => 'Too late']);

    $post->delete();
    $component->callMountedAction()->assertNotified('This record no longer exists. Nothing was saved.');

    expect($media->refresh()->hasCustomProperty('alt'))->toBeFalse();
});

it('keeps alt texts when the form reorders and saves the field', function (): void {
    $post = makePost();
    $first = addPhoto($post, customProperties: ['alt' => 'First']);
    $second = addPhoto($post, customProperties: ['alt' => 'Second']);
    EditPost::$components = fn (): array => [photosField()->reorderable()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->set('data.photos', [$second->uuid => $second->uuid, $first->uuid => $first->uuid])
        ->call('save')
        ->assertHasNoErrors();

    expect($first->refresh()->getCustomProperty('alt'))->toBe('First')
        ->and($second->refresh()->getCustomProperty('alt'))->toBe('Second')
        ->and($second->order_column)->toBeLessThan($first->order_column);
});

it('resolves each repeater item its own upload at mount and at submit', function (): void {
    $post = makePost();
    $childA = $post->children()->create(['title' => 'A']);
    $childB = $post->children()->create(['title' => 'B']);
    $photoA = addPhoto($childA);
    $photoB = addPhoto($childB);
    EditPost::$components = fn (): array => [
        Repeater::make('children')->relationship()->schema([
            TextInput::make('title'),
            photosField()->withAltText(),
        ]),
    ];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction(altAction("children.record-{$childB->id}.photos"))
        ->assertActionDataSet(expectRows([$photoB]))
        ->setActionData([altRow($photoB, 'text') => 'Second child'])
        ->callMountedAction()
        ->mountAction(altAction("children.record-{$childA->id}.photos"))
        ->assertActionDataSet(expectRows([$photoA]))
        ->setActionData([altRow($photoA, 'text') => 'First child'])
        ->callMountedAction();

    expect($photoA->refresh()->getCustomProperty('alt'))->toBe('First child')
        ->and($photoB->refresh()->getCustomProperty('alt'))->toBe('Second child');
});

it('disables the action on a repeater item that has no record yet', function (): void {
    $post = makePost();
    EditPost::$components = fn (): array => [
        Repeater::make('children')->relationship()->schema([
            TextInput::make('title'),
            photosField()->withAltText(),
        ]),
    ];

    Livewire::test(EditPost::class, ['record' => $post])
        ->set('data.children', ['new-item' => ['title' => 'Unsaved', 'photos' => []]])
        ->assertActionDisabled(altAction('children.new-item.photos'));
});

it('works for an upload inside a parent action modal', function (): void {
    $post = makePost();
    $media = addPhoto($post);
    EditPost::$modalComponents = fn (): array => [photosField()->withAltText()];

    Livewire::test(EditPost::class, ['record' => $post])
        ->mountAction('editPhotos')
        ->mountAction(altAction(schema: 'mountedActionSchema0'))
        ->setActionData([altRow($media, 'text') => 'From a modal'])
        ->callMountedAction();

    expect($media->refresh()->getCustomProperty('alt'))->toBe('From a modal');
});
