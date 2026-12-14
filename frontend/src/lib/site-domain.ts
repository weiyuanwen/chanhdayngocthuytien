export const canonicalSiteOrigin = "https://chanhdayngocthuytien.vn";

export function normalizeLegacySiteDomain(text: string): string {
  return text
    .replace(
      /https?:\/\/staging\.chanhdayngocthuytien\.vn\/wp-content\/uploads\/2026\/06\/giong-chanh-day-ntt-one-1-1-1024x1024\.jpg(?:\?[^"'\s<>]*)?/gi,
      `${canonicalSiteOrigin}/images/nursery/ntt-one.jpg`,
    )
    .replace(
    /(?<![\w.@-])(?:https?:\/\/)?(?:(?:www\.)?chanhdayngocthuytien\.com|staging\.chanhdayngocthuytien\.vn)(?![\w-]|\.[\w-])/gi,
    match => match.includes("://") ? canonicalSiteOrigin : "chanhdayngocthuytien.vn",
    );
}

export function normalizeSiteUrl(url: URL): URL {
  if (/^(?:(?:www\.)?chanhdayngocthuytien\.com|staging\.chanhdayngocthuytien\.vn)$/i.test(url.hostname)) {
    url.protocol = "https:";
    url.hostname = "chanhdayngocthuytien.vn";
    url.port = "";
  }
  return url;
}
