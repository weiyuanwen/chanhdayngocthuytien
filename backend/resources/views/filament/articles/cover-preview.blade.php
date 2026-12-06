<div class="space-y-2" data-article-cover-preview>
    @if ($path !== '')
        @php
            $isEditorialPath = preg_match('~^/storage/'.\App\Support\MediaLibrary::EDITORIAL_PATH.'$~D', $path);
            $isPublicImageUrl = filter_var($path, FILTER_VALIDATE_URL)
                && parse_url($path, PHP_URL_SCHEME) === 'https';
        @endphp
        @if ($isEditorialPath || $isPublicImageUrl)
            <img
                src="{{ $path }}"
                alt="Xem trước ảnh bìa"
                class="h-48 w-full rounded-lg bg-gray-50 object-contain ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-700"
            >
        @endif
        <p class="break-all text-sm"><span class="font-medium">Đường dẫn ảnh bìa</span><br>{{ $path }}</p>
    @endif
</div>
