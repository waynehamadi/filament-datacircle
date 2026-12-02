<?php

declare(strict_types=1);

namespace Datacircle\Filament;

use Illuminate\Support\ServiceProvider;

class DatacircleFilamentServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'datacircle');

        $this->publishes([
            __DIR__.'/../resources/views' => $this->app->resourcePath('views/vendor/datacircle'),
        ], 'datacircle-filament-views');
    }
}
