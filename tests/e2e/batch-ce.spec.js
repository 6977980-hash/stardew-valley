// Cookie consent in Europe, honey, last planting days and the mixed plan.
import { test, expect } from '@playwright/test';

/** Google's tag is replaced by a stand-in that sets the cookie the real one sets. */
async function watchGoogle(page) {
  const calls = [];
  await page.context().route(/googletagmanager\.com|google-analytics\.com/, (route) => {
    calls.push(route.request().url());
    return route.fulfill({ contentType: 'text/javascript', body: "document.cookie='_ga=GA1.1.1.1;path=/'" });
  });
  return calls;
}
const gaCookies = async (page) => (await page.context().cookies()).filter((c) => c.name.startsWith('_ga'));
const bar = (page) => page.getByRole('region', { name: 'Cookie choice' });

for (const timezoneId of ['Europe/Berlin', 'Europe/London', 'Europe/Zurich', 'Atlantic/Canary']) {
  test.describe(`Consent in ${timezoneId} @live`, () => {
    test.use({ timezoneId });
    test('no Google request and no _ga cookie before a choice', async ({ page }) => {
      const calls = await watchGoogle(page);
      await page.goto('/');
      await expect(bar(page)).toBeVisible();
      await page.goto('/crop-profit-calculator/');
      await expect(bar(page)).toBeVisible();
      await page.waitForTimeout(500);
      expect(calls).toEqual([]);
      expect(await gaCookies(page)).toEqual([]);
    });
  });
}

test.describe('Consent choices @live', () => {
  test.use({ timezoneId: 'Europe/Paris' });

  test('Accept loads Analytics now and on the next page, without asking again', async ({ page }) => {
    const calls = await watchGoogle(page);
    await page.goto('/');
    await bar(page).getByRole('button', { name: 'Accept' }).click();
    await expect.poll(() => calls.length).toBe(1);
    expect(calls[0]).toContain('gtag/js?id=G-');
    await expect(bar(page)).toHaveCount(0);
    const order = await page.evaluate(() => window.dataLayer.map((a) => [a[0], a[1]].map(String).slice(0, 2).join(' ')));
    expect(order.map((x) => x.replace(/^js .*/, 'js'))).toEqual(['consent default', 'consent update', 'js', expect.stringMatching(/^config G-/)]);
    await page.goto('/tools/');
    await expect.poll(() => calls.length).toBe(2);
    await expect(bar(page)).toHaveCount(0);
  });

  test('Reject is remembered, and the footer link changes the answer and removes the cookies', async ({ page }) => {
    const calls = await watchGoogle(page);
    await page.goto('/');
    await bar(page).getByRole('button', { name: 'Reject' }).click();
    await page.goto('/tools/');
    await expect(bar(page)).toHaveCount(0);
    expect(calls).toEqual([]);
    const settings = page.getByRole('link', { name: 'Cookie settings' });
    await settings.click();
    await bar(page).getByRole('button', { name: 'Accept' }).click();
    await expect.poll(() => gaCookies(page).then((c) => c.length)).toBe(1);
    await settings.click();
    await bar(page).getByRole('button', { name: 'Reject' }).click();
    await expect.poll(() => gaCookies(page).then((c) => c.length)).toBe(0);
    await expect(settings).toBeFocused();
  });

  test('both buttons look the same and the bar fits a phone', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 740 });
    await watchGoogle(page);
    await page.goto('/what-to-plant/');
    const style = (name) => bar(page).getByRole('button', { name }).evaluate((b) => { const s = getComputedStyle(b); return [s.backgroundColor, s.color, s.fontWeight, s.fontSize, b.offsetHeight].join(); });
    expect(await style('Accept')).toBe(await style('Reject'));
    expect((await bar(page).boundingBox()).height).toBeLessThan(740 * 0.3);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
  });
});

