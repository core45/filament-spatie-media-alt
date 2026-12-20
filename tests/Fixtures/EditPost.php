<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\Tests\Fixtures;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

/**
 * A minimal Filament form on a Post. Each test sets the form's components
 * through `EditPost::$components`.
 */
class EditPost extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    /** @var (Closure(): array<mixed>)|null */
    public static ?Closure $components = null;

    public ?Post $record = null;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(?Post $record = null): void
    {
        $this->record = $record;
        $this->form->fill($record?->attributesToArray() ?? []);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components(static::$components instanceof Closure ? (static::$components)() : [])
            ->statePath('data')
            ->model($this->record ?? Post::class);
    }

    /** @var (Closure(): array<mixed>)|null */
    public static ?Closure $modalComponents = null;

    /**
     * A parent action whose modal holds an upload: the alt action is nested.
     */
    public function editPhotosAction(): Action
    {
        return Action::make('editPhotos')
            ->record(fn (): ?Post => $this->record)
            ->fillForm(fn (Post $record): array => $record->attributesToArray())
            ->schema(static::$modalComponents instanceof Closure ? (static::$modalComponents)() : [])
            ->action(fn (): null => null);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        if (! $this->record instanceof Post) {
            $this->record = Post::query()->create(['title' => $data['title'] ?? 'New']);
            $this->form->model($this->record)->saveRelationships();

            return;
        }

        $this->record->update(['title' => $data['title'] ?? $this->record->title]);
        $this->form->saveRelationships();
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                {{ $this->form }}

                <x-filament-actions::modals />
            </div>
            BLADE;
    }
}
