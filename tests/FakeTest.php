<?php

declare(strict_types=1);

use Datacircle\Filament\DatacircleData;
use Datacircle\Filament\DatacirclePlugin;
use Datacircle\Filament\Pages\ApiPlans;
use Datacircle\Filament\Pages\GtmApis;
use Datacircle\Filament\Widgets\BestPlans;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

beforeEach(function () {
    if (live()) {
        $this->markTestSkipped('a stand-in API test');
    }

    Http::fake(function (Request $request) {
        $path = parse_url($request->url(), PHP_URL_PATH);

        return match (true) {
            $path === '/v1/apis' => Http::response(fakeApis()),
            $path === '/v1/apis/email-finder/best' => Http::response(fakeBest()),
            $path === '/v1/apis/nope/best' => Http::response(['error' => 'no API has the slug nope', 'slugs' => ['email-finder']], 404),
            $path === '/v1/plans' => Http::response(['total' => 5503, 'offset' => (int) ($request['offset'] ?? 0), 'plans' => array_slice(fakeBest()['plans'], 0, (int) ($request['limit'] ?? 10))]),
            $path === '/v1/providers/hunter' => Http::response(fakeProvider()),
            default => Http::response(['error' => 'not found'], 404),
        };
    });
});

it('puts its two pages and its widget on the panel', function () {
    $panel = Filament::getPanel('admin');

    expect($panel->getPages())->toContain(GtmApis::class, ApiPlans::class)
        ->and($panel->getWidgets())->toContain(BestPlans::class)
        ->and(GtmApis::getUrl())->toEndWith('/admin/gtm-apis')
        ->and(ApiPlans::getUrl())->toEndWith('/admin/gtm-api-plans')
        ->and(GtmApis::getNavigationGroup())->toBe('Datacircle')
        ->and(DatacirclePlugin::get()->getBestFor())->toBe('email-finder')
        ->and(DatacirclePlugin::get()->getBestLimit())->toBe(3);
});

it('leaves out the pages or the widget when told', function () {
    $panel = \Filament\Panel::make()->id('other')->path('other')
        ->plugin(DatacirclePlugin::make()->pages(false)->dashboardWidget(false));

    expect($panel->getPages())->not->toContain(GtmApis::class)
        ->and($panel->getWidgets())->not->toContain(BestPlans::class)
        ->and(DatacirclePlugin::make()->bestFor('x', 500)->getBestLimit())->toBe(50);
});

it('writes numbers as the API gives them', function () {
    expect(DatacircleData::number(0.1497))->toBe('0.1497')
        ->and(DatacircleData::number(49.4007))->toBe('49.4007')
        ->and(DatacircleData::number(1250))->toBe('1,250')
        ->and(DatacircleData::number(84.0))->toBe('84')
        ->and(DatacircleData::number(null))->toBe('—');
});

it('lists every API with its best plan, and searches them', function () {
    livewire(GtmApis::class)
        ->assertOk()
        ->assertSee(['Employee email', 'email-finder', '5,503', 'GetProspect', 'Growth 50k', '$7.98', 'Lusha', '$0.1497', 'Resume parsing'])
        ->assertSee('https://datacircle.dev/email-finder-api-pricing')
        ->assertSee('https://datacircle.dev', false)
        ->searchTable('phone')
        ->assertSee('Employee phone')
        ->assertDontSee('Resume parsing');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.datacircle.dev/v1/apis' && $request->hasHeader('Accept-Encoding', 'gzip'));
});

it("shows an API's best plans in a modal", function () {
    assertModalSee(livewire(GtmApis::class)->mountAction(TestAction::make('best')->table('email-finder')), ['Employee email: best plans', 'Hunter', 'Starter', '80.5', '$0.0166', '5,503 plans in all', 'https://datacircle.dev/best-email-finder-api']);

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.datacircle.dev/v1/apis/email-finder/best') && $request['limit'] == 10);
});

it("links an API to a search of its plans", function () {
    livewire(GtmApis::class)
        ->assertActionHasUrl(TestAction::make('plans')->table('email-finder'), ApiPlans::getUrl(['filters' => ['api' => ['value' => 'email-finder']]]));
});

it('searches the plans by API, words and order, a page at a time', function () {
    livewire(ApiPlans::class)
        ->assertOk()
        ->assertSee(['GetProspect', 'Growth 50k, Email Finder', '#1', '84', '$7.98', '49 USD', 'monthly'])
        ->assertDontSee('terms terms')
        ->filterTable('api', 'email-finder')
        ->filterTable('order', 'price')
        ->searchTable('hunter starter')
        ->set('tableRecordsPerPage', 25)
        ->call('gotoPage', 3, 'page');

    Http::assertSent(function (Request $request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return str_starts_with($request->url(), 'https://api.datacircle.dev/v1/plans')
            && $query === ['api' => 'email-finder', 'query' => 'hunter starter', 'sort' => 'price', 'limit' => '25', 'offset' => '50'];
    });
});

it('fills the API filter from every API', function () {
    $options = livewire(ApiPlans::class)->instance()->getTable()->getFilter('api')->getOptions();

    expect($options)->toBe(['email-finder' => 'Employee email', 'phone-finder' => 'Employee phone', 'resume-parsing' => 'Resume parsing']);
});

it("shows a provider's rank on every API in a modal", function () {
    assertModalSee(livewire(ApiPlans::class)->mountAction(TestAction::make('provider')->table('p1')), ['Hunter on every API', 'https://hunter.io', 'plans on 2 APIs', 'Employee email', '#2', 'Starter', '$0.0166', 'Email validation']);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.datacircle.dev/v1/providers/hunter?plans=best');
});

it("shows the dashboard API's best plans", function () {
    livewire(BestPlans::class)
        ->assertOk()
        ->assertSee(['Employee email: best plans', 'GetProspect', 'Growth 50k', '#1', '84', '$7.98', 'Hunter', '$0.0166', 'All 5,503 plans'])
        ->assertSee('https://datacircle.dev/best-email-finder-api')
        ->assertSee('https://datacircle.dev/email-finder-apis/getprospect/growth-50k');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.datacircle.dev/v1/apis/email-finder/best?limit=3');
});

it("says the API's own words when it refuses", function () {
    livewire(BestPlans::class, ['api' => 'nope'])
        ->assertOk()
        ->assertSee(["Datacircle's API did not answer", 'no API has the slug nope']);
});

it('keeps an answer an hour, and none when told', function () {
    livewire(BestPlans::class);
    livewire(BestPlans::class);
    Http::assertSentCount(1);

    DatacirclePlugin::get()->cacheFor(0);
    livewire(BestPlans::class);
    livewire(BestPlans::class);
    Http::assertSentCount(3);
});
