<div class="space-y-4">
    @foreach (['before' => 'Trước khi thay đổi', 'after' => 'Sau khi thay đổi'] as $field => $label)
        <section>
            <h3 class="font-semibold">{{ $label }}</h3>
            @if ($entry->{$field})
                <pre style="margin-top: 8px; max-height: 16rem; overflow: auto; white-space: pre-wrap; overflow-wrap: anywhere;">{{ json_encode($entry->{$field}, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            @else
                <p>Không có dữ liệu.</p>
            @endif
        </section>
    @endforeach
</div>
