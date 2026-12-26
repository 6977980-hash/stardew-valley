// Post-deployment regression audit (December 2026): the wording and dates it found wrong.
import { test, expect } from '@playwright/test';

const pick = (page) => page.locator('[data-pick]');
const open = (page, q) => page.goto(`/what-to-plant/?season=spring&today=1&free=1&${q}&share=1`);

test.describe('Free Parsnip Seeds beside the pick @live', () => {
  // [tiles, planted now, kept, unused]: by hand, Potato takes 10 tiles at 500g, and a Parsnip tile
  // can be replanted five times in Spring (days 5, 9, 13, 17 and 21).
  for (const [tiles, now, kept, unused] of [[15, 5, 10, 0], [12, 2, 10, 3]]) {
    test(`${tiles} tiles: ${now} now, ${kept} kept, ${unused} unused`, async ({ page }) => {
      expect(now + kept + unused).toBe(15);
      await open(page, `tiles=${tiles}&budget=500`);
      await expect(pick(page)).toContainText(`Plant ${now} of your 15 free Parsnip Seeds too, on the ${now} tiles this leaves empty, and keep ${kept} to replant there`);
      if (unused) await expect(pick(page)).toContainText(`${unused} of the free seeds stay unused`);
      else await expect(pick(page)).not.toContainText('unused');
      await expect(pick(page)).toContainText('With more empty soil than gold');
    });
  }

  test('no empty soil: extra tiles are named, and nothing is said about running out of gold', async ({ page }) => {
    await open(page, 'tiles=15&budget=5000');
    await expect(pick(page)).toContainText('Plant your 15 free Parsnip Seeds too, if you can clear 15 more tiles');
    await expect(pick(page)).not.toContainText('more empty soil than gold');
  });
});

test('What to Plant does not promise the best possible mix @live', async ({ page }) => {
  await page.goto('/what-to-plant/');
  const text = page.locator('.tool-explain');
  await expect(text).toContainText('not a guaranteed maximum');
  await expect(text).not.toContainText('the planting calendar that earns the most');
});

test('crops count until they die, in the hint and in the tool description @live', async ({ page }) => {
  await page.goto('/crop-profit-calculator/');
  await expect(page.locator('#crop-profit-form')).toContainText('each crop counts until it dies');
  for (const path of ['/', '/tools/', '/crops-and-farming/', '/what-to-plant/']) {
    const html = await (await page.request.get(path)).text();
    expect(html, path).not.toContain('until the season ends, with your fertilizer');
    expect(html, path).toContain('from today until it dies');
  }
});

test('the Golden Egg needs Perfection @live', async ({ page }) => {
  for (const path of ['/farm-animals/golden-chicken/', '/animals/coop-or-barn-first/']) {
    await page.goto(path);
    await expect(page.locator('main')).toContainText('100% Perfection');
    await expect(page.locator('main')).toContainText('100,000g');
  }
});

test('the privacy policy names downloads and visits without cookies @live', async ({ page }) => {
  await page.goto('/privacy-policy/');
  await expect(page.locator('main')).toContainText('files you download, links you follow to other sites');
  await expect(page.locator('main')).toContainText('without setting cookies');
});

test('page, structured data and sitemap show the same change date @live', async ({ request }) => {
  test.setTimeout(120000);
  const xml = await (await request.get('/wp-sitemap-posts-page-1.xml')).text();
  const entries = [...xml.matchAll(/<loc>([^<]+)<\/loc>\s*<lastmod>([^<]+)<\/lastmod>/g)].map((m) => ({ url: m[1], day: m[2].slice(0, 10) }));
  expect(entries.length).toBeGreaterThan(100);
  const wrong = [];
  const next = async () => {
    for (let e = entries.pop(); e; e = entries.pop()) {
      const html = await (await request.get(new URL(e.url).pathname)).text();
      const dates = [...html.matchAll(/"dateModified":"(\d{4}-\d\d-\d\d)/g), ...html.matchAll(/Updated <time datetime="?(\d{4}-\d\d-\d\d)/g)].map((m) => m[1]);
      if (dates.some((d) => d !== e.day)) wrong.push(`${e.url} ${e.day} ${dates}`);
    }
  };
  await Promise.all([next(), next(), next(), next()]);
  expect(wrong).toEqual([]);
});
