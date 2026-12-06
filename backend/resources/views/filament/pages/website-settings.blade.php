<x-filament-panels::page>
    <form wire:submit="save" class="ntt-save-form">
        {{ $this->form }}
        <div>
            <x-filament::button type="submit">Lưu cài đặt</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
