/**
 * These article groups cover overlapping ground (same disease/topic from
 * different angles) but are not duplicates, so unlike location-articles.ts
 * they are kept live and cross-linked instead of redirected.
 */
const clusters: string[][] = [
  [
    "benh-dom-nau-chanh-day",
    "benh-dom-nau-chanh-day-2",
    "benh-dom-nau-tren-chanh-day-nguyen-nhan-dau-hieu-va-cach-phong-tri-hieu-qua",
  ],
  [
    "cham-soc-chanh-day-sau-thu-hoach",
    "cham-soc-chanh-day-sau-thu-hoach-2",
  ],
];

export function topicSiblings(slug: string): string[] {
  return clusters.find(group => group.includes(slug))?.filter(s => s !== slug) ?? [];
}
