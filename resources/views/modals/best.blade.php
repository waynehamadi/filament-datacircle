@php($number = \Datacircle\Filament\DatacircleData::number(...))
<div style="display: grid; gap: 0.75rem;">
    @if ($answer === null)
        <p>{{ $error }}</p>
    @else
        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
            <thead>
                <tr style="text-align: start;">
                    <th style="padding: 0.375rem 0.5rem; text-align: start;">Rank</th>
                    <th style="padding: 0.375rem 0.5rem; text-align: start;">Provider and plan</th>
                    <th style="padding: 0.375rem 0.5rem; text-align: end;" title="Out of 100">Score</th>
                    <th style="padding: 0.375rem 0.5rem; text-align: end;" title="Dollars for 1,000 items">Per 1,000</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($answer['plans'] as $plan)
                    <tr style="border-top: 1px solid rgba(127, 127, 127, 0.25);">
                        <td style="padding: 0.375rem 0.5rem;">{{ $plan['rank'] === null ? '—' : '#'.$plan['rank'] }}</td>
                        <td style="padding: 0.375rem 0.5rem;">
                            <x-filament::link :href="$plan['page'] ?? $answer['bestPage']" target="_blank" rel="noopener">{{ $plan['provider'] }}</x-filament::link>
                            <div style="opacity: 0.7;">{{ \Datacircle\Filament\DatacircleData::planName($plan) }}</div>
                        </td>
                        <td style="padding: 0.375rem 0.5rem; text-align: end;">{{ $number($plan['score']) }}</td>
                        <td style="padding: 0.375rem 0.5rem; text-align: end;">{{ $plan['perThousand'] === null ? '—' : '$'.$number($plan['perThousand']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p style="font-size: 0.875rem;">
            {{ $number($answer['total']) }} plans in all:
            <x-filament::link :href="$answer['bestPage']" target="_blank" rel="noopener">every {{ $answer['api'] }} plan, best first</x-filament::link>.
            @include('datacircle::credit')
        </p>
    @endif
</div>
