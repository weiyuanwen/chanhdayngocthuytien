<div style="display:grid;gap:1rem">
    <section style="border:1px solid #c7d9cb;border-radius:12px;padding:1.25rem">
        <h2 style="font-size:1.5rem;font-weight:700;line-height:1.2">{{ $preview['hero_title'] ?? '' }}<br>{{ $preview['hero_subtitle'] ?? '' }}</h2>
        <p style="margin-top:.65rem">{{ $preview['hero_description'] ?? '' }}</p>
        <p style="margin-top:.65rem;font-weight:600">{{ $preview['hero_button'] ?? '' }}</p>
    </section>
    <section>
        <h3 style="font-weight:700">{{ $preview['journey_title'] ?? '' }}</h3>
        <p>{{ $preview['journey_description'] ?? '' }}</p>
    </section>
    <section>
        <h3 style="font-weight:700">Video được hiển thị</h3>
        @foreach (($preview['video_groups'] ?? []) as $group)
            @if ($group['visible'] ?? false)
                <p style="font-weight:600">{{ $group['title'] ?? '' }}</p>
                <ul style="list-style:disc;padding-inline-start:1.25rem">
                    @foreach (($group['videos'] ?? []) as $video)
                        @if ($video['visible'] ?? false)
                            <li>{{ $video['title'] ?? '' }}</li>
                        @endif
                    @endforeach
                </ul>
            @endif
        @endforeach
    </section>
    <section>
        <h3 style="font-weight:700">{{ $preview['contact_title'] ?? '' }} {{ $preview['contact_subtitle'] ?? '' }}</h3>
        <p>{{ $preview['contact_phone'] ?? '' }}</p>
    </section>
</div>
