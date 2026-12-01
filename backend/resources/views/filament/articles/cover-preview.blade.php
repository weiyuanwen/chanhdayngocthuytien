<div class="space-y-2" data-article-cover-preview>
    @if ($path !== '')
        @if (preg_match('~^/storage/'.\App\Support\MediaLibrary::EDITORIAL_PATH.'$~D', $path))
            <img
                src="{{ $path }}"
                alt="Xem trước ảnh bìa"
                class="w-full rounded-lg object-contain"
                style="max-height: 12rem"
            >
        @endif
        <p class="break-all text-sm"><span class="font-medium">Đường dẫn ảnh bìa</span><br>{{ $path }}</p>
    @endif
</div>
