<?php

declare(strict_types=1);

namespace Datacircle\Filament\Widgets;

use Datacircle\Filament\Concerns\CallsDatacircle;
use Datacircle\Filament\DatacircleData;
use Datacircle\Filament\DatacirclePlugin;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * An API's best plans by score (GET /apis/{slug}/best): the plugin's bestFor() API, or the one given
 * as BestPlans::make(['api' => 'phone-finder', 'limit' => 10]).
 */
class BestPlans extends TableWidget
{
    use CallsDatacircle;

    /** The API's slug: the plugin's bestFor() when left out. */
    public ?string $api = null;

    /** How many plans, 1 to 50: the plugin's when left out. */
    public ?int $limit = null;

    protected int|string|array $columnSpan = 'full';

    /** @var array<string, mixed>|null */
    protected ?array $answer = null;

    protected bool $called = false;

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn (): string => ($this->answer()['api'] ?? $this->slug()).': best plans')
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('rank')
                    ->label('Rank')
                    ->formatStateUsing(fn ($state): string => '#'.$state)
                    ->placeholder('—'),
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
            ])
            ->headerActions([
                Action::make('all')
                    ->label(fn (): string => 'All '.DatacircleData::number($this->answer()['total'] ?? null).' plans')
                    ->url(fn (): ?string => $this->answer()['bestPage'] ?? null)
                    ->openUrlInNewTab()
                    ->visible(fn (): bool => isset($this->answer()['bestPage'])),
            ])
            ->paginated(false)
            ->description(static::datacircleCredit())
            ->emptyStateHeading(fn (): string => $this->datacircleEmptyHeading('No plan yet'))
            ->emptyStateDescription(fn (): ?string => $this->datacircleEmptyDescription());
    }

    protected function slug(): string
    {
        return filled($this->api) ? (string) $this->api : DatacirclePlugin::get()->getBestFor();
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function answer(): ?array
    {
        if (! $this->called) {
            $this->called = true;
            $limit = max(1, min(50, $this->limit ?? DatacirclePlugin::get()->getBestLimit()));
            $this->answer = $this->callDatacircle(fn (DatacircleData $data): array => $data->best($this->slug(), $limit), null);
        }

        return $this->answer;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function rows(): array
    {
        $rows = [];
        foreach ($this->answer()['plans'] ?? [] as $i => $plan) {
            $rows['p'.$i] = $plan;
        }

        return $rows;
    }
}
