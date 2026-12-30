<?php

namespace LaraZeus\Sky\Filament\RichEditor\CustomBlocks;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Blade;
use LaraZeus\Bolt\BoltPlugin;
use LaraZeus\Bolt\Facades\Bolt;

class BoltFormBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'bolt-form';
    }

    public static function getLabel(): string
    {
        return 'Bolt Form';
    }

    public static function getIcon(): string
    {
        return 'heroicon-o-clipboard-document-list';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription('Select a Bolt form to embed in the content.')
            ->schema([
                Select::make('slug')
                    ->label('Form')
                    ->options(fn (): array => static::getFormOptions())
                    ->searchable()
                    ->required(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        $slug = is_string($config['slug'] ?? null) ? $config['slug'] : null;

        return $slug !== null && $slug !== ''
            ? 'Bolt Form: ' . $slug
            : static::getLabel();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): ?string
    {
        $label = e(static::getPreviewLabel($config));

        return <<<HTML
            <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 px-4 py-3 text-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                {$label}
            </div>
        HTML;
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): ?string
    {
        if (! class_exists(Bolt::class)) {
            return '';
        }

        $slug = $config['slug'] ?? null;

        if (! is_string($slug) || $slug === '') {
            return '';
        }

        // @phpstan-ignore-next-line
        $checkForm = BoltPlugin::getModel('Form')::where('slug', $slug)->first();

        if ($checkForm === null) {
            return '';
        }

        return Blade::render(
            '@push("styles") @filamentStyles @endpush <livewire:bolt.fill-form :inline="true" :slug="$slug" />',
            ['slug' => $checkForm->slug],
        );
    }

    /**
     * @return array<string, string>
     */
    protected static function getFormOptions(): array
    {
        if (! class_exists(Bolt::class)) {
            return [];
        }

        // @phpstan-ignore-next-line
        return BoltPlugin::getModel('Form')::query()
            ->pluck('name', 'slug')
            ->toArray();
    }
}
