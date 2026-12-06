<div class="space-y-4" data-article-seo>
    <div role="status" aria-atomic="true">
        <x-filament::badge :color="$analysis['score'] >= 80 ? 'success' : 'gray'" size="lg">
            Điểm SEO {{ $analysis['score'] }}/100
        </x-filament::badge>
    </div>

    <div class="space-y-1 break-words text-sm">
        <p class="font-semibold">Bản xem trước tìm kiếm</p>
        <p>{{ $analysis['path'] }}</p>
        <p class="font-medium">{{ $analysis['title'] ?: 'Tiêu đề bài viết' }}</p>
        @if ($analysis['description'] !== '')
            <p>{{ $analysis['description'] }}</p>
        @endif
    </div>

    <ul class="space-y-2 text-sm" aria-label="Gợi ý SEO">
        @foreach ($analysis['feedback'] as $check)
            <li class="flex items-start gap-2">
                @if ($check['passed'])
                    <span aria-label="Đạt">✓</span>
                @else
                    <span aria-hidden="true">•</span>
                @endif
                <span>{{ $check['message'] }}</span>
            </li>
        @endforeach
    </ul>
</div>
