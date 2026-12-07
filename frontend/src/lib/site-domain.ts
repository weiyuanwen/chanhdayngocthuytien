export const canonicalSiteOrigin = "https://chanhdayngocthuytien.vn";

export function normalizeLegacySiteDomain(text: string): string {
  return text.replace(
    /(?<![\w.@-])(?:https?:\/\/)?(?:www\.)?chanhdayngocthuytien\.com(?![\w-]|\.[\w-])/gi,
    match => match.includes("://") ? canonicalSiteOrigin : "chanhdayngocthuytien.vn",
  );
}

export function normalizeSiteUrl(url: URL): URL {
  if (/^(?:www\.)?chanhdayngocthuytien\.com$/i.test(url.hostname)) {
    url.protocol = "https:";
    url.hostname = "chanhdayngocthuytien.vn";
    url.port = "";
  }
  return url;
}
