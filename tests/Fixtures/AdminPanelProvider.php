<?php

namespace LaraZeus\Sky\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use LaraZeus\Sky\SkyPlugin;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->plugins([
                SkyPlugin::make(),
                SpatieTranslatablePlugin::make()->defaultLocales(['en']),
            ]);
    }
}
