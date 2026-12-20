<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\Actions;

use Closure;
use Core45\FilamentSpatieMediaAlt\AltTextOptions;
use Core45\FilamentSpatieMediaAlt\SpatieMediaAlt;
use Core45\FilamentSpatieMediaAlt\Support\AltTextStore;
use Core45\FilamentSpatieMediaAlt\Support\AltTextWriter;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * The hint action on an upload field: one modal that edits the alt text of
 * every saved image of the field and saves immediately.
 *
 * Every closure resolves the upload from the action's own schema context
 * (the injected `$component`), never from a captured instance, because
 * Filament clones fields and their actions for repeater items.
 *
 * @internal
 */
final class EditAltTextAction
{
    public static function for(SpatieMediaLibraryFileUpload $field, AltTextOptions $options): ?Action
    {
        if (! $options->enabled) {
            return null;
        }

        // The global switch only covers fields that accept nothing but images.
        // Evaluated lazily: `->image()` is chained after `configureUsing()` ran.
        if (! $options->explicit && ! self::acceptsOnlyImages($field)) {
            return null;
        }

        return Action::make(SpatieMediaAlt::ACTION_NAME)
            ->label(static fn (Component $component): string => self::label(self::upload($component), $options))
            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
            ->link()
            ->hidden(static function (Component $component) use ($options): bool {
                $upload = self::upload($component);
                $record = self::record($upload);

                return $upload->isHidden()
                    || (($record instanceof Model) && ! self::authorize($upload, $options, $record, null));
            })
            ->disabled(static function (Component $component): bool {
                $upload = self::upload($component);

                return $upload->isDisabled() || ! (self::record($upload) instanceof Model);
            })
            ->tooltip(static fn (Component $component): ?string => self::record(self::upload($component)) instanceof Model
                ? null
                : __('filament-spatie-media-alt::messages.action.save_record_first'))
            ->modalHeading(static fn (Component $component, array $arguments): string => self::heading(self::upload($component), $options, self::scopedUuid($arguments)))
            ->modalDescription(__('filament-spatie-media-alt::messages.modal.description'))
            ->modalSubmitActionLabel(__('filament-spatie-media-alt::messages.modal.submit'))
            ->modalWidth(static fn (array $arguments): Width => self::scopedUuid($arguments) === null ? Width::ThreeExtraLarge : Width::ExtraLarge)
            ->fillForm(static fn (Component $component, array $arguments): array => self::formData(self::upload($component), $options, self::scopedUuid($arguments)))
            ->schema(static fn (Component $component, array $arguments): array => self::formSchema(self::upload($component), $options, self::scopedUuid($arguments)))
            ->extraAttributes(static fn (Action $action, Component $component): array => self::previewButtonAttributes($action, self::upload($component), $options), merge: true)
            ->action(static function (array $data, Component $component) use ($options): void {
                self::save(self::upload($component), $options, $data);
            });
    }

    /**
     * True when every accepted type is an image type. A field that accepts
     * anything (no list) is not treated as an image field.
     */
    public static function acceptsOnlyImages(SpatieMediaLibraryFileUpload $upload): bool
    {
        $types = $upload->getAcceptedFileTypes();

        if ($types === null || $types === []) {
            return false;
        }

        foreach ($types as $type) {
            if (! is_string($type) || ! str_starts_with(strtolower($type), 'image/')) {
                return false;
            }
        }

        return true;
    }

    public static function upload(Component $component): SpatieMediaLibraryFileUpload
    {
        if (! $component instanceof SpatieMediaLibraryFileUpload) {
            throw new InvalidArgumentException('The alt text action must belong to a SpatieMediaLibraryFileUpload.');
        }

        return $component;
    }

    /**
     * The field's record, only once it exists in the database.
     */
    public static function record(SpatieMediaLibraryFileUpload $upload): ?Model
    {
        $record = $upload->getRecord();

        return ($record instanceof Model) && $record->exists ? $record : null;
    }

    /**
     * @return list<string>
     */
    public static function locales(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options): array
    {
        $locales = $upload->evaluate($options->locales ?? SpatieMediaAlt::globalOptions()->locales ?? config('filament-spatie-media-alt.locales', []));

        return self::cleanLocales($locales);
    }

    /**
     * @return list<string>
     */
    public static function requiredLocales(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options): array
    {
        $locales = self::locales($upload, $options);

        if ($locales === []) {
            return [AltTextStore::LANGUAGE_LESS];
        }

        $required = $upload->evaluate($options->requiredLocales ?? SpatieMediaAlt::globalOptions()->requiredLocales ?? config('filament-spatie-media-alt.required_locales'));

        if ($required === null) {
            return [$locales[0]];
        }

        $required = array_values(array_intersect(self::cleanLocales($required), $locales));

        // An empty or non-overlapping list would count every image as described.
        return $required === [] ? [$locales[0]] : $required;
    }

