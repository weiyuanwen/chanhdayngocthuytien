<x-filament-panels::page>
    <style>
        .sales-summary-heading { margin: 0 0 .8rem; font-size: 1.125rem; font-weight: 700; }
        .sales-summary-scope { margin: 0 0 .8rem; font-size: .875rem; }
        .sales-summary-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: .75rem; }
        .sales-summary-card {
            min-width: 0; padding: 1rem; border: 1px solid #dce3de; border-radius: .875rem;
            background: #fff; color: #22332a;
        }
        .sales-summary-card-primary { padding: 1.125rem; background: #ecf6ef; border-color: #c2dbca; }
        .sales-summary-card dt { font-size: .875rem; font-weight: 600; }
        .sales-summary-card dd {
            margin: .4rem 0 0; font-size: 1.35rem; font-weight: 700;
            line-height: 1.2; font-variant-numeric: tabular-nums; overflow-wrap: anywhere;
        }
        .sales-summary-card-primary dd { font-size: clamp(1.5rem, 2.9vw, 2.25rem); color: #18543a; }
        .sales-summary-card dd small { font-size: .65em; font-weight: 600; }
        .sales-summary-card dd.sales-summary-note { margin-top: .6rem; font-size: .8rem; font-weight: 400; color: #3f6250; }
        .dark .sales-summary-card { background: #202722; border-color: #3c4940; color: #eef5ee; }
        .dark .sales-summary-card-primary { background: #213c2e; border-color: #40634e; }
        .dark .sales-summary-card-primary dd { color: #c2edcf; }
        .dark .sales-summary-card dd.sales-summary-note { color: #bed5c5; }
        @media (min-width: 640px) {
            .sales-summary-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); }
            .sales-summary-card { grid-column: span 2; }
            .sales-summary-card-primary { grid-column: span 3; }
            .sales-summary-card-secondary { grid-column: 1 / -1; }
        }
        .order-period {
            padding: clamp(.9rem, 2vw, 1.35rem); border: 1px solid #dce3de;
            border-radius: .875rem; background: #fff; color: #22332a;
        }
        .order-period-header { display: flex; flex-wrap: wrap; gap: .75rem 1.25rem; justify-content: space-between; align-items: center; }
        .order-period-header h2 { margin: 0; font-size: 1.125rem; font-weight: 700; }
        .order-period-header p { margin: .2rem 0 0; font-size: .875rem; color: #506459; }
        .order-period-header .order-period-range {
            display: inline-flex; gap: .4rem; align-items: center; border-radius: .55rem;
            background: #ecf6ef; padding: .4rem .6rem; color: #18543a;
            font-variant-numeric: tabular-nums; font-weight: 650; white-space: nowrap;
        }
        .order-period-controls { margin-top: 1rem; padding-top: .9rem; border-top: 1px solid #e1e8e2; display: grid; gap: .8rem; }
        .order-period-dates { display: grid; grid-template-columns: minmax(0, 1fr); gap: .65rem; }
        .order-period-field { display: grid; gap: .25rem; min-width: 0; font-size: .8125rem; font-weight: 600; }
        .order-period-field input { width: 100%; min-width: 0; font-variant-numeric: tabular-nums; }
        .order-period-presets { display: grid; align-content: start; gap: .45rem; }
        .order-period-presets-label { font-size: .8125rem; font-weight: 650; color: #506459; }
        .order-period-shortcuts { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 7.5rem), 1fr)); gap: .4rem; }
        .order-period-button {
            border: 1px solid #dce3de; border-radius: .55rem; background: transparent; padding: .4rem .5rem;
            min-height: 2.35rem; color: inherit; font-size: .78rem; font-weight: 600; line-height: 1.2; cursor: pointer;
        }
        .order-period-button:hover { background: #f0f5f1; }
        .order-period-button[aria-pressed="true"] { background: #ecf6ef; border-color: #a6cbb3; color: #18543a; }
        .order-period-button:focus-visible { outline: 2px solid #23754e; outline-offset: 2px; }
        .order-period-button:disabled { opacity: .6; cursor: wait; }
        .dark .order-period { background: #202722; border-color: #3c4940; color: #eef5ee; }
        .dark .order-period-header p, .dark .order-period-presets-label { color: #bed5c5; }
        .dark .order-period-controls, .dark .order-period-button { border-color: #495950; }
        .dark .order-period-button:hover { background: #2d3931; }
        .dark .order-period-header .order-period-range,
        .dark .order-period-button[aria-pressed="true"] { background: #294735; color: #d1f2db; }
        @media (min-width: 420px) {
            .order-period-dates { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1150px) {
            .order-period-controls { grid-template-columns: minmax(0, 26rem) minmax(0, 1fr); gap: 1rem; }
        }
        .variety-summary-table { width: 100%; border-collapse: collapse; color: inherit; }
        .variety-summary-table th, .variety-summary-table td { padding: .7rem .55rem; text-align: start; }
        .variety-summary-table thead th {
            font-size: .8125rem; font-weight: 650; color: #506459; background: #eff5f0;
        }
        .variety-summary-table thead th:first-child { border-radius: .5rem 0 0 .5rem; }
        .variety-summary-table thead th:last-child { border-radius: 0 .5rem .5rem 0; }
        .variety-summary-table tbody tr { border-bottom: 1px solid #e1e8e2; }
        .variety-summary-table tbody tr:last-child { border-bottom: 0; }
        .variety-summary-table tbody th { font-weight: 600; overflow-wrap: anywhere; }
        .variety-summary-table .variety-number {
            text-align: end; font-variant-numeric: tabular-nums; white-space: nowrap;
        }
        .variety-summary-table td.variety-number { font-size: 1rem; font-weight: 700; }
        .variety-summary-table td.variety-cases { color: #18543a; }
        .dark .variety-summary-table thead th { background: #28382e; color: #d1e3d6; }
        .dark .variety-summary-table tbody tr { border-color: #3c4940; }
        .dark .variety-summary-table td.variety-cases { color: #c2edcf; }
        .top-buyers-grid { display: grid; gap: .85rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 18rem), 1fr)); }
        .top-buyers-card { min-width: 0; padding: 1rem; border: 1px solid #dce3de; border-radius: .875rem; background: #fff; color: #22332a; }
        .top-buyers-card h3 { margin: 0 0 .75rem; font-size: 1rem; font-weight: 700; }
        .top-buyers-list { display: grid; gap: .5rem; margin: 0; padding: 0; list-style: none; }
        .top-buyers-item { display: grid; grid-template-columns: 1.75rem minmax(0, 1fr) auto; align-items: center; gap: .6rem; padding: .65rem; border-radius: .65rem; background: #f4f7f4; }
        .top-buyers-rank { display: grid; width: 1.6rem; height: 1.6rem; place-items: center; border-radius: 999px; background: #e2f0e6; color: #18543a; font-size: .8rem; font-weight: 700; }
        .top-buyers-name { min-width: 0; overflow-wrap: anywhere; font-weight: 650; }
        .top-buyers-meta { display: block; margin-top: .15rem; color: #506459; font-size: .75rem; }
        .top-buyers-quantity { color: #18543a; font-size: .9rem; font-weight: 700; white-space: nowrap; }
        .dark .top-buyers-card { border-color: #3c4940; background: #202722; color: #eef5ee; }
        .dark .top-buyers-item { background: #28382e; }
        .dark .top-buyers-rank { background: #294735; color: #d1f2db; }
        .dark .top-buyers-meta { color: #bed5c5; }
        .dark .top-buyers-quantity { color: #c2edcf; }
        .order-chart-grid {
            display: grid; gap: 1rem;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 19rem), 1fr));
        }
        .order-chart-grid > div { min-width: 0; }
    </style>
    <section class="order-period" aria-labelledby="order-period-title" wire:loading.attr="aria-busy"
        wire:target="applyPeriod,selectPeriod">
        <header class="order-period-header">
            <div>
                <h2 id="order-period-title">Kỳ báo cáo</h2>
                <p>Lọc các đơn đã giao thành công theo ngày giao.</p>
            </div>
            @unless ($invalidPeriod)
                <p class="order-period-range" aria-live="polite">
                    <time datetime="{{ $this->from }}">{{ \Illuminate\Support\Carbon::parse($this->from)->format('d/m/Y') }}</time>
                    <span aria-hidden="true">–</span><span class="sr-only">đến</span>
                    <time datetime="{{ $this->until }}">{{ \Illuminate\Support\Carbon::parse($this->until)->format('d/m/Y') }}</time>
                </p>
            @endunless
        </header>

        <div class="order-period-controls">
            <form class="order-period-dates" wire:submit="applyPeriod">
                <label class="order-period-field">
                    <span>Từ ngày</span>
                    <x-filament::input.wrapper>
                        <x-filament::input type="date" wire:model="filterFrom" />
                    </x-filament::input.wrapper>
                </label>
                <label class="order-period-field">
                    <span>Đến ngày</span>
                    <x-filament::input.wrapper>
                        <x-filament::input type="date" wire:model="filterUntil" />
                    </x-filament::input.wrapper>
                </label>
                <div class="col-span-full">
                    @error('filterFrom') <p role="alert">{{ $message }}</p> @enderror
                    @error('filterUntil') <p role="alert">{{ $message }}</p> @enderror
                    <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="applyPeriod,selectPeriod">
                        Xem thống kê
                    </x-filament::button>
                </div>
            </form>

            <div class="order-period-presets">
                <span class="order-period-presets-label">Chọn nhanh khoảng thời gian</span>
                <div class="order-period-shortcuts" role="group" aria-label="Chọn nhanh kỳ báo cáo">
                    @foreach ($presets as $key => $preset)
                        <button type="button" class="order-period-button"
                            wire:click="selectPeriod('{{ $key }}')" wire:loading.attr="disabled" wire:target="selectPeriod"
                            aria-pressed="{{ [$this->from, $this->until] === $preset['range'] ? 'true' : 'false' }}">
                            {{ $preset['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    @if ($invalidPeriod)
        <p role="alert">Chọn khoảng thời gian hợp lệ, tối đa 10 năm.</p>
    @else
        <section class="sales-summary" aria-labelledby="sales-summary-heading">
            <h2 id="sales-summary-heading" class="sales-summary-heading">Kết quả bán hàng</h2>
            <p class="sales-summary-scope">Chỉ tính các đơn đã giao thành công.</p>
            @php
                $primary = [
                    'Tổng thành tiền đã giao' => ['₫', 'Cộng thành tiền của các đơn đã giao.'],
                    'Số đơn đã giao' => ['đơn', 'Giao thành công trong kỳ báo cáo.'],
                ];
                $secondary = [
                    'Tiền cọc ghi nhận' => '₫',
                ];
            @endphp
            <dl class="sales-summary-grid">
                @foreach ($primary as $label => [$unit, $note])
                    <div class="sales-summary-card sales-summary-card-primary">
                        <dt>{{ $label }}</dt>
                        <dd>{{ number_format($metrics[$label], 0, ',', '.') }} <small>{{ $unit }}</small></dd>
                        <dd class="sales-summary-note">{{ $note }}</dd>
                    </div>
                @endforeach
                @foreach ($secondary as $label => $unit)
                    <div class="sales-summary-card sales-summary-card-secondary">
                        <dt>{{ $label }}</dt>
                        <dd>{{ number_format($metrics[$label], 0, ',', '.') }} <small>{{ $unit }}</small></dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section aria-labelledby="top-buyers-heading">
            <h2 id="top-buyers-heading" class="sales-summary-heading">Top 3 khách mua nhiều nhất theo tỉnh</h2>
            <p class="sales-summary-scope">Xếp theo tổng số thùng trong các đơn đã giao của kỳ báo cáo. Bỏ qua đơn thiếu tỉnh hoặc số điện thoại.</p>
            @if ($topBuyersByProvince)
                <div class="top-buyers-grid">
                    @foreach ($topBuyersByProvince as $province)
                        <section class="top-buyers-card" aria-label="Top khách hàng tại {{ $province['province'] }}">
                            <h3>{{ $province['province'] }}</h3>
                            <ol class="top-buyers-list">
                                @foreach ($province['buyers'] as $buyer)
                                    @php
                                        $quantity = rtrim(rtrim(number_format($buyer['quantity'], 2, ',', '.'), '0'), ',');
                                    @endphp
                                    <li class="top-buyers-item">
                                        <span class="top-buyers-rank" aria-label="Hạng {{ $buyer['rank'] }}">{{ $buyer['rank'] }}</span>
                                        <span class="top-buyers-name">
                                            {{ $buyer['name'] }}
                                            <small class="top-buyers-meta">{{ $buyer['phone'] }} · {{ number_format($buyer['order_count'], 0, ',', '.') }} đơn</small>
                                        </span>
                                        <span class="top-buyers-quantity">{{ $quantity }} thùng</span>
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    @endforeach
                </div>
            @else
                <x-filament::section>
                    <p>Chưa có khách hàng đủ thông tin trong kỳ báo cáo này.</p>
                </x-filament::section>
            @endif
        </section>

        @livewire(\App\Filament\ReportWidgets\OrderSeriesChart::class, [
            'kind' => 'line',
            'title' => $monthly ? 'Thành tiền đã giao theo tháng' : 'Thành tiền đã giao theo ngày',
            'unit' => 'Đồng',
            'series' => $line,
        ], key('order-revenue-'.md5(json_encode([$monthly, $line]))))

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div class="min-w-0">
                @livewire(\App\Filament\ReportWidgets\OrderSeriesChart::class, [
                    'kind' => 'bar',
                    'title' => 'Số thùng đã giao theo giống',
                    'unit' => 'Thùng',
                    'series' => $varieties,
                ], key('order-varieties-'.md5(json_encode($varieties))))
            </div>

            <x-filament::section heading="Số lượng đã giao theo giống">
                @if ($varieties)
                    <table class="variety-summary-table" aria-label="Số thùng và số cây đã giao theo giống">
                        <thead>
                            <tr>
                                <th scope="col">Giống chanh dây</th>
                                <th scope="col" class="variety-number">Thùng</th>
                                <th scope="col" class="variety-number">Cây</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($varieties as $row)
                                @php
                                    $quantity = (int) round($row['amount'] * 100);
                                @endphp
                                <tr>
                                    <th scope="row">{{ $row['label'] }}</th>
                                    <td class="variety-number variety-cases">{{ number_format(intdiv($quantity, 100), 0, ',', '.') }}</td>
                                    <td class="variety-number">{{ $quantity % 100 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p>Chưa có giống nào được giao trong kỳ này.</p>
                @endif
            </x-filament::section>
        </div>

        @php
            $pieTitles = ['Đơn đã giao theo nhóm khách', 'Đơn đã giao theo tỉnh'];
            $chartGroups = [
                'pie' => array_intersect_key($charts, array_flip($pieTitles)),
                'bar' => array_diff_key($charts, array_flip($pieTitles)),
            ];
        @endphp
        @foreach ($chartGroups as $kind => $group)
            <div class="order-chart-grid">
                @foreach ($group as $title => [$rows, $unit])
                    <div>
                        @livewire(\App\Filament\ReportWidgets\OrderSeriesChart::class, [
                            'kind' => $kind, 'title' => $title, 'unit' => $unit, 'series' => $rows,
                        ], key('order-breakdown-'.md5(json_encode([$kind, $title, $rows]))))
                    </div>
                @endforeach
            </div>
        @endforeach
    @endif
</x-filament-panels::page>
