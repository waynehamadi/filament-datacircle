<?php

declare(strict_types=1);

use Datacircle\Filament\DatacirclePlugin;
use Datacircle\Filament\Pages\ApiPlans;
use Datacircle\Filament\Pages\GtmApis;
use Datacircle\Filament\Widgets\BestPlans;
use Filament\Actions\Testing\TestAction;

use function Pest\Livewire\livewire;

// The live API, https://api.datacircle.dev/v1: DATACIRCLE_LIVE=1 vendor/bin/pest
beforeEach(function () {
    if (! live()) {
        $this->markTestSkipped('set DATACIRCLE_LIVE=1 to call the live API');
    }
});

it('lists every live API and its best plans', function () {
    $apis = DatacirclePlugin::get()->data()->apis();
    $email = collect($apis)->firstWhere('slug', 'email-finder');

    expect(count($apis))->toBeGreaterThan(100)
        ->and($email['best']['provider'])->toBeString();

    $component = livewire(GtmApis::class)
        ->assertOk()
        ->assertSee([$apis[0]['api'], $apis[0]['slug'], $apis[0]['best']['provider']])
        ->searchTable('email-finder')
        ->assertSee($email['api'])
        ->assertDontSee($apis[0]['sheetPage']);
    assertModalSee($component->mountAction(TestAction::make('best')->table('email-finder')), [$email['api'].': best plans', '#1', '#10', 'plans in all', $email['bestPage']]);
});

it('searches the live plans', function () {
    $component = livewire(ApiPlans::class)
        ->assertOk()
        ->filterTable('api', 'email-finder')
        ->filterTable('order', 'price')
        ->searchTable('hunter');

    $records = $component->instance()->getTable()->getRecords();
    expect($records->total())->toBeGreaterThan(0);
    foreach ($records as $plan) {
        expect($plan['api'])->toBe('Employee email')
            ->and(mb_strtolower($plan['provider'].' '.$plan['plan']))->toContain('hunter')
            ->and($plan['page'])->toStartWith('https://datacircle.dev/');
    }
    $prices = collect($records->items())->pluck('perThousand')->filter(fn ($price) => $price !== null)->values()->all();
    $sorted = $prices;
    sort($sorted);
    expect($prices)->toBe($sorted);

    $first = $records->keys()->first();
    assertModalSee($component->mountAction(TestAction::make('provider')->table($first)), [$records->first()['provider'].' on every API', 'Employee email', 'https://datacircle.dev/']);
});

it("shows the live best plans of the dashboard's API", function () {
    livewire(BestPlans::class)
        ->assertOk()
        ->assertSee(['Employee email: best plans', '#1', '#2', '#3', 'https://datacircle.dev/best-email-finder-api'])
        ->assertDontSee('#4');

    livewire(BestPlans::class, ['api' => 'phone-finder', 'limit' => 2])
        ->assertSee(['#1', '#2', 'https://datacircle.dev/best-phone-finder-api'])
        ->assertDontSee('#3');

    livewire(BestPlans::class, ['api' => 'no-such-api'])
        ->assertSee(["Datacircle's API did not answer", 'no API has the slug no-such-api']);
});

it("says the live API's words for an unknown provider", function () {
    expect(fn () => DatacirclePlugin::get()->data()->provider('No Such Provider Here'))
        ->toThrow(Datacircle\Laravel\ApiError::class, 'no provider has the slug no-such-provider-here');
});
