<?php

namespace LaraZeus\Sky\Editors;

use Filament\Forms\Components\RichEditor as FilamentRichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\Textarea;
use Filament\Support\Components\Component;
use LaraZeus\Bolt\Facades\Bolt;
use LaraZeus\Sky\Classes\ContentEditor;
use LaraZeus\Sky\Filament\RichEditor\CustomBlocks\BoltFormBlock;
use LaraZeus\Sky\SkyPlugin;

class RichEditor implements ContentEditor
{
    public static function component(): Component
    {
        if (class_exists(FilamentRichEditor::class)) {
            $editor = FilamentRichEditor::make('content')
                ->required();

            $currentPanel = filament()->getCurrentPanel();

            if (
                $currentPanel !== null
                && $currentPanel->hasPlugin('zeus-sky')
                && SkyPlugin::get()->hasBoltFormBlock()
            ) {
                $editor->customBlocks([
                    BoltFormBlock::class,
                ]);
            }

            return $editor;
        }

        return Textarea::make('content')->required();
    }

    public static function render(string $content): string
    {
        if (class_exists(RichContentRenderer::class)) {
            $renderer = RichContentRenderer::make($content);

            if (class_exists(Bolt::class)) {
                $renderer->customBlocks([
                    BoltFormBlock::class,
                ]);
            }

            return $renderer->toHtml();
        }

        return str(html_entity_decode($content))->sanitizeHtml()->toString();
    }
}