test.describe('Analytics elsewhere @live', () => {
  test.use({ timezoneId: 'America/New_York' });
  test('loads with the page and nobody is asked', async ({ page }) => {
    const calls = await watchGoogle(page);
    await page.goto('/');
    await expect.poll(() => calls.length).toBe(1);
    await expect(bar(page)).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Cookie settings' })).toBeHidden();
  });
  test('can still be switched off on the privacy page', async ({ page }) => {
    const calls = await watchGoogle(page);
    await page.goto('/privacy-policy/');
    await expect.poll(() => calls.length).toBe(1);
    await page.getByRole('link', { name: 'accept or reject analytics cookies here' }).click();
    await bar(page).getByRole('button', { name: 'Reject' }).click();
    await page.goto('/');
    await page.waitForTimeout(500);
    expect(calls.length).toBe(1);
  });
});

test.describe('Honey, last planting day and mixed plan @live', () => {
  test('honey: Blue Jazz waits for the bloom, Fairy Rose wins Fall', async ({ page }) => {
    await page.goto('/honey-profit-calculator/?season=spring&houses=10&first=5&planted=1&share=1');
    await expect(page.locator('[data-pick] h3')).toHaveText('Blue Jazz');
    await expect(page.locator('[data-pick]')).toContainText('Leave the first honey inside until Spring 8');
    await expect(page.locator('[data-summary]')).toContainText('11,970g');
    await page.selectOption('[name="season"]', 'fall');
    await page.locator('[name="artisan"]').check();
    await expect(page.locator('[data-pick] h3')).toHaveText('Fairy Rose');
    // 10 houses x (2 x 140g + 4 x 952g) less one 200g seed bag.
    await expect(page.locator('[data-summary]')).toContainText('40,680g');
    await expect(page.locator('#ref-honey')).toBeVisible();
  });

  test('honey: a flower planted too late, and Mead', async ({ page }) => {
    await page.goto('/honey-profit-calculator/?season=fall&planted=25&share=1');
    await expect(page.locator('[data-summary]')).toContainText('No flower needed');
    await expect(page.locator('[data-results]')).toContainText('blooms too late');
    await page.goto('/honey-profit-calculator/?season=spring&mead=1&share=1');
    await expect(page.locator('[data-pick]')).toContainText('300g each as Mead');
  });

  test('last day to plant on crop and season pages', async ({ page }) => {
    await page.goto('/crops/pumpkin/');
    const s = page.locator('#last-day-to-plant');
    await expect(s).toHaveText('Last day to plant Pumpkin');
    await expect(page.locator('main')).toContainText('still get a harvest is Fall 15');
    await page.goto('/best-fall-crops/');
    const row = page.locator('section[aria-labelledby="last-day-to-plant"] tr', { has: page.getByRole('rowheader', { name: 'Cranberries', exact: true }) });
    await expect(row.locator('td')).toHaveText(['Fall 21', 'Fall 22', 'Fall 23', 'Fall 16']);
    await page.goto('/best-greenhouse-crops/');
    await expect(page.locator('#last-day-to-plant')).toHaveCount(0);
  });

  test('mixed plan opens on request, follows the form and is hidden for the greenhouse', async ({ page }) => {
    await page.goto('/what-to-plant/?season=spring&today=1&farmyear=1&budget=500&tiles=15&free=1&share=1');
    const mix = page.locator('[data-mix]');
    await mix.locator('summary').click();
    await expect(mix).toContainText(/Yes: about 3,1\d\dg/);
    await expect(mix).toContainText('Potato and Parsnip');
    await expect(mix.locator('tbody tr').first()).toContainText('Spring 1');
    await page.fill('[name="budget"]', '');
    await expect(mix.locator('thead')).not.toContainText('Gold after');
    await page.fill('[name="today"]', '28');
    await expect(mix).toBeHidden();
    await page.fill('[name="today"]', '1');
    await page.selectOption('[name="season"]', 'greenhouse');
    await expect(mix).toBeHidden();
  });
});