    public static function allowsDecorative(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options): bool
    {
        return (bool) $upload->evaluate($options->decorative ?? SpatieMediaAlt::globalOptions()->decorative ?? config('filament-spatie-media-alt.decorative', true));
    }

    public static function authorize(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options, Model $record, ?Media $media): bool
    {
        $callback = $options->authorize ?? SpatieMediaAlt::getAuthorizeUsing();

        if ($callback instanceof Closure) {
            return (bool) $upload->evaluate(
                $callback,
                namedInjections: ['record' => $record, 'media' => $media],
                typedInjections: array_filter([Model::class => $record, $record::class => $record, Media::class => $media]),
            );
        }

        if (Gate::getPolicyFor($record) !== null) {
            return Gate::allows('update', $record);
        }

        return true;
    }

    /**
     * Saved media of the field in the field's current order, and the number of
     * files that are in the form but not saved yet.
     *
     * With `$onlyUuid` (lowercase), only the saved media item with that uuid
     * is returned, if it is in the field state, and pending files are not
     * counted.
     *
     * @return array{media: list<Media>, pending: int}
     */
    public static function rows(SpatieMediaLibraryFileUpload $upload, ?string $onlyUuid = null): array
    {
        $record = self::record($upload);

        if (! $record instanceof Model || ! method_exists($record, 'getMedia')) {
            return ['media' => [], 'pending' => 0];
        }

        /** @var Collection<int, Media> $scoped */
        $scoped = $record->getMedia($upload->getCollection() ?? 'default');

        if ($upload->hasMediaFilter()) {
            $scoped = $upload->filterMedia($scoped);
        }

        $byUuid = $scoped->keyBy(static fn (Media $media): string => strtolower((string) $media->uuid));

        $media = [];
        $pending = 0;
        $seen = [];

        foreach ((array) ($upload->getRawState() ?? []) as $value) {
            if ($value instanceof TemporaryUploadedFile) {
                if ($onlyUuid === null) {
                    $pending++;
                }

                continue;
            }

            $uuid = is_string($value) ? strtolower($value) : null;

            if ($uuid === null || isset($seen[$uuid]) || ($onlyUuid !== null && $uuid !== $onlyUuid)) {
                continue;
            }

            $item = $byUuid->get($uuid);

            if (! $item instanceof Media) {
                if ($onlyUuid === null) {
                    $pending++;
                }

                continue;
            }

            $seen[$uuid] = true;
            $media[] = $item;
        }

        return ['media' => $media, 'pending' => $pending];
    }

    /**
     * `rows()` without the media the user may not edit, so the modal, the
     * count and the preview buttons never show an image's texts that the
     * writer would refuse to save.
     *
     * @return array{media: list<Media>, pending: int}
     */
    public static function editableRows(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options, ?string $onlyUuid = null): array
    {
        $rows = self::rows($upload, $onlyUuid);
        $record = self::record($upload);

        // The default (policy) check ignores the media item and already ran
        // for the whole field in `hidden()`; only a callback can tell images apart.
        if (! $record instanceof Model || ! ($options->authorize ?? SpatieMediaAlt::getAuthorizeUsing()) instanceof Closure) {
            return $rows;
        }

        $rows['media'] = array_values(array_filter(
            $rows['media'],
            static fn (Media $media): bool => self::authorize($upload, $options, $record, $media),
        ));

        return $rows;
    }

    /**
     * @param  list<string>  $requiredLocales
     */
    public static function isDescribed(Media $media, array $requiredLocales): bool
    {
        if (AltTextStore::isDecorative($media)) {
            return true;
        }

        $texts = AltTextStore::texts($media);

        foreach ($requiredLocales as $locale) {
            if (! isset($texts[$locale]) && ! isset($texts[AltTextStore::LANGUAGE_LESS])) {
                return false;
            }
        }

        return true;
    }

    /**
     * The media uuid a per-image button asked for, lowercased. Null when the
     * modal was opened for the whole field. A malformed argument scopes the
     * modal to nothing rather than widening it to every image.
     *
     * @param  array<mixed>  $arguments
     */
    public static function scopedUuid(array $arguments): ?string
    {
        if (! array_key_exists(SpatieMediaAlt::MEDIA_ARGUMENT, $arguments)) {
            return null;
        }

        $uuid = $arguments[SpatieMediaAlt::MEDIA_ARGUMENT];

        return is_string($uuid) && preg_match('/^[A-Za-z0-9-]{1,64}$/', $uuid) === 1 ? strtolower($uuid) : '';
    }

