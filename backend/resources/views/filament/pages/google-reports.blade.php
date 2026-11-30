<x-filament-panels::page>
    <x-filament::section heading="Google Analytics 4 · 28 ngày gần nhất">
        <x-filament::button wire:click="loadAnalytics" wire:loading.attr="disabled">
            Tải thống kê
        </x-filament::button>
        <dl>
            @foreach ($analytics as $label => $value)
                <dt>{{ $label }}</dt>
                <dd>{{ number_format($value, 0, ',', '.') }}</dd>
            @endforeach
        </dl>
    </x-filament::section>

    <x-filament::section heading="PageSpeed Insights">
        <x-filament::button wire:click="measure('mobile')" wire:loading.attr="disabled">Đo trên điện thoại</x-filament::button>
        <x-filament::button wire:click="measure('desktop')" wire:loading.attr="disabled">Đo trên máy tính</x-filament::button>
        <span wire:loading wire:target="measure">Đang đo hiệu năng…</span>
        @if ($measurements->isEmpty())
            <p>Chưa có kết quả đo.</p>
        @else
            <div style="overflow-x: auto; margin-top: 1rem">
                <table style="width: 100%; text-align: start">
                    <thead>
                        <tr><th scope="col">Thời gian</th><th scope="col">Địa chỉ trang</th><th scope="col">Thiết bị</th><th scope="col">Điểm</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($measurements as $measurement)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($measurement->measured_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                                <td>{{ $measurement->url }}</td>
                                <td>{{ $measurement->device === 'mobile' ? 'Điện thoại' : 'Máy tính' }}</td>
                                <td>{{ $measurement->score }}/100</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
