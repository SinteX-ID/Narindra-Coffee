@php
    $points = $chart['points'];
    $max = max(1, (int) $chart['max']);
    $count = count($points);
    $column = 28;
    $width = max(336, $count * $column);
    $baseline = 92;
    $barHeight = 72;
    $labelEvery = max(1, (int) ceil($count / 6));
@endphp

<div class="space-y-4">
    <div class="overflow-x-auto">
        <svg
            viewBox="0 0 {{ $width }} 120"
            class="h-40 w-full min-w-[336px]"
            role="img"
            aria-label="Grafik omzet {{ $chart['type'] === 'hour' ? 'per jam' : 'per hari' }}"
        >
            <line x1="0" y1="{{ $baseline }}" x2="{{ $width }}" y2="{{ $baseline }}" stroke="#111111" stroke-width="1"></line>

            @foreach ($points as $index => $point)
                @php
                    $height = (int) round(($point['value'] / $max) * $barHeight);
                    $x = $index * $column + 6;
                    $y = $baseline - $height;
                @endphp

                <rect x="{{ $x }}" y="{{ $y }}" width="16" height="{{ $height }}" fill="#111111"></rect>

                @if ($index % $labelEvery === 0 || $loop->last)
                    <text x="{{ $x + 8 }}" y="112" font-size="9" text-anchor="middle" fill="#6B6B6B">
                        {{ $point['label'] }}
                    </text>
                @endif
            @endforeach
        </svg>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[320px] text-left text-sm">
            <thead>
                <tr class="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted)]">
                    <th class="py-2 pr-3">{{ $chart['type'] === 'hour' ? 'Jam' : 'Tanggal' }}</th>
                    <th class="py-2 text-right">Omzet</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($points as $point)
                    <tr class="border-b border-[var(--color-border)]">
                        <td class="py-2 pr-3">{{ $point['label_full'] ?? $point['label'] }}</td>
                        <td class="py-2 text-right font-semibold">{{ rupiah($point['value']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
