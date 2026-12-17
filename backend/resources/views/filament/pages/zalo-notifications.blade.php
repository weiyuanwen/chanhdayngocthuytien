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
</x-filament-panels::page>
