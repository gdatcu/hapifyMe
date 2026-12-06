import { expect, test } from '@playwright/test';

const DOCS_URL = '/api/v1/docs/';

test.describe('Layer 3 — Offline Service Worker Resilience', () => {
  test('activates Service Worker and remains functional offline across page reloads', async ({ page, context }) => {
    await page.goto(DOCS_URL);

    // 1. Wait until Service Worker is registered & active
    const swReady = await page.evaluate(async () => {
      if (!('serviceWorker' in navigator)) return false;
      const reg = await navigator.serviceWorker.ready;
      return Boolean(reg.active);
    });
    expect(swReady).toBe(true);

    // 2. Reload so the active Service Worker controls the page
    await page.reload({ waitUntil: 'networkidle' });
    const hasController = await page.evaluate(() => Boolean(navigator.serviceWorker.controller));
    expect(hasController).toBe(true);

    // 3. Switch context offline and reload again
    await context.setOffline(true);
    await page.reload({ waitUntil: 'domcontentloaded' });

    // 4. Assert core UI & cached OpenAPI documentation remain functional offline
    await expect(page.locator('.brand-title')).toContainText('hapifyMe API');
    await expect(page.locator('#docs-root')).toContainText('hapifyMe', { timeout: 10_000 });

    // Interactive theme toggle still works offline
    const before = await page.locator('html').getAttribute('data-theme');
    await page.locator('#theme-btn').click();
    const after = await page.locator('html').getAttribute('data-theme');
    expect(after).not.toBe(before);

    await context.setOffline(false);
  });
});
