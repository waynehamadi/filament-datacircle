<?php

declare(strict_types=1);

namespace Datacircle\Filament\Tests;

use Datacircle\Filament\DatacirclePlugin;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->plugin(DatacirclePlugin::make()->bestFor('email-finder', 3)->navigationGroup('Datacircle'));
    }
}
