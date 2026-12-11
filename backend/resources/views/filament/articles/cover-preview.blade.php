<div class="space-y-2" data-article-cover-preview>
    @if ($path !== '')
        @php
            $isEditorialPath = preg_match('~^/storage/'.\App\Support\MediaLibrary::EDITORIAL_PATH.'$~D', $path);
            $isMigratedImagePath = str_starts_with($path, '/images/migrated/');
            $isPublicImageUrl = filter_var($path, FILTER_VALIDATE_URL)
                && parse_url($path, PHP_URL_SCHEME) === 'https';
            $coverUrl = $isMigratedImagePath ? 'https://chanhdayngocthuytien.vn'.$path : $path;
        @endphp
        @if ($isEditorialPath || $isMigratedImagePath || $isPublicImageUrl)
            <img
                src="{{ $coverUrl }}"
                alt="Xem trước ảnh bìa"
                class="rounded-lg bg-gray-50 object-contain ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-700"
                style="display: block; width: min(100%, 260px); max-height: 145px;"
            >
        @endif
        <div class="space-y-1 text-sm">
            <span class="font-medium">Đường dẫn ảnh bìa</span>
            <a href="{{ $coverUrl }}" target="_blank" rel="noopener noreferrer" class="block break-all text-primary-600 underline dark:text-primary-400">
                {{ $coverUrl }}
            </a>
        </div>
    @endif
</div>
