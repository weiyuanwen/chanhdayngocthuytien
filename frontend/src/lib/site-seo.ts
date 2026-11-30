export const siteOrigin = new URL(process.env.NEXT_PUBLIC_SITE_URL ?? "https://chanhdayngocthuytien.com").origin;

export function siteUrl(path: string) {
  return new URL(path, siteOrigin).href;
}

export const organizationId = siteUrl("/#nha-vuon");
