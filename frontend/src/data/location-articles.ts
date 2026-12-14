/**
 * GSC showed near-identical location articles. Keep the four URLs with clicks
 * and consolidate the rest into the location hub until there is verified,
 * genuinely distinct local information to publish.
 */
export const retainedLocationArticleSlugs = [
  "ban-giong-chanh-day-tai-pleiku-2",
  "ban-giong-chanh-day-tai-thanh-pho-kon-tum",
  "ban-giong-chanh-day-tai-gia-nghia",
  "ban-giong-chanh-day-tai-an-khe",
] as const;

export const consolidatedLocationArticleSlugs = [
  "ban-giong-chanh-day-tai-ea-sup",
  "ban-giong-chanh-day-tai-krong-bong",
  "ban-giong-chanh-day-tai-krong-nang",
  "ban-giong-chanh-day-tai-cu-kuin",
  "ban-giong-chanh-day-tai-ayun-pa",
  "ban-giong-chanh-day-tai-krong-pa",
  "ban-giong-chanh-day-tai-kong-chro",
  "ban-giong-chanh-day-tai-kbang",
  "ban-giong-chanh-day-tai-dak-po",
  "ban-giong-chanh-day-tai-mang-yang",
  "ban-giong-chanh-day-tai-dak-doa",
  "ban-giong-chanh-day-tai-phu-thien",
  "ban-giong-chanh-day-tai-ia-pa",
  "ban-giong-chanh-day-tai-lak",
  "ban-giong-chanh-day-tai-buon-don",
  "ban-giong-chanh-day-tai-ea-kar",
  "ban-giong-chanh-day-tai-krong-ana",
  "dia-chi-ban-giong-chanh-day-tai-chu-pah",
  "ban-giong-chanh-day-tai-ia-grai",
  "ban-giong-chanh-day-tai-duc-co",
  "ban-giong-chanh-day-tai-chu-prong",
  "ban-giong-chanh-day-tai-krong-pak",
  "ban-giong-chanh-day-tai-da-lat",
  "ban-giong-chanh-day-tai-buon-ma-thuot",
  "ban-giong-chanh-day-tai-chu-puh",
  "ban-giong-chanh-day-tai-pleiku",
  "ban-giong-chanh-day-tai-chu-se",
] as const;

export const consolidatedLocationArticleSet = new Set<string>(consolidatedLocationArticleSlugs);

export const consolidatedLocationArticleRedirects = consolidatedLocationArticleSlugs.flatMap(slug => [
  { source: `/bai-viet/${slug}`, destination: "/khu-vuc", permanent: true as const },
  { source: `/${slug}`, destination: "/khu-vuc", permanent: true as const },
  { source: `/${slug}/feed`, destination: "/khu-vuc", permanent: true as const },
  { source: `/bai-viet/${slug}/feed`, destination: "/khu-vuc", permanent: true as const },
]);

export const retainedLocationArticleRedirects = retainedLocationArticleSlugs.flatMap(slug => [
  { source: `/${slug}`, destination: `/bai-viet/${slug}`, permanent: true as const },
  { source: `/${slug}/feed`, destination: `/bai-viet/${slug}`, permanent: true as const },
  { source: `/bai-viet/${slug}/feed`, destination: `/bai-viet/${slug}`, permanent: true as const },
]);

// The old Cư M'gar landing page is no longer published. Keep its legacy URL
// useful by sending visitors to the live Đắk Lắk page, which covers Cư M'gar.
export const legacyLocationRedirects = [
  { source: "/ban-giong-chanh-day-tai-cu-mgar", destination: "/giong-chanh-day-dak-lak", permanent: true as const },
  { source: "/ban-giong-chanh-day-tai-cu-mgar/feed", destination: "/giong-chanh-day-dak-lak", permanent: true as const },
];
