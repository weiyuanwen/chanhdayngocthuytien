<article class="static-page-preview mx-auto max-w-3xl space-y-6 rounded-xl bg-white p-6 text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-100 dark:ring-white/10 sm:p-8">
    <header class="space-y-3 border-b border-gray-200 pb-5 dark:border-white/10">
        <p class="text-sm text-gray-500 dark:text-gray-400">/{{ $page['slug'] ?? '' }}</p>
        <h1 class="text-3xl font-bold tracking-tight">{{ $page['title'] ?? 'Trang tĩnh' }}</h1>

        @if (filled($page['summary'] ?? null))
            <p class="text-lg text-gray-600 dark:text-gray-300">{{ $page['summary'] }}</p>
        @endif
    </header>

    <div class="static-page-preview__body space-y-4 leading-7">
        {!! $page['body'] ?? '' !!}
    </div>
</article>

<style>
    .static-page-preview__body img { height: auto; max-width: 100%; border-radius: .75rem; }
    .static-page-preview__body table { display: block; max-width: 100%; overflow-x: auto; }
    .static-page-preview__body h2 { margin-top: 1.75rem; font-size: 1.5rem; font-weight: 700; line-height: 1.3; }
    .static-page-preview__body h3 { margin-top: 1.5rem; font-size: 1.25rem; font-weight: 700; line-height: 1.4; }
    .static-page-preview__body ul { list-style: disc; padding-left: 1.5rem; }
    .static-page-preview__body ol { list-style: decimal; padding-left: 1.5rem; }
    .static-page-preview__body a { color: #b42318; text-decoration: underline; }
</style>
