<?php

declare(strict_types=1);

namespace Datacircle\Filament\Pages;

use BackedEnum;
use Datacircle\Filament\Concerns\CallsDatacircle;
use Datacircle\Filament\DatacircleData;
use Datacircle\Filament\DatacirclePlugin;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Searches every plan (GET /plans) by API, provider or plan name, ordered by score, provider or price,
 * and shows a provider's rank on each API it sells (GET /providers/{slug}).
 */
class ApiPlans extends Page implements HasTable
{
    use CallsDatacircle;
    use InteractsWithTable;

    /** @var array<string, mixed>|null */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    /** @var string|null */
    #[Url(as: 'search')]
    public $tableSearch = '';

    protected string $view = 'datacircle::pages.table';

    protected static ?string $title = 'GTM API plans';

    protected static ?string $slug = 'gtm-api-plans';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return DatacirclePlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        $sort = DatacirclePlugin::get()->getNavigationSort();

        return $sort === null ? null : $sort + 1;
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (?string $search, ?array $filters, int $page, int|string $recordsPerPage): LengthAwarePaginator => $this->rows($search, $filters ?? [], $page, (int) $recordsPerPage))
            ->searchable()
            ->searchPlaceholder('Provider or plan name')
            ->columns([
                TextColumn::make('rank')
                    ->label('Rank')
                    ->tooltip("The plan's place among the scored plans of its API")
                    ->formatStateUsing(fn ($state): string => '#'.$state)
                    ->placeholder('—'),
                TextColumn::make('api')
                    ->label('API'),
                TextColumn::make('provider')
                    ->label('Provider')
                    ->description(fn (array $record): ?string => DatacircleData::planName($record))
                    ->url(fn (array $record): ?string => $record['page'] ?? null)
                    ->openUrlInNewTab(),
                TextColumn::make('score')
                    ->label('Score')
                    ->tooltip('Out of 100')
                    ->formatStateUsing(fn ($state): string => DatacircleData::number($state))
                    ->placeholder('—'),
                TextColumn::make('perThousand')
                    ->label('Per 1,000')
                    ->tooltip('Dollars for 1,000 items')
                    ->formatStateUsing(fn ($state): string => '$'.DatacircleData::number($state))
                    ->placeholder('—'),
                TextColumn::make('pay')
                    ->label('Price')
                    ->formatStateUsing(fn ($state, array $record): string => DatacircleData::number($state).' '.($record['currency'] ?? ''))
                    ->description(fn (array $record): ?string => $record['billing'] ?? null)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('api')
                    ->label('API')
                    ->options(fn (): array => $this->apiOptions())
                    ->searchable(),
                SelectFilter::make('order')
                    ->label('Order')
                    ->options([
                        'score' => 'Best score first',
                        'price' => 'Cheapest per 1,000 first',
                        'provider' => 'Provider, A to Z',
                    ])
                    ->default('score')
                    ->selectablePlaceholder(false),
            ], layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->recordActions([
                Action::make('provider')
                    ->label('Provider ranks')
                    ->icon('heroicon-m-building-office')
                    ->modalHeading(fn (array $record): string => $record['provider'].' on every API')
                    ->modalContent(fn (array $record): View => $this->providerView($record['provider']))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
            ])
            ->paginated([10, 25, 50])
            ->description(static::datacircleCredit())
            ->emptyStateHeading(fn (): string => $this->datacircleEmptyHeading('No plan matches'))
            ->emptyStateDescription(fn (): ?string => $this->datacircleEmptyDescription());
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function rows(?string $search, array $filters, int $page, int $perPage): LengthAwarePaginator
    {
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;
        $api = $filters['api']['value'] ?? null;
        $sort = $filters['order']['value'] ?? null;

        $answer = $this->callDatacircle(
            fn (DatacircleData $data): array => $data->plans(
                api: filled($api) ? (string) $api : null,
                query: filled($search) ? trim((string) $search) : null,
                sort: in_array($sort, ['score', 'price', 'provider'], true) ? $sort : 'score',
                limit: $perPage,
                offset: $offset,
            ),
            ['total' => 0, 'plans' => []],
        );

        $rows = [];
        foreach ($answer['plans'] as $i => $plan) {
            $rows['p'.($offset + $i)] = $plan;
        }

        return new LengthAwarePaginator($rows, (int) $answer['total'], $perPage, $page);
    }

    /**
     * @return array<string, string>
     */
    protected function apiOptions(): array
    {
        $apis = $this->callDatacircle(fn (DatacircleData $data): array => $data->apis(), []);

        return collect($apis)->mapWithKeys(fn (array $api): array => [$api['slug'] => $api['api']])->all();
    }

    protected function providerView(string $provider): View
    {
        $answer = $this->callDatacircle(fn (DatacircleData $data): array => $data->provider($provider), null);

        return view('datacircle::modals.provider', ['answer' => $answer, 'error' => $this->datacircleError]);
    }
}
