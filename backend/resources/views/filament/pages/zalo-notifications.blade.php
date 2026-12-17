<x-filament-panels::page>
    <form wire:submit="save" class="ntt-save-form">
        {{ $this->form }}
        <div><x-filament::button type="submit">Lưu cấu hình</x-filament::button></div>
    </form>
    <x-filament::section>
        <x-slot name="heading">Trạng thái gửi</x-slot>
        <p>Thông báo chưa được máy Mac xác nhận gửi thành công: <strong>{{ $this->pendingCount }}</strong></p>
        <p class="text-sm text-gray-500">Lưu cấu hình trước khi gửi thử. Sự kiện thử chỉ kiểm tra kết nối backend tới Pusher.</p>
    </x-filament::section>
    <x-filament::section>
        <x-slot name="heading">Thông báo newsletter</x-slot>
        <p>Đã tạo: <strong>{{ $this->newsletterStatus['total'] }}</strong> · Chờ xác nhận: <strong>{{ $this->newsletterStatus['pending'] }}</strong></p>
        @if ($this->newsletterStatus['latest'])
            <p>Gần nhất #{{ $this->newsletterStatus['latest']['id'] }} · {{ $this->newsletterStatus['latest']['created_at'] }} · {{ $this->newsletterStatus['latest']['status'] }}</p>
        @else
            <p>Chưa có thông báo newsletter.</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
