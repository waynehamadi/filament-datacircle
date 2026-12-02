<?php

declare(strict_types=1);

namespace Datacircle\Filament\Concerns;

use Datacircle\Filament\DatacircleData;
use Datacircle\Filament\DatacirclePlugin;
use Illuminate\Contracts\View\View;
use RuntimeException;

/**
 * Calls the API for a page or a widget: an error is kept and shown in the table's empty state, in the API's own words.
 */
trait CallsDatacircle
{
    protected ?string $datacircleError = null;

    protected function datacircle(): DatacircleData
    {
        return DatacirclePlugin::get()->data();
    }

    /**
     * @template T
     *
     * @param  callable(DatacircleData): T  $call
     * @param  T  $otherwise  What the table shows when the call fails.
     * @return T
     */
    protected function callDatacircle(callable $call, mixed $otherwise): mixed
    {
        try {
            return $call($this->datacircle());
        } catch (RuntimeException $e) {
            // An ApiError (a 4xx) carries the API's own words; anything else the client's.
            $this->datacircleError = $e->getMessage();

            return $otherwise;
        }
    }

    protected function datacircleEmptyHeading(string $otherwise): string
    {
        return $this->datacircleError === null ? $otherwise : "Datacircle's API did not answer";
    }

    protected function datacircleEmptyDescription(): ?string
    {
        return $this->datacircleError;
    }

    protected static function datacircleCredit(): View
    {
        return view('datacircle::credit');
    }
}
