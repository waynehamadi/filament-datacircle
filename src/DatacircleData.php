<?php

declare(strict_types=1);

namespace Datacircle\Filament;

use Datacircle\Laravel\DatacircleClient;
use Illuminate\Contracts\Cache\Repository;

/**
 * The four calls of Datacircle's public API (https://api.datacircle.dev/v1), each answer cached and cut to what the panel shows.
 * It needs no key. More at https://datacircle.dev
 */
class DatacircleData
{
    /** The keys of a plan the panel shows: a plan has about 90. */
    public const PLAN_KEYS = ['provider', 'api', 'plan', 'call', 'rank', 'score', 'perThousand', 'pay', 'currency', 'billing', 'termMonths', 'website', 'pricingPage', 'page'];

    /**
     * @param  int  $seconds  How long an answer is kept. 0 keeps none.
     */
    public function __construct(
        protected DatacircleClient $client,
        protected Repository $cache,
        protected int $seconds = 3600,
    ) {}

    /**
     * GET /apis: every API, best first as on the sheet, with its slug, plans, providers, best plan and pages.
     *
     * @return list<array<string, mixed>>
     */
    public function apis(): array
    {
        return $this->remember('apis', fn (): array => $this->client->apis());
    }

    /**
     * GET /apis/{slug}/best: the API's best plans by score, each with its rank.
     *
     * @return array{api: string, slug: string, sheetPage: string, bestPage: string, total: int, plans: list<array<string, mixed>>}
     */
    public function best(string $slug, int $limit = 10): array
    {
        return $this->remember("best:{$slug}:{$limit}", function () use ($slug, $limit): array {
            $answer = $this->client->best($slug, $limit);
            $answer['plans'] = array_map(self::plan(...), $answer['plans'] ?? []);

            return $answer;
        });
    }

    /**
     * GET /plans: the plans of every API or one, those whose provider or plan name holds every word of $query.
     *
     * @param  string  $sort  score (best first), provider or price (cheapest first).
     * @return array{total: int, offset: int, plans: list<array<string, mixed>>}
     */
    public function plans(?string $api = null, ?string $query = null, string $sort = 'score', int $limit = 10, int $offset = 0): array
    {
        $key = 'plans:'.md5(json_encode([$api, $query, $sort, $limit, $offset]));

        return $this->remember($key, function () use ($api, $query, $sort, $limit, $offset): array {
            $answer = $this->client->plans($api, $query, $sort, $limit, $offset);
            $answer['plans'] = array_map(self::plan(...), $answer['plans'] ?? []);

            return $answer;
        });
    }

    /**
     * GET /providers/{slug}?plans=best: the APIs a provider has plans on, its rank on each and its best plan there.
     *
     * @param  string  $provider  The provider's name (Bright Data) or slug (bright-data).
     * @return array{provider: string, slug: string, website: string, apis: list<array<string, mixed>>}
     */
    public function provider(string $provider): array
    {
        $slug = DatacircleClient::slugify($provider);

        return $this->remember("provider:{$slug}", function () use ($slug): array {
            $answer = $this->client->provider($slug, 'best');
            foreach ($answer['apis'] ?? [] as $i => $api) {
                $answer['apis'][$i]['plans'] = array_map(self::plan(...), $api['plans'] ?? []);
            }

            return $answer;
        });
    }

    /**
     * A number as the API gives it, digits kept, thousands separated: 0.1497, 49.4007, 1,250.
     */
    public static function number(int|float|null $value): string
    {
        if ($value === null) {
            return '—';
        }
        $text = (string) $value;
        if (str_contains($text, 'E')) {
            return $text;
        }
        $dot = strpos($text, '.');

        return number_format($value, $dot === false ? 0 : strlen($text) - $dot - 1);
    }

    /**
     * A plan's name, and its call's where the provider sells more than one call for the API: Free, Email Finder.
     *
     * @param  array<string, mixed>  $plan
     */
    public static function planName(array $plan): ?string
    {
        return implode(', ', array_filter([$plan['plan'] ?? null, $plan['call'] ?? null], 'filled')) ?: null;
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    protected static function plan(array $plan): array
    {
        return array_intersect_key($plan, array_flip(self::PLAN_KEYS));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $call
     * @return T
     */
    protected function remember(string $key, callable $call): mixed
    {
        if ($this->seconds <= 0) {
            return $call();
        }

        return $this->cache->remember('datacircle-filament:'.$key, $this->seconds, $call);
    }
}