    /**
     * What the per-image buttons in the upload preview are built from, as one
     * attribute on the hint action. Only saved media the user may edit get a
     * button, and nothing is rendered while the field cannot be edited.
     *
     * Filament does not escape extra attribute values, so the JSON is escaped
     * here.
     *
     * @return array<string, string>
     */
    public static function previewButtonAttributes(Action $action, SpatieMediaLibraryFileUpload $upload, AltTextOptions $options): array
    {
        $record = self::record($upload);

        if (! config('filament-spatie-media-alt.preview_buttons', true) || ! $record instanceof Model || $upload->isDisabled()) {
            return [];
        }

        $required = self::requiredLocales($upload, $options);
        $media = [];

        foreach (self::editableRows($upload, $options)['media'] as $item) {
            $media[strtolower((string) $item->uuid)] = self::isDescribed($item, $required);
        }

        return [
            SpatieMediaAlt::PREVIEW_ATTRIBUTE => e(json_encode([
                'action' => $action->getName(),
                'argument' => SpatieMediaAlt::MEDIA_ARGUMENT,
                'context' => (object) $action->getContext(),
                'label' => __('filament-spatie-media-alt::messages.action.item_label'),
                'missingLabel' => __('filament-spatie-media-alt::messages.action.item_label_missing'),
                'media' => (object) $media,
            ], JSON_THROW_ON_ERROR)),
        ];
    }

    private static function heading(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options, ?string $onlyUuid): string
    {
        $media = $onlyUuid === null ? null : (self::editableRows($upload, $options, $onlyUuid)['media'][0] ?? null);

        if ($media instanceof Media) {
            return __('filament-spatie-media-alt::messages.modal.heading_single', ['file' => (string) $media->file_name]);
        }

        return __('filament-spatie-media-alt::messages.modal.heading', [
            'field' => (string) $upload->getLabel(),
        ]);
    }

    private static function label(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options): string
    {
        $media = self::editableRows($upload, $options)['media'];

        if ($media === []) {
            return __('filament-spatie-media-alt::messages.action.label');
        }

        $required = self::requiredLocales($upload, $options);
        $described = count(array_filter($media, static fn (Media $item): bool => self::isDescribed($item, $required)));

        return __('filament-spatie-media-alt::messages.action.label_with_count', [
            'described' => $described,
            'total' => count($media),
        ]);
    }

    /**
     * @return array{rows: array<string, array<string, mixed>>}
     */
    private static function formData(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options, ?string $onlyUuid): array
    {
        $locales = self::locales($upload, $options);
        $rows = [];

        foreach (self::editableRows($upload, $options, $onlyUuid)['media'] as $media) {
            $shown = self::shownValues($media, $locales);

            $rows[self::rowKey($media)] = [
                'uuid' => (string) $media->uuid,
                'shown' => json_encode($shown, JSON_THROW_ON_ERROR),
                'texts' => $locales === [] ? [] : array_map(static fn (?string $text): string => $text ?? '', $shown['texts']),
                'text' => $locales === [] ? ($shown['texts'][AltTextStore::LANGUAGE_LESS] ?? '') : '',
                'decorative' => $shown['decorative'],
            ];
        }

        return ['rows' => $rows];
    }

    /**
     * The modal row of one media item, keyed by the media id rather than by
     * position: when the field's media change between opening the modal and
     * submitting it, every row's data still lands on its own media item.
     */
    public static function rowKey(Media $media): string
    {
        return 'm'.$media->getKey();
    }

    /**
     * The values the modal shows for one media item; sent back on submit to
     * detect edits made by someone else meanwhile.
     *
     * @param  list<string>  $locales
     * @return array{texts: array<string, string|null>, decorative: bool}
     */
    public static function shownValues(Media $media, array $locales): array
    {
        $keys = $locales === [] ? [AltTextStore::LANGUAGE_LESS] : $locales;
        $stored = AltTextStore::texts($media);
        $texts = [];

        foreach ($keys as $key) {
            $texts[$key] = $stored[$key] ?? null;
        }

        return ['texts' => $texts, 'decorative' => AltTextStore::isDecorative($media)];
    }

