<div class="space-y-4" data-article-seo>
    <div role="status" aria-atomic="true">
        <x-filament::badge :color="$analysis['score'] >= 80 ? 'success' : 'gray'" size="lg">
            Điểm kiểm tra bài viết {{ $analysis['score'] }}/100
        </x-filament::badge>
    </div>

    <ul class="space-y-2 text-sm" aria-label="Gợi ý cải thiện bài viết">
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
