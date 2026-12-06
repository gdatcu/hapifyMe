import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

const DOCS_URL = '/api/v1/docs/';

test.describe('Layer 3 — WCAG 2.0 A/AA Accessibility & Touch Target Audits', () => {
  test('passes axe-core WCAG 2A/2AA in both Dark and Light themes without critical/serious violations', async ({ page }) => {
    await page.goto(DOCS_URL);
    await expect(page.locator('#docs-root')).toContainText('hapifyMe', { timeout: 15_000 });

    // Audit Dark Theme (default)
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
    await page.waitForTimeout(300);

    const darkResults = await new AxeBuilder({ page })
      .withTags(['wcag2a', 'wcag2aa'])
      .analyze();
    const darkBlocking = darkResults.violations.filter(
      (v) => v.impact === 'critical' || v.impact === 'serious'
    );
    expect(darkBlocking, JSON.stringify(darkBlocking, null, 2)).toEqual([]);

    // Toggle to Light Theme, wait 300ms for CSS color transitions, then audit
    await page.locator('#theme-btn').click();
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'light');
    await page.waitForTimeout(300);

    const lightResults = await new AxeBuilder({ page })
      .withTags(['wcag2a', 'wcag2aa'])
      .analyze();
    const lightBlocking = lightResults.violations.filter(
      (v) => v.impact === 'critical' || v.impact === 'serious'
    );
    expect(lightBlocking, JSON.stringify(lightBlocking, null, 2)).toEqual([]);
  });

  test('enforces accessible viewport meta and >= 44x44px primary navigation buttons', async ({ page, isMobile }) => {
    await page.goto(DOCS_URL);
    await expect(page.locator('.brand-title')).toBeVisible();

    const viewportContent = await page.locator('meta[name="viewport"]').getAttribute('content');
    expect(viewportContent).toBeTruthy();
    expect(viewportContent).not.toMatch(/user-scalable\s*=\s*no/i);
    expect(viewportContent).not.toMatch(/maximum-scale\s*=\s*1(\.0)?\b/i);

    const primarySelectors = isMobile
      ? ['#mobile-menu-btn', '#theme-btn', '#auth-btn']
      : ['#theme-btn', '#auth-btn'];

    for (const selector of primarySelectors) {
      const el = page.locator(selector);
      await expect(el).toBeVisible();
      const box = await el.boundingBox();
      expect(box, `Missing boundingBox for ${selector}`).not.toBeNull();
      expect(box!.width, `${selector} width < 44px`).toBeGreaterThanOrEqual(44);
      expect(box!.height, `${selector} height < 44px`).toBeGreaterThanOrEqual(44);
    }
  });
});