    /**
     * @return array<Component>
     */
    private static function formSchema(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options, ?string $onlyUuid): array
    {
        $locales = self::locales($upload, $options);
        $required = self::requiredLocales($upload, $options);
        $decorative = self::allowsDecorative($upload, $options);
        $maxLength = (int) config('filament-spatie-media-alt.max_length', 250);
        ['media' => $media, 'pending' => $pending] = self::editableRows($upload, $options, $onlyUuid);

        $components = [];

        foreach ($media as $item) {
            $stored = AltTextStore::texts($item);
            $languageLess = $stored[AltTextStore::LANGUAGE_LESS] ?? null;
            $fileName = (string) $item->file_name;

            $inputs = [];

            if ($locales === []) {
                $inputs[] = TextInput::make('text')
                    ->label(__('filament-spatie-media-alt::messages.modal.alt'))
                    ->maxLength($maxLength)
                    ->markAsRequired();
            }

            foreach ($locales as $locale) {
                $inputs[] = TextInput::make('texts.'.$locale)
                    ->label(__('filament-spatie-media-alt::messages.modal.alt_locale', ['locale' => strtoupper($locale)]))
                    ->maxLength($maxLength)
                    ->placeholder($languageLess)
                    ->markAsRequired(in_array($locale, $required, true));
            }

            if ($decorative) {
                $inputs[] = Toggle::make('decorative')
                    ->label(__('filament-spatie-media-alt::messages.modal.decorative'))
                    ->helperText(__('filament-spatie-media-alt::messages.modal.decorative_help'));
            }

            $label = self::isDescribed($item, $required)
                ? $fileName
                : __('filament-spatie-media-alt::messages.modal.row_missing', ['file' => $fileName]);

            $components[] = Fieldset::make($label)
                ->statePath('rows.'.self::rowKey($item))
                ->columns(1)
                ->schema([
                    Hidden::make('uuid'),
                    Hidden::make('shown'),
                    ...self::preview($upload, $item),
                    ...$inputs,
                ]);
        }

        if ($pending > 0) {
            $components[] = Text::make(trans_choice('filament-spatie-media-alt::messages.modal.pending', $pending, ['count' => $pending]));
        }

        if ($media === [] && $pending === 0) {
            $components[] = Text::make($onlyUuid === null
                ? __('filament-spatie-media-alt::messages.modal.empty')
                : __('filament-spatie-media-alt::messages.modal.empty_single'));
        }

        return $components;
    }

    /**
     * @return list<Component>
     */
    private static function preview(SpatieMediaLibraryFileUpload $upload, Media $media): array
    {
        if (! str_starts_with((string) $media->mime_type, 'image/')) {
            return [];
        }

        $url = null;
        $conversion = $upload->getConversion();

        try {
            if ($upload->getVisibility() === 'private') {
                $url = $media->getTemporaryUrl(
                    now()->addMinutes((int) config('filament.temporary_file_url_expiry_minutes', 30))->endOfHour(),
                    (filled($conversion) && $media->hasGeneratedConversion($conversion)) ? $conversion : '',
                );
            }
        } catch (Throwable) {
            // The disk cannot create temporary URLs.
        }

        if ($url === null && filled($conversion) && $media->hasGeneratedConversion($conversion)) {
            $url = $media->getUrl($conversion);
        }

        try {
            $url ??= $media->getUrl();
        } catch (Throwable) {
            return [];
        }

        return [Image::make($url, (string) $media->file_name)->imageHeight('6rem')];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function save(SpatieMediaLibraryFileUpload $upload, AltTextOptions $options, array $data): void
    {
        $result = AltTextWriter::save($upload, $options, is_array($data['rows'] ?? null) ? $data['rows'] : []);

        if ($result->recordMissing) {
            Notification::make()
                ->danger()
                ->title(__('filament-spatie-media-alt::messages.notifications.record_missing'))
                ->send();

            return;
        }

        if ($result->unauthorized) {
            Notification::make()
                ->danger()
                ->title(__('filament-spatie-media-alt::messages.notifications.unauthorized'))
                ->send();

            return;
        }

        if ($result->refused > 0) {
            Notification::make()
                ->danger()
                ->title(trans_choice('filament-spatie-media-alt::messages.notifications.refused', $result->refused, ['count' => $result->refused]))
                ->send();
        }

        if ($result->conflicts > 0) {
            Notification::make()
                ->warning()
                ->title(trans_choice('filament-spatie-media-alt::messages.notifications.conflicts', $result->conflicts, ['count' => $result->conflicts]))
                ->persistent()
                ->send();
        }

        Notification::make()
            ->success()
            ->title(trans_choice('filament-spatie-media-alt::messages.notifications.saved', $result->saved, ['count' => $result->saved]))
            ->send();
    }

    /**
     * @return list<string>
     */
    private static function cleanLocales(mixed $locales): array
    {
        if (! is_array($locales)) {
            return [];
        }

        $clean = [];

        foreach ($locales as $locale) {
            if (! is_string($locale) || preg_match('/^[A-Za-z0-9_-]{1,35}$/', $locale) !== 1) {
                throw new InvalidArgumentException(sprintf('Invalid alt text locale [%s]: use letters, digits, "-" and "_".', is_scalar($locale) ? (string) $locale : get_debug_type($locale)));
            }

            $clean[$locale] = $locale;
        }

        return array_values($clean);
    }
}
