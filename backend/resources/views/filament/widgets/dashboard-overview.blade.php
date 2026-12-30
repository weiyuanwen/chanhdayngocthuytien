<x-filament-widgets::widget>
    <style>
        .ntt-overview { display: grid; gap: 1rem; }
        .ntt-overview-search { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .65rem; }
        .ntt-overview-search label { display: grid; gap: .35rem; flex: 1 1 15rem; max-width: 27rem; }
        .ntt-overview-search .fi-input-wrp, .ntt-overview-search .fi-btn { min-height: 2.75rem; }
        @media (max-width: 767px) {
            .ntt-overview-search { flex-wrap: nowrap; gap: .5rem; }
            .ntt-overview-search label { flex: 0 1 13rem; min-width: 0; }
            .ntt-overview-search .fi-btn { flex: none; }
            .ntt-overview-search .fi-input-wrp, .ntt-overview-search .fi-btn { min-height: 0; }
        }
        .ntt-overview-list { list-style: none; padding: 0; margin: .75rem 0; }
        .ntt-overview-list li { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .65rem; border-bottom: 1px solid color-mix(in srgb, currentColor 15%, transparent); padding: .75rem 0; }
        .ntt-overview-list small { display: block; margin-top: .2rem; }
        .ntt-overview-metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 11rem), 1fr)); gap: .75rem; }
        .ntt-overview-metrics > div { border-radius: .75rem; padding: .9rem; background: color-mix(in srgb, #28836b 10%, transparent); }
        .ntt-overview-metrics dd { font-size: 1.35rem; font-weight: 700; margin-top: .2rem; font-variant-numeric: tabular-nums; }
        .ntt-overview-detail { margin-top: .8rem; }
    </style>

    <div class="ntt-overview">
        @if ($canSeeOrders)
            <x-filament::section heading="Tra cứu khách và đơn hàng">
                <form wire:submit="searchPhone" class="ntt-overview-search">
                    <label>
                        Số điện thoại
                        <x-filament::input.wrapper>
                            <x-filament::input type="tel" wire:model="phone" maxlength="40" placeholder="Ví dụ 0987 358 181" x-data x-bind:placeholder="matchMedia('(max-width: 767px)').matches ? '0987 358 181' : 'Ví dụ 0987 358 181'" />
                        </x-filament::input.wrapper>
                    </label>
                    <x-filament::button type="submit" icon="heroicon-o-magnifying-glass" wire:loading.attr="disabled" wire:target="searchPhone"><span class="ntt-hide-on-mobile">Tìm khách và đơn</span><span class="ntt-only-mobile">Tìm kiếm</span></x-filament::button>
                </form>
                @error('phone') <p class="ntt-overview-detail" role="alert">{{ $message }}</p> @enderror

                @if ($orders)
                    <div class="ntt-overview-detail" aria-live="polite">
                        @if ($customer || $orders->total())
                            <strong>{{ $customer?->name ?? $orders->first()?->customer_name ?? $searchedPhone }}</strong>
                            <p>{{ $searchedPhone }} · {{ $orders->total() }} đơn hàng</p>
                            @if ($customerUrl)
                                <x-filament::link :href="$customerUrl">Mở hồ sơ khách hàng</x-filament::link>
                            @endif
                            <ul class="ntt-overview-list">
                                @foreach ($orders as $order)
                                    <li wire:key="dashboard-order-{{ $order->id }}">
                                        <div>
                                            <strong>Đơn #{{ $order->id }}</strong>
                                            @if ($orders->onFirstPage() && $loop->first)
                                                <x-filament::badge color="info">Mới nhất</x-filament::badge>
                                            @endif
                                            <small>{{ $order->created_at?->format('d/m/Y H:i') }} · {{ number_format($order->subtotal, 0, ',', '.') }} ₫</small>
                                        </div>
                                        <x-filament::badge>{{ \App\Support\OrderStatuses::label($order->status) }}</x-filament::badge>
                                        @if (\App\Filament\Resources\Orders\OrderResource::canEdit($order))
                                            <x-filament::link :href="\App\Filament\Resources\Orders\OrderResource::getUrl('edit', ['record' => $order])">Xem đơn</x-filament::link>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            {{ $orders->links() }}
                        @else
                            <p>Chưa tìm thấy khách hoặc đơn hàng cho số {{ $searchedPhone }}.</p>
                        @endif
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section :heading="'Đơn đã giao tháng ' . $month">
                <dl class="ntt-overview-metrics">
                    <div><dt>Số đơn đã giao</dt><dd>{{ number_format($summary->delivered_count, 0, ',', '.') }}</dd></div>
                    <div><dt>Thành tiền đã giao</dt><dd>{{ number_format($summary->delivered_total, 0, ',', '.') }} ₫</dd></div>
                    <div><dt>Tiền cọc ghi nhận</dt><dd>{{ number_format($summary->deposits, 0, ',', '.') }} ₫</dd></div>
                </dl>
                @if (\App\Filament\Pages\OrderReports::canAccess())
                    <div class="ntt-overview-detail"><x-filament::link :href="\App\Filament\Pages\OrderReports::getUrl()">Xem thống kê đơn hàng</x-filament::link></div>
                @endif
            </x-filament::section>

            <x-filament::section heading="Đơn hàng mới từ website">
                <ul class="ntt-overview-list">
                    @forelse ($websiteOrders as $order)
                        <li wire:key="dashboard-website-order-{{ $order->id }}">
                            <div>
                                <strong>Đơn #{{ $order->id }} · {{ $order->customer_name }}</strong>
                                <small>{{ $order->phone }} · {{ $order->created_at?->format('d/m/Y H:i') }}</small>
                                <small>{{ $order->items->map(fn ($item) => $item->product_name . ' × ' . rtrim(rtrim(number_format((float) $item->quantity, 2, ',', ''), '0'), ','))->implode(' · ') }}</small>
                            </div>
                            <div>
                                <x-filament::badge>{{ \App\Support\OrderStatuses::label($order->status) }}</x-filament::badge>
                                <strong>{{ number_format($order->subtotal, 0, ',', '.') }} ₫</strong>
                            </div>
                            @if (\App\Filament\Resources\Orders\OrderResource::canEdit($order))
                                <x-filament::link :href="\App\Filament\Resources\Orders\OrderResource::getUrl('edit', ['record' => $order])">Mở đơn</x-filament::link>
                            @endif
                        </li>
                    @empty
                        <li>Chưa có đơn hàng nào được gửi từ website.</li>
                    @endforelse
                </ul>
                <x-filament::link :href="\App\Filament\Resources\Orders\OrderResource::getUrl()">Xem tất cả đơn hàng</x-filament::link>
            </x-filament::section>
        @endif

        @if ($canSeeConsultations)
            <x-filament::section heading="Yêu cầu tư vấn mới nhất">
                <ul class="ntt-overview-list">
                    @forelse ($consultations as $request)
                        <li wire:key="dashboard-consultation-{{ $request->id }}">
                            <div>
                                <strong>{{ $request->customer_name }}</strong>
                                <small>{{ $request->phone }} · {{ $request->created_at?->format('d/m/Y H:i') }}</small>
                            </div>
                            <x-filament::badge :color="$request->status === 'new' ? 'warning' : 'gray'">{{ \App\Filament\Resources\Consultations\ConsultationResource::STATUSES[$request->status] ?? $request->status }}</x-filament::badge>
                            @if (\App\Filament\Resources\Consultations\ConsultationResource::canEdit($request))
                                <x-filament::link :href="\App\Filament\Resources\Consultations\ConsultationResource::getUrl('edit', ['record' => $request])">Xem yêu cầu</x-filament::link>
                            @endif
                        </li>
                    @empty
                        <li>Chưa có yêu cầu tư vấn.</li>
                    @endforelse
                </ul>
                <x-filament::link :href="\App\Filament\Resources\Consultations\ConsultationResource::getUrl()">Xem tất cả yêu cầu</x-filament::link>
            </x-filament::section>
        @endif
    </div>
</x-filament-widgets::widget>
