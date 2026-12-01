<x-filament-panels::page>
    <style>
        .wr-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .65rem; }
        .wr-metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr)); gap: .75rem; margin-block: 1rem; }
        .wr-metric { padding: 1rem; border: 1px solid color-mix(in srgb, currentColor 16%, transparent); border-radius: .8rem; }
        .wr-value { margin-block: .25rem .65rem; font-size: 1.9rem; font-weight: 700; line-height: 1.15; }
        .wr-value, .wr-table { font-variant-numeric: tabular-nums; }
        .wr-track { height: .45rem; border-radius: .5rem; background: color-mix(in srgb, currentColor 12%, transparent); overflow: hidden; }
        .wr-track span { display: block; height: 100%; border-radius: inherit; background: var(--wr-series); }
        .wr-subtle { opacity: .8; font-size: .875rem; overflow-wrap: anywhere; }
        .wr-chart { margin-block: 1.25rem; }
        .wr-chart svg { display: block; width: 100%; height: auto; }
        .wr-history { margin-top: 1.25rem; }
        .wr-history summary { cursor: pointer; font-weight: 600; padding-block: .5rem; }
        .wr-table-wrap { overflow-x: auto; }
        .wr-table { width: 100%; text-align: start; font-size: .875rem; }
        .wr-table :is(th, td) { text-align: start; padding: .65rem .75rem; border-bottom: 1px solid color-mix(in srgb, currentColor 16%, transparent); }
        .wr-table :is(th, td):not(:nth-child(2)) { white-space: nowrap; }
    </style>

    @php
        $gaColors = ['#3684c6', '#8b69cb', '#18875d'];
        $gaMax = max(1, ...array_values($analytics ?: [0]));
        $devices = ['mobile' => ['Điện thoại', '#3684c6'], 'desktop' => ['Máy tính', '#18875d']];
        $chartUrl = $measurements->first()?->url;
        $chartRows = $measurements->where('url', $chartUrl)->sortBy('measured_at')->values();
        $timestamps = $chartRows->map(fn ($row) => strtotime($row->measured_at));
        $firstTime = $timestamps->min() ?? 0;
        $timeRange = ($timestamps->max() ?? 0) - $firstTime;
        $dateLabel = fn ($date) => \Illuminate\Support\Carbon::parse($date)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');
    @endphp

    <x-filament::section heading="Lượt truy cập trang web" description="28 ngày đến hết hôm qua">
        <div class="wr-actions" wire:init="loadAnalytics">
            <x-filament::button wire:click="loadAnalytics" wire:loading.attr="disabled" wire:target="loadAnalytics">Làm mới thống kê</x-filament::button>
            <span class="wr-subtle" role="status" wire:loading wire:target="loadAnalytics">Đang tải số liệu truy cập…</span>
        </div>

        @if ($analytics)
            <dl class="wr-metrics">
                @foreach ($analytics as $label => $value)
                    <div class="wr-metric" style="--wr-series: {{ $gaColors[$loop->index % count($gaColors)] }}">
                        <dt>{{ $label }}</dt>
                        <dd class="wr-value">{{ number_format($value, 0, ',', '.') }}</dd>
                        <div class="wr-track" aria-hidden="true"><span style="width: {{ 100 * $value / $gaMax }}%"></span></div>
                    </div>
                @endforeach
            </dl>
        @else
            <p class="wr-subtle" style="margin-top: 1rem" wire:loading.remove wire:target="loadAnalytics">Chưa có số liệu truy cập để hiển thị.</p>
        @endif
    </x-filament::section>

    <x-filament::section heading="Tốc độ tải trang" description="Điểm hiệu năng theo thiết bị">
        <div class="wr-actions">
            <x-filament::button wire:click="measure('mobile')" wire:loading.attr="disabled" wire:target="measure">Đo trên điện thoại</x-filament::button>
            <x-filament::button color="gray" wire:click="measure('desktop')" wire:loading.attr="disabled" wire:target="measure">Đo trên máy tính</x-filament::button>
            <span class="wr-subtle" role="status" wire:loading wire:target="measure">Đang đo hiệu năng…</span>
        </div>

        @if ($chartRows->isEmpty())
            <p class="wr-subtle" style="margin-top: 1rem">Chưa có kết quả đo.</p>
        @else
            <dl class="wr-metrics">
                @foreach ($devices as $device => [$label, $color])
                    @php
                        $latest = $chartRows->last(fn ($row) => $row->device === $device);
                    @endphp
                    <div class="wr-metric" style="--wr-series: {{ $color }}">
                        <dt>{{ $label }}</dt>
                        <dd class="wr-value">{{ $latest ? $latest->score . '/100' : 'Chưa đo' }}</dd>
                        @if ($latest)
                            <div class="wr-track" aria-hidden="true"><span style="width: {{ (int) $latest->score }}%"></span></div>
                        @endif
                    </div>
                @endforeach
            </dl>

            <figure class="wr-chart" aria-labelledby="wr-chart-title">
                <figcaption id="wr-chart-title">
                    <strong>Lịch sử điểm hiệu năng</strong>
                    <p class="wr-subtle">{{ $chartUrl }} · {{ $chartRows->count() }} lần đo</p>
                </figcaption>
                <svg viewBox="0 0 680 205" role="img" aria-label="Điểm tốc độ tải trang theo thời gian, từ 0 đến 100. Xem bảng lịch sử để đọc từng phép đo.">
                    @foreach ([100, 75, 50, 25, 0] as $tick)
                        @php
                            $y = 24 + (100 - $tick) * 1.5;
                        @endphp
                        <line x1="45" x2="658" y1="{{ $y }}" y2="{{ $y }}" stroke="currentColor" opacity=".15" />
                        <text x="36" y="{{ $y + 4 }}" text-anchor="end" fill="currentColor" font-size="13">{{ $tick }}</text>
                    @endforeach
                    @foreach ($devices as $device => [$label, $color])
                        @php
                            $points = $chartRows->where('device', $device)->map(fn ($row) => [
                                'x' => $timeRange > 0 ? 50 + round(600 * (strtotime($row->measured_at) - $firstTime) / $timeRange, 2) : 350,
                                'y' => 24 + (100 - (int) $row->score) * 1.5,
                                'row' => $row,
                            ]);
                        @endphp
                        @if ($points->count() > 1)
                            <polyline points="{{ $points->map(fn ($point) => $point['x'].','.$point['y'])->implode(' ') }}" fill="none" stroke="{{ $color }}" stroke-width="3" stroke-linejoin="round" />
                        @endif
                        @foreach ($points as $point)
                            <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4.5" fill="{{ $color }}">
                                <title>{{ $label }} · {{ $dateLabel($point['row']->measured_at) }} · {{ $point['row']->score }}/100</title>
                            </circle>
                        @endforeach
                    @endforeach
                    <text x="48" y="198" fill="currentColor" font-size="13">{{ $dateLabel($chartRows->first()->measured_at) }}</text>
                    @if ($timeRange > 0)
                        <text x="658" y="198" text-anchor="end" fill="currentColor" font-size="13">{{ $dateLabel($chartRows->last()->measured_at) }}</text>
                    @endif
                </svg>
            </figure>

            <details class="wr-history">
                <summary>Xem chi tiết các lần đo</summary>
                <div class="wr-table-wrap">
                    <table class="wr-table">
                        <thead>
                            <tr><th scope="col">Thời gian</th><th scope="col">Địa chỉ trang</th><th scope="col">Thiết bị</th><th scope="col">Điểm</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($measurements as $measurement)
                                <tr>
                                    <td>{{ $dateLabel($measurement->measured_at) }}</td>
                                    <td>{{ $measurement->url }}</td>
                                    <td>{{ $devices[$measurement->device][0] ?? $measurement->device }}</td>
                                    <td>{{ $measurement->score }}/100</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    </x-filament::section>
</x-filament-panels::page>
