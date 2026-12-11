@php
    $record = $getRecord();
    $path = \Illuminate\Support\Facades\Route::has('api.anh-bai-viet')
        ? route('api.anh-bai-viet', ['path' => $record->path])
        : asset(ltrim($record->public_url, '/'));
@endphp

<div class="space-y-1" style="width: 14rem; max-width: 100%" data-copy-url-wrapper>
    <x-filament::input.wrapper>
        <x-filament::input
            type="text"
            readonly
            value="{{ $path }}"
            title="Bấm để sao chép: {{ $path }}"
            style="cursor: copy"
            aria-label="Đường dẫn ảnh"
            data-copy-url
        />
    </x-filament::input.wrapper>

    <p class="text-sm" role="status" aria-live="polite" data-copy-feedback>Bấm vào đường dẫn để sao chép.</p>
</div>
