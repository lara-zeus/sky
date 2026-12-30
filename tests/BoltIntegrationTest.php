<?php

use Filament\Facades\Filament;
use Filament\Forms\Components\RichEditor as FilamentRichEditor;
use Filament\Panel;
use Filament\Support\SupportServiceProvider;
use LaraZeus\Sky\Classes\BoltParser;
use LaraZeus\Sky\Editors\RichEditor;
use LaraZeus\Sky\Filament\RichEditor\CustomBlocks\BoltFormBlock;
use LaraZeus\Sky\SkyPlugin;

beforeEach(function (): void {
    app()->register(SupportServiceProvider::class);

    $panel = Panel::make()->id('admin')->default()->plugin(SkyPlugin::make());
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
});

it('does not decode arbitrary html entities in BoltParser', function (): void {
    $parser = new BoltParser;
    $content = '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>';

    expect($parser($content))->toBe($content);
});

it('allows enabling and disabling the bolt form block on SkyPlugin', function (): void {
    $plugin = SkyPlugin::make()->boltFormBlock(false);

    expect($plugin->hasBoltFormBlock())->toBeFalse();
});

it('hides BoltFormBlock when bolt is not installed', function (): void {
    $plugin = SkyPlugin::make()->boltFormBlock(true);

    expect($plugin->hasBoltFormBlock())->toBeFalse();

    $component = RichEditor::component();

    expect($component)->toBeInstanceOf(FilamentRichEditor::class);

    $reflection = new ReflectionProperty($component, 'customBlocks');
    $customBlocks = $reflection->getValue($component);

    expect($customBlocks ?? [])->toBeEmpty();
});

it('exposes BoltFormBlock metadata and escapes preview html', function (): void {
    expect(BoltFormBlock::getId())->toBe('bolt-form')
        ->and(BoltFormBlock::getLabel())->toBe('Bolt Form')
        ->and(BoltFormBlock::getIcon())->toBe('heroicon-o-clipboard-document-list')
        ->and(BoltFormBlock::getPreviewLabel([]))->toBe('Bolt Form')
        ->and(BoltFormBlock::getPreviewLabel(['slug' => 'contact-us']))->toBe('Bolt Form: contact-us')
        ->and(BoltFormBlock::toPreviewHtml(['slug' => '<script>alert(1)</script>']))
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>')
        ->and(BoltFormBlock::toHtml(['slug' => 'contact-us'], []))->toBe('');
});

it('renders html safely via RichEditor', function (): void {
    $html = RichEditor::render('<p>Hello World</p>');

    expect($html)->toContain('Hello World');
});
