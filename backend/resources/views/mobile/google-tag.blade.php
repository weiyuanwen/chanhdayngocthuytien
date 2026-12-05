@if ($gtmId || $googleTagId)
    <script>
        window.dataLayer = window.dataLayer || [];
        @if ($gtmId)
            window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
        @else
            window.gtag = function () { window.dataLayer.push(arguments); };
            window.gtag('js', new Date());
            window.gtag('config', @js($googleTagId));
        @endif

        (() => {
            const listeners = new AbortController();
            let started = false;
            const loadTracking = () => {
                if (started) return;
                started = true;
                listeners.abort();
                const script = document.createElement('script');
                script.async = true;
                script.src = @js($gtmId
                    ? 'https://www.googletagmanager.com/gtm.js?id='.$gtmId
                    : 'https://www.googletagmanager.com/gtag/js?id='.$googleTagId);
                document.head.append(script);
            };
            window.addEventListener('pointerdown', loadTracking, { signal: listeners.signal, passive: true });
            window.addEventListener('keydown', loadTracking, { signal: listeners.signal });
            window.addEventListener('load', () => setTimeout(loadTracking, 1200), { once: true });
        })();
    </script>
@endif
