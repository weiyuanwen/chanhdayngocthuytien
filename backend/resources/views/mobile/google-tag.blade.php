@if ($gtmId)
    <script>
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
    </script>
    <script async src="https://www.googletagmanager.com/gtm.js?id={{ $gtmId }}"></script>
@elseif ($googleTagId)
    <script>
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', @js($googleTagId));
    </script>
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $googleTagId }}"></script>
@endif
