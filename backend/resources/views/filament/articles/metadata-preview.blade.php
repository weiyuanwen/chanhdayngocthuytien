<div class="space-y-1 break-words">
    <h3 class="font-semibold">{{ $heading }}</h3>
    <p>{{ $title ?: 'Tiêu đề bài viết' }}</p>
    @if (filled($description))
        <p>{{ $description }}</p>
    @endif
</div>
