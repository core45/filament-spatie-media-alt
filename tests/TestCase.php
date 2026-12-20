<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Core45\FilamentSpatieMediaAlt\FilamentSpatieMediaAltServiceProvider;
use Core45\FilamentSpatieMediaAlt\SpatieMediaAlt;
use Core45\FilamentSpatieMediaAlt\Tests\Fixtures\EditPost;
use Core45\FilamentSpatieMediaAlt\Tests\Fixtures\PostPolicy;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        SpatieMediaAlt::flush();
        EditPost::$components = null;
        EditPost::$modalComponents = null;
        PostPolicy::$allowUpdate = true;
        Storage::fake('public');

        Livewire::component('edit-post', EditPost::class);
    }

    protected function tearDown(): void
    {
        SpatieMediaAlt::flush();
        EditPost::$components = null;

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        // Same order as real package discovery: filament/* before livewire/livewire.
        return [
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            SchemasServiceProvider::class,
            NotificationsServiceProvider::class,
            InfolistsServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FormsServiceProvider::class,
            FilamentServiceProvider::class,
            LivewireServiceProvider::class,
            MediaLibraryServiceProvider::class,
            FilamentSpatieMediaAltServiceProvider::class,
        ];
    }

    public function defineEnvironment($app): void
    {
        config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        config()->set('media-library.disk_name', 'public');
        config()->set('filament.default_filesystem_disk', 'public');
        config()->set('media-library.queue_conversions_by_default', false);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }
}
