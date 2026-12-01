@if ($url)
    <img src="{{ $url }}" alt="{{ $alt }}" style="display: block; width: 100%; max-height: 65vh; object-fit: contain;">
@else
    <p>Bài viết chưa có ảnh để xem trước.</p>
@endif
