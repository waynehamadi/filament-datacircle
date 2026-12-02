<?php

declare(strict_types=1);

use Datacircle\Filament\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * Answers as the API gives them, cut to the keys the plugin reads and one it drops (`use`).
 */
function plan(string $provider, string $plan, ?int $rank, ?float $score, ?float $perThousand, string $api = 'Employee email', string $slug = 'email-finder'): array
{
    $page = 'https://datacircle.dev/'.$slug.'-apis/'.strtolower(str_replace(' ', '-', $provider)).'/'.strtolower(str_replace(' ', '-', $plan));

    return ['provider' => $provider, 'api' => $api, 'plan' => $plan, 'call' => 'Email Finder', 'rank' => $rank, 'score' => $score, 'perThousand' => $perThousand,
        'pay' => 49, 'currency' => 'USD', 'billing' => 'monthly', 'termMonths' => 1, 'website' => 'https://example.com',
        'pricingPage' => 'https://example.com/pricing', 'page' => $page, 'use' => str_repeat('terms ', 50)];
}

function fakeApis(): array
{
    return [
        ['api' => 'Employee email', 'slug' => 'email-finder', 'plans' => 5503, 'providers' => 310, 'sheetPage' => 'https://datacircle.dev/email-finder-api-pricing',
            'bestPage' => 'https://datacircle.dev/best-email-finder-api', 'best' => ['provider' => 'GetProspect', 'plan' => 'Growth 50k', 'score' => 84, 'perThousand' => 7.98]],
        ['api' => 'Employee phone', 'slug' => 'phone-finder', 'plans' => 1200, 'providers' => 90, 'sheetPage' => 'https://datacircle.dev/phone-finder-api-pricing',
            'bestPage' => 'https://datacircle.dev/best-phone-finder-api', 'best' => ['provider' => 'Lusha', 'plan' => 'Pro', 'score' => 71.4, 'perThousand' => 0.1497]],
        ['api' => 'Resume parsing', 'slug' => 'resume-parsing', 'plans' => 324, 'providers' => 32, 'sheetPage' => 'https://datacircle.dev/resume-parsing-api-pricing',
            'bestPage' => 'https://datacircle.dev/best-resume-parsing-api', 'best' => null],
    ];
}

function fakeBest(): array
{
    return ['api' => 'Employee email', 'slug' => 'email-finder', 'sheetPage' => 'https://datacircle.dev/email-finder-api-pricing',
        'bestPage' => 'https://datacircle.dev/best-email-finder-api', 'total' => 5503,
        'plans' => [plan('GetProspect', 'Growth 50k', 1, 84.0, 7.98), plan('Hunter', 'Starter', 2, 80.5, 0.0166), plan('Snov', 'Pro', 3, 79.0, 12.5)]];
}

function fakeProvider(): array
{
    return ['provider' => 'Hunter', 'slug' => 'hunter', 'website' => 'https://hunter.io', 'apis' => [
        ['api' => 'Employee email', 'slug' => 'email-finder', 'rank' => 2, 'sheetPage' => 'https://datacircle.dev/email-finder-api-pricing',
            'bestPage' => 'https://datacircle.dev/best-email-finder-api', 'plans' => [plan('Hunter', 'Starter', 2, 80.5, 0.0166)]],
        ['api' => 'Email validation', 'slug' => 'email-validation', 'rank' => null, 'sheetPage' => 'https://datacircle.dev/email-validation-api-pricing',
            'bestPage' => 'https://datacircle.dev/best-email-validation-api', 'plans' => []],
    ]];
}

function live(): bool
{
    return (bool) getenv('DATACIRCLE_LIVE');
}

/**
 * What the open action's modal shows: Filament sends it as a partial, read by its own assertion where it has one (4.1 on).
 */
function assertModalSee(mixed $component, array $values): mixed
{
    if (Livewire\Features\SupportTesting\Testable::hasMacro('assertMountedActionModalSee')) {
        return $component->assertMountedActionModalSee($values);
    }

    $html = implode('', data_get($component->effects, 'partials', []));
    foreach ($values as $value) {
        expect($html)->toContain(e($value));
    }

    return $component;
}
