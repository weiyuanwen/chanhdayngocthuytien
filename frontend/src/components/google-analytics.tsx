import Script from "next/script";

export function GoogleAnalytics() {
  const id = process.env.NEXT_PUBLIC_GA4_ID;
  if (process.env.NODE_ENV !== "production" || process.env.VERCEL_ENV === "preview") return null;

  if (!id || !/^G-[A-Z0-9]+$/.test(id)) {
    return <Script id="ga4-gateway-config" strategy="afterInteractive">{`
      if (location.hostname === 'chanhdayngocthuytien.vn' || location.hostname === 'www.chanhdayngocthuytien.vn') {
        window.dataLayer = window.dataLayer || [];
        window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', 'G-283T9XPDB7', { send_page_view: false });
        const loader = document.createElement('script');
        loader.async = true;
        loader.src = 'https://www.googletagmanager.com/gtag/js?id=G-283T9XPDB7';
        document.head.appendChild(loader);
      }
    `}</Script>;
  }

  return <>
    <Script id="ga4-init" strategy="afterInteractive">{`
      window.dataLayer = window.dataLayer || [];
      window.gtag = function () { window.dataLayer.push(arguments); };
      window.gtag('js', new Date());
      window.gtag('config', ${JSON.stringify(id)});
    `}</Script>
    <Script src={`https://www.googletagmanager.com/gtag/js?id=${id}`} strategy="afterInteractive" />
  </>;
}
