<?php

declare(strict_types=1);

namespace Datacircle\Filament;

use Datacircle\Filament\Pages\ApiPlans;
use Datacircle\Filament\Pages\GtmApis;
use Datacircle\Filament\Widgets\BestPlans;
use Datacircle\Laravel\DatacircleClient;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

/**
 * Adds Datacircle's GTM API rankings to a Filament panel: a dashboard widget with an API's best plans,
 * a page of every API and a page that searches every plan. Data from https://datacircle.dev's public API, no key.
 */
class DatacirclePlugin implements Plugin
{
    protected bool $hasPages = true;

    protected bool $hasWidget = true;

    protected string $bestFor = 'email-finder';

    protected int $bestLimit = 5;

    protected string|UnitEnum|null $navigationGroup = null;

    protected ?int $navigationSort = null;

    protected int $cacheSeconds = 3600;

    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * The plugin as the current panel has it, or its defaults where no panel does.
     */
    public static function get(): static
    {
        $panel = Filament::getCurrentPanel();

        if ($panel?->hasPlugin('datacircle')) {
            /** @var static */
            return $panel->getPlugin('datacircle');
        }

        return static::make();
    }

    public function getId(): string
    {
        return 'datacircle';
    }

    public function register(Panel $panel): void
    {
        if ($this->hasPages) {
            $panel->pages([GtmApis::class, ApiPlans::class]);
        }
        if ($this->hasWidget) {
            $panel->widgets([BestPlans::class]);
        }
    }

    public function boot(Panel $panel): void {}

    /**
     * Shows or hides the GTM APIs and API plans pages.
     */
    public function pages(bool $condition = true): static
    {
        $this->hasPages = $condition;

        return $this;
    }

    /**
     * Shows or hides the best plans widget on the dashboard.
     */
    public function dashboardWidget(bool $condition = true): static
    {
        $this->hasWidget = $condition;

        return $this;
    }

    /**
     * The API the dashboard widget ranks, by its slug as the GTM APIs page gives it (email-finder).
     */
    public function bestFor(string $slug, int $limit = 5): static
    {
        $this->bestFor = $slug;
        $this->bestLimit = max(1, min(50, $limit));

        return $this;
    }

    public function navigationGroup(string|UnitEnum|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    /**
     * How long an answer of the API is kept in the app's cache: an hour by default, 0 for none.
     */
    public function cacheFor(int $seconds): static
    {
        $this->cacheSeconds = max(0, $seconds);

        return $this;
    }

    public function hasPages(): bool
    {
        return $this->hasPages;
    }

    public function hasDashboardWidget(): bool
    {
        return $this->hasWidget;
    }

    public function getBestFor(): string
    {
        return $this->bestFor;
    }

    public function getBestLimit(): int
    {
        return $this->bestLimit;
    }

    public function getNavigationGroup(): string|UnitEnum|null
    {
        return $this->navigationGroup;
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }

    public function getCacheSeconds(): int
    {
        return $this->cacheSeconds;
    }

    public function data(): DatacircleData
    {
        return new DatacircleData(app(DatacircleClient::class), Cache::store(), $this->cacheSeconds);
    }
}
