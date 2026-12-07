export async function dismissNewsletter(page) {
  if (new URL(page.url()).pathname !== "/") return;
  if (await page.evaluate(() => localStorage.getItem("ntt-newsletter-dismissed-v1") === "1")) return;
  const dialog = page.locator(".newsletter-dialog");
  await dialog.waitFor({ state: "attached", timeout: 5000 }).catch(() => {});
  if (await dialog.count() === 0) return;

  await dialog.waitFor({ state: "visible", timeout: 3000 }).catch(() => {});
  if (!(await dialog.evaluate(element => element.open))) return;

  await page.getByRole("button", { name: "Đóng thông báo nhận tin" }).click();
  await dialog.waitFor({ state: "hidden" });
}
