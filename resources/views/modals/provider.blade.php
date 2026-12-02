@php($number = \Datacircle\Filament\DatacircleData::number(...))
<div style="display: grid; gap: 0.75rem;">
    @if ($answer === null)
        <p>{{ $error }}</p>
    @else
        <p style="font-size: 0.875rem;">
            <x-filament::link :href="$answer['website']" target="_blank" rel="noopener">{{ $answer['website'] }}</x-filament::link>:
            plans on {{ count($answer['apis']) }} {{ count($answer['apis']) === 1 ? 'API' : 'APIs' }}, its best plan on each.
        </p>
        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
            <thead>
                <tr>
                    <th style="padding: 0.375rem 0.5rem; text-align: start;">API</th>
                    <th style="padding: 0.375rem 0.5rem; text-align: start;" title="The provider's place on the API's sheet">Rank</th>
                    <th style="padding: 0.375rem 0.5rem; text-align: start;">Best plan</th>
                    <th style="padding: 0.375rem 0.5rem; text-align: end;" title="Out of 100">Score</th>
                    <th style="padding: 0.375rem 0.5rem; text-align: end;" title="Dollars for 1,000 items">Per 1,000</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($answer['apis'] as $api)
                    @php($plan = $api['plans'][0] ?? null)
                    <tr style="border-top: 1px solid rgba(127, 127, 127, 0.25);">
                        <td style="padding: 0.375rem 0.5rem;">
                            <x-filament::link :href="$api['sheetPage']" target="_blank" rel="noopener">{{ $api['api'] }}</x-filament::link>
                        </td>
                        <td style="padding: 0.375rem 0.5rem;">{{ $api['rank'] === null ? '—' : '#'.$api['rank'] }}</td>
                        <td style="padding: 0.375rem 0.5rem;">
                            @if ($plan)
                                <x-filament::link :href="$plan['page'] ?? $api['sheetPage']" target="_blank" rel="noopener">{{ \Datacircle\Filament\DatacircleData::planName($plan) }}</x-filament::link>
                            @else
                                —
                            @endif
                        </td>
                        <td style="padding: 0.375rem 0.5rem; text-align: end;">{{ $plan ? $number($plan['score'] ?? null) : '—' }}</td>
                        <td style="padding: 0.375rem 0.5rem; text-align: end;">{{ $plan && isset($plan['perThousand']) ? '$'.$number($plan['perThousand']) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p style="font-size: 0.875rem;">@include('datacircle::credit')</p>
    @endif
</div>
