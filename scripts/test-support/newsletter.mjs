export async function seedNewsletterDismissal(page) {
  await page.addInitScript(() => {
    if (location.protocol === "http:" || location.protocol === "https:") {
      localStorage.setItem("ntt-newsletter-dismissed-v1", "1");
    }
  });
}

export async function dismissNewsletter(page) {
  if (new URL(page.url()).pathname !== "/") return;
  if (await page.evaluate(() => localStorage.getItem("ntt-newsletter-dismissed-v1") === "1")) return;
  const dialog = page.locator(".newsletter-dialog");
  await page.locator(".newsletter-dialog[open]").waitFor({ state: "visible" });
  await page.getByRole("button", { name: "Đóng thông báo nhận tin" }).click();
  await dialog.waitFor({ state: "hidden" });
}
