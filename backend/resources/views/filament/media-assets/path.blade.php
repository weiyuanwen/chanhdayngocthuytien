@php
    $record = $getRecord();
    $path = \Illuminate\Support\Facades\Route::has('article-images.show')
        ? route('article-images.show', ['path' => $record->path])
        : asset(ltrim($record->public_url, '/'));
@endphp

<div
    class="space-y-1"
    style="width: 14rem; max-width: 100%"
    x-data="{
        feedback: '',
        async copyPath() {
            const input = this.$refs.path;
            const previousFocus = document.activeElement;

            try {
                if (!navigator.clipboard) throw new Error();
                await navigator.clipboard.writeText(input.value);
            } catch {
                input.focus();
                input.select();
                if (!document.execCommand('copy')) {
                    this.feedback = 'Hãy sao chép đường dẫn đã chọn.';
                    return;
                }
                previousFocus?.focus();
            }

            this.feedback = 'Đã sao chép đường dẫn.';
        }
    }"
>
    <x-filament::input.wrapper>
        <x-filament::input
            type="text"
            readonly
            value="{{ $path }}"
            title="Bấm để sao chép: {{ $path }}"
            style="cursor: copy"
            aria-label="Đường dẫn ảnh"
            x-ref="path"
            x-on:click.stop="copyPath()"
            x-on:keydown.enter.prevent.stop="copyPath()"
        />
    </x-filament::input.wrapper>

    <x-filament::button type="button" color="gray" size="sm" x-on:click.stop="copyPath()">
        Sao chép liên kết
    </x-filament::button>

    <p class="text-sm" role="status" x-text="feedback"></p>
</div>
