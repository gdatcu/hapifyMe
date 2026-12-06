import { expect, test } from '@playwright/test';

const DOCS_URL = '/api/v1/docs/';

const ALLOWED_HOSTS = new Set([
  '127.0.0.1',
  'localhost',
  'apps.qualiadept.eu',
  'fonts.googleapis.com',
  'fonts.gstatic.com',
]);

test.describe('Layer 4 — Runtime Security, XSS Defense & Storage Resilience', () => {
  test('blocks unauthorized external network hosts and returns strict security headers', async ({ page }) => {
    const unauthorizedRequests: string[] = [];

    page.on('request', (req) => {
      try {
        const url = new URL(req.url());
        if (url.protocol === 'http:' || url.protocol === 'https:') {
          if (!ALLOWED_HOSTS.has(url.hostname)) {
            unauthorizedRequests.push(req.url());
          }
        }
      } catch {
        // Ignore data:/blob: URLs
      }
    });

    const response = await page.goto(DOCS_URL);
    expect(response).not.toBeNull();
    const headers = response!.headers();
    expect(headers['x-content-type-options']).toBe('nosniff');
    expect(headers['x-frame-options']).toBe('DENY');
    expect(headers['referrer-policy']).toBe('no-referrer');
    expect(headers['permissions-policy']).toBeTruthy();
    expect(headers['content-security-policy']).toContain("default-src 'self'");
    expect(headers['content-security-policy']).toContain("frame-ancestors 'none'");

    await expect(page.locator('#docs-root')).toContainText('hapifyMe', { timeout: 15_000 });
    expect(unauthorizedRequests).toEqual([]);
  });

  test('neutralizes XSS payloads injected into search and auth inputs', async ({ page, isMobile }) => {
    await page.goto(DOCS_URL);
    await expect(page.locator('#docs-root')).toContainText('hapifyMe', { timeout: 15_000 });

    const xssPayload = '<img src=x onerror="window.__xssTriggered=true">';

    if (isMobile) {
      await page.locator('#mobile-menu-btn').click();
    }
    await page.locator('#search-input').fill(xssPayload);
    await page.waitForTimeout(200);

    const triggeredAfterSearch = await page.evaluate(() => (window as any).__xssTriggered);
    expect(triggeredAfterSearch).toBeUndefined();

    if (isMobile) {
      await page.locator('#sidebar-backdrop').click({ force: true });
    }

    await page.locator('#auth-btn').click();
    const tokenInput = page.locator('#auth-modal input[type="text"], #auth-modal textarea').first();
    await tokenInput.fill(xssPayload);
    await page.waitForTimeout(200);

    const triggeredAfterAuth = await page.evaluate(() => (window as any).__xssTriggered);
    expect(triggeredAfterAuth).toBeUndefined();
  });

  test('recovers cleanly with zero pageerror crashes when localStorage is pre-seeded with corrupted JSON', async ({ page }) => {
    const pageErrors: string[] = [];
    page.on('pageerror', (err) => pageErrors.push(err.message));

    await page.addInitScript(() => {
      localStorage.setItem('hapifyme_docs_theme', '{corrupted_json');
      localStorage.setItem('hapifyme_docs_jwt', '<<<invalid>>>');
      localStorage.setItem('hapifyme_docs_user', '{broken');
      localStorage.setItem('hapifyme_docs_lang', '%%%');
    });

    await page.goto(DOCS_URL);
    await expect(page.locator('.brand-title')).toContainText('hapifyMe API');
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
    expect(pageErrors).toEqual([]);
  });
});
