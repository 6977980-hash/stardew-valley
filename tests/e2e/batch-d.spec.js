// Desert box, morning refills, wiki versions and the links to pages Google had not crawled.
import { test, expect } from '@playwright/test';

const pick = (page) => page.locator('[data-pick]');

test.describe('Desert, morning refills and links @live', () => {
  test('What to Plant: the desert box adds Starfruit in Year 1 and hides in Year 2', async ({ page }) => {
    await page.goto('/what-to-plant/?season=summer&budget=&tiles=20&share=1');
    const desert = page.locator('[name="desert"]');
    await expect(desert).not.toBeChecked();
    await expect(pick(page).locator('h3')).toHaveText('Plant Blueberry');
    await expect(page.locator('[data-results]')).not.toContainText('Starfruit');
    await desert.check();
    await expect(pick(page).locator('h3')).toHaveText('Plant Starfruit');
    await expect(pick(page)).toContainText('from the Oasis');
    await expect(page.locator('[data-assumes]')).toContainText('desert open');
    await expect(page).toHaveURL(/desert=1/);
    await page.reload();
    await expect(pick(page).locator('h3')).toHaveText('Plant Starfruit');
    await page.selectOption('[name="farmyear"]', '2');
    await expect(desert).toBeHidden();
    await expect(page.locator('[data-assumes]')).not.toContainText('desert open');
  });

  test('What to Plant: with the bus repaired the fertilizer note only names Thursdays', async ({ page }) => {
    await page.goto('/what-to-plant/?season=summer&fertilizer=deluxe-speed-gro&budget=&desert=1&share=1');
    await expect(pick(page)).toContainText('the Oasis sells it on Thursdays');
    await expect(pick(page)).not.toContainText('once the bus is repaired');
  });

  test('Keg vs Preserves Jar: morning refills are opt-in', async ({ page }) => {
    await page.goto('/keg-vs-preserves-jar/');
    const row = (name) => page.locator('[data-results] tbody tr', { has: page.getByRole('rowheader', { name }) });
    await expect(page.locator('[name="mornings"]')).not.toBeChecked();
    await expect(row(/^Preserves Jar/)).toContainText('11 (2.5 days each)');
    await expect(row(/^Keg/)).toContainText('4 (6.3 days each)');
    await page.locator('[name="mornings"]').check();
    await expect(row(/^Preserves Jar/)).toContainText('9 (3 days each)');
    await expect(row(/^Keg/)).toContainText('4 (7 days each)');
    await expect(page.locator('[data-assumes]')).toContainText('refilled once each morning');
    await expect(page).toHaveURL(/mornings=1/);
  });

  test('entity pages name the wiki version', async ({ page }) => {
    for (const path of ['/crops/starfruit/', '/farm-animals/pig/', '/villagers/abigail/', '/bundles/fish-tank/', '/machines/keg/']) {
      await page.goto(path);
      await expect(page.locator('.tool-meta a[href*="oldid="]').first(), path).toHaveText(/^version \d+$/);
    }
  });

  test('pages Google had not crawled are linked where they help', async ({ page }) => {
    const links = [
      ['/fishing/', '/bundles/fish-tank/'],
      ['/fish-finder/', '/bundles/fish-tank/'],
      ['/crafting-calculator/', '/bundles/boiler-room/'],
      ['/bundles/pantry/', '/bundles/boiler-room/'],
      ['/bundles/pantry/', '/crops-and-farming/best-fruit-trees/'],
      ['/bundles/pantry/', '/crops-and-farming/how-to-make-money-year-1/'],
      ['/farm-animals/', '/animals/most-profitable-animals/'],
      ['/farm-animals/pig/', '/animals/most-profitable-animals/'],
      ['/best-summer-crops/', '/crops-and-farming/how-to-make-money-year-1/'],
    ];
    for (const [from, to] of links) {
      await page.goto(from);
      expect(await page.locator(`main a[href$="${to}"]`).count(), `${from} -> ${to}`).toBeGreaterThan(0);
    }
  });
});
