@if ($url)
    <div class="space-y-2">
        <span class="text-sm font-medium text-gray-950 dark:text-white">Xem trước ảnh chia sẻ</span>
        <img
            src="{{ $url }}"
            alt="{{ $alt ?: 'Ảnh xem trước khi chia sẻ bài viết' }}"
            class="block h-auto max-h-64 w-full max-w-xl rounded-lg object-contain object-left ring-1 ring-gray-950/10 dark:ring-white/10"
            loading="eager"
        >
    </div>
@endif
