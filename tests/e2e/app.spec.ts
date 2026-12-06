import { expect, test } from '@playwright/test';

const DOCS_URL = '/api/v1/docs/';

test.describe('Layer 3 — Web/PWA Core E2E Journeys & Persistence', () => {
  test('loads interactive API documentation, filters endpoints, and persists theme & auth token across reload', async ({ page, isMobile }) => {
    await page.goto(DOCS_URL);

    // Core shell & OpenAPI spec loaded
    await expect(page.locator('.brand-title')).toContainText('hapifyMe API');
    await expect(page.locator('#docs-root')).toContainText('hapifyMe', { timeout: 15_000 });

    // Open mobile sidebar drawer when running on Pixel 5 viewport
    if (isMobile) {
      await page.locator('#mobile-menu-btn').click();
      await expect(page.locator('#sidebar')).toHaveClass(/open/);
    }

    // Verify sidebar rendered endpoint links from openapi.json
    const navItems = page.locator('#sidebar-nav .nav-item, #sidebar-nav a, #sidebar-nav button');
    await expect(navItems.first()).toBeVisible({ timeout: 10_000 });

    // Search & filter endpoints
    await page.locator('#search-input').fill('posts');
    await page.locator('[data-method-filter="POST"]').click();
    await expect(page.locator('[data-method-filter="POST"]')).toHaveClass(/active/);

    // Reset filter
    await page.locator('[data-method-filter="ALL"]').click();
    await page.locator('#search-input').fill('');

    if (isMobile) {
      await page.locator('#sidebar-backdrop').click({ force: true });
    }

    // Toggle theme (Dark -> Light) and verify persistence across reload
    const initialTheme = await page.locator('html').getAttribute('data-theme');
    const expectedTheme = initialTheme === 'dark' ? 'light' : 'dark';
    await page.locator('#theme-btn').click();
    await expect(page.locator('html')).toHaveAttribute('data-theme', expectedTheme);

    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-theme', expectedTheme);

    // Authorize modal persistence across reload
    await page.locator('#auth-btn').click();
    const tokenInput = page.locator('#jwt-input');
    await expect(tokenInput).toBeVisible();
    await tokenInput.fill('eyJhbGciOiJIUzI1NiJ9.e2e-test.signature');
    await page.locator('#save-jwt-btn').click();
    await page.reload();
    const stored = await page.evaluate(() => localStorage.getItem('hapifyme_docs_jwt'));
    expect(stored).toContain('e2e-test');
  });
});
