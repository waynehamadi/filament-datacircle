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
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Every GTM API on Datacircle (GET /apis), its best plan, and its best plans in a modal (GET /apis/{slug}/best).
 */
class GtmApis extends Page implements HasTable
{
    use CallsDatacircle;
    use InteractsWithTable;

    /** @var string|null */
    #[Url(as: 'search')]
    public $tableSearch = '';

    protected string $view = 'datacircle::pages.table';

    protected static ?string $title = 'GTM APIs';

    protected static ?string $slug = 'gtm-apis';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return DatacirclePlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return DatacirclePlugin::get()->getNavigationSort();
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (?string $search, int $page, int|string $recordsPerPage): LengthAwarePaginator => $this->rows($search, $page, (int) $recordsPerPage))
            ->searchable()
            ->searchPlaceholder('API name or slug')
            ->columns([
                TextColumn::make('api')
                    ->label('API')
                    ->description(fn (array $record): string => $record['slug'])
                    ->url(fn (array $record): ?string => $record['sheetPage'] ?? null)
                    ->openUrlInNewTab(),
                TextColumn::make('plans')
                    ->label('Plans')
                    ->formatStateUsing(fn ($state): string => DatacircleData::number($state)),
                TextColumn::make('providers')
                    ->label('Providers')
                    ->formatStateUsing(fn ($state): string => DatacircleData::number($state)),
                TextColumn::make('best.provider')
                    ->label('Best plan')
                    ->description(fn (array $record): ?string => $record['best']['plan'] ?? null)
                    ->placeholder('—'),
                TextColumn::make('best.score')
                    ->label('Score')
                    ->tooltip('Out of 100')
                    ->formatStateUsing(fn ($state): string => DatacircleData::number($state))
                    ->placeholder('—'),
                TextColumn::make('best.perThousand')
                    ->label('Per 1,000')
                    ->tooltip('Dollars for 1,000 items on the best plan')
                    ->formatStateUsing(fn ($state): string => '$'.DatacircleData::number($state))
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('best')
                    ->label('Best plans')
                    ->icon('heroicon-m-trophy')
                    ->modalHeading(fn (array $record): string => $record['api'].': best plans')
                    ->modalContent(fn (array $record): View => $this->bestView($record['slug']))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('plans')
                    ->label('Search its plans')
                    ->icon('heroicon-m-magnifying-glass')
                    ->url(fn (array $record): string => ApiPlans::getUrl(['filters' => ['api' => ['value' => $record['slug']]]])),
            ])
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->description(static::datacircleCredit())
            ->emptyStateHeading(fn (): string => $this->datacircleEmptyHeading('No API matches'))
            ->emptyStateDescription(fn (): ?string => $this->datacircleEmptyDescription());
    }

    /**
     * The APIs whose name or slug holds every word searched, the API's own order kept.
     */
    protected function rows(?string $search, int $page, int $perPage): LengthAwarePaginator
    {
        $apis = $this->callDatacircle(fn (DatacircleData $data): array => $data->apis(), []);

        $words = preg_split('/\s+/', Str::lower(Str::ascii(trim((string) $search))), -1, PREG_SPLIT_NO_EMPTY);
        if ($words) {
            $apis = array_values(array_filter($apis, function (array $api) use ($words): bool {
                $text = Str::lower(Str::ascii($api['api'].' '.$api['slug']));

                return collect($words)->every(fn (string $word): bool => str_contains($text, $word));
            }));
        }

        $perPage = max(1, $perPage);
        $rows = [];
        foreach (array_slice($apis, ($page - 1) * $perPage, $perPage) as $api) {
            $rows[$api['slug']] = $api;
        }

        return new LengthAwarePaginator($rows, count($apis), $perPage, $page);
    }

    protected function bestView(string $slug): View
    {
        $answer = $this->callDatacircle(fn (DatacircleData $data): array => $data->best($slug, 10), null);

        return view('datacircle::modals.best', ['answer' => $answer, 'error' => $this->datacircleError]);
    }
}
