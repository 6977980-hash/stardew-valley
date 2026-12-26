// December 2026 audit: share links with any field, What to Plant wording, warnings and schema.
import { test, expect } from '@playwright/test';

const TOOLS = ['what-to-plant', 'crop-profit-calculator', 'keg-vs-preserves-jar', 'ancient-fruit-vs-starfruit', 'greenhouse-planner', 'fish-pond-calculator', 'animal-profit-calculator', 'xp-calculator', 'crafting-calculator', 'gift-finder', 'fish-finder', 'bundle-tracker', 'best-spring-crops'];
const pick = (page) => page.locator('[data-pick]');

test.describe('December 2026 audit @live', () => {
  for (const id of TOOLS) {
    test(`every setting can be shared in the URL: /${id}/`, async ({ page, request }) => {
      await page.goto(`/${id}/`);
      const names = await page.locator('form.tool-form [name]').evaluateAll((els) => els.map((e) => e.name));
      const query = [...new Set(names)].map((n) => `${encodeURIComponent(n)}=1`).join('&');
      expect((await request.get(`/${id}/?${query}&share=1`)).status(), query).toBe(200);
    });
  }

  test('Fish Finder: a link with a time of day keeps it after a reload', async ({ page }) => {
    await page.goto('/fish-finder/');
    await page.selectOption('[name="hour"]', '9');
    await expect(page).toHaveURL(/hour=9/);
    expect((await page.reload()).status()).toBe(200);
    await expect(page.locator('[name="hour"]')).toHaveValue('9');
    expect((await page.request.get('/fish-finder/?hour=any')).status()).toBe(200);
  });

  test('What to Plant: free seeds are not charged', async ({ page }) => {
    await page.goto('/what-to-plant/?budget=0&tiles=15&share=1&free=1');
    await expect(pick(page)).toContainText('15 Parsnip Seeds: your free ones, nothing to pay');
    await expect(pick(page)).toContainText('To pay today: 0g');
    await expect(pick(page)).toContainText('the only crop you can plant with the gold you have');
    await expect(pick(page)).not.toContainText("from Pierre's");
  });

  test('What to Plant: the free seeds go on the tiles left', async ({ page }) => {
    await page.goto('/what-to-plant/');
    await expect(pick(page)).toContainText('on the 5 tiles this leaves empty');
    await expect(pick(page)).toContainText('best single crop');
  });

  test('What to Plant: fertilizer waits for the shops', async ({ page }) => {
    await page.goto('/what-to-plant/?fertilizer=deluxe-speed-gro&share=1&free=1');
    await expect(pick(page)).toContainText('No shop sells Deluxe Speed-Gro today');
    await page.goto('/what-to-plant/?today=15&fertilizer=speed-gro&budget=0&share=1&free=1');
    await expect(pick(page)).toContainText('Your gold does not cover Speed-Gro, so this plan leaves it out');
  });

  test('What to Plant: names the machine end day and the math reaches the total', async ({ page }) => {
    await page.goto('/what-to-plant/?season=summer&farmyear=2&tiles=31&budget=5000&kegs=20&share=1');
    await expect(pick(page)).toContainText('Your machines are counted until Fall 27');
    const total = (await pick(page).locator('.big').textContent()).match(/[\d,]+g/)[0];
    await page.locator('.pick summary').click();
    await expect(page.locator('.pick .math').last().locator('li').last()).toContainText(total);
  });

  test('warnings and labels beside the results', async ({ page }) => {
    await page.goto('/greenhouse-planner/?c1=hops&n1=116&share=1');
    await expect(page.locator('[data-warnings]')).toContainText('trellis');
    await page.goto('/greenhouse-planner/?c1=starfruit&n1=116&share=1');
    await expect(page.locator('[data-warnings]')).not.toContainText('trellis');
    await page.goto('/fish-pond-calculator/?fish=sturgeon&share=1');
    await expect(page.locator('[data-summary]')).toContainText('room for 1;');
    await page.goto('/fish-pond-calculator/?fish=tiger-trout&share=1');
    await expect(page.locator('[data-summary]')).toContainText('room for 10.');
    await page.goto('/animal-profit-calculator/?coopmaster=1&shepherd=1&share=1');
    await expect(page.locator('[data-profession-note]')).toBeVisible();
    await page.goto('/animal-profit-calculator/?rancher=1&shepherd=1&share=1');
    await expect(page.locator('[data-profession-note]')).toBeHidden();
    await expect(page.locator('.answer__lead')).toContainText('Golden Chicken');
    await page.goto('/crop-profit-calculator/?season=summer&share=1');
    await expect(page.locator('[data-results] tr', { hasText: 'Corn' }).first()).toContainText('into Fall');
    await expect(page.locator('.tool-reference tr', { hasText: 'Corn' }).first()).toContainText('End of Fall');
  });

  test('privacy policy names GA4; bundle table has no undefined', async ({ page }) => {
    await page.goto('/privacy-policy/');
    await expect(page.locator('main')).toContainText('Google Analytics 4');
    await page.goto('/bundle-tracker/');
    expect(await page.locator('main').innerText()).not.toContain('undefined');
  });

  for (const path of ['/', '/about/', '/data/', '/crops/starfruit/', '/animals/most-profitable-animals/']) {
    test(`one author id and no LinkedIn on the organization: ${path}`, async ({ request }) => {
      const html = await (await request.get(path)).text();
      const nodes = [...html.matchAll(/<script[^>]*application\/ld\+json[^>]*>([\s\S]*?)<\/script>/g)].map((m) => JSON.parse(m[1]));
      const people = [];
      const walk = (n) => {
        if (!n || typeof n !== 'object') return;
        if (n['@type'] === 'Person') people.push(n['@id']);
        if (n['@type'] === 'Organization') expect(n.sameAs).toBeUndefined();
        Object.values(n).forEach(walk);
      };
      walk(nodes);
      expect(people.length).toBeGreaterThan(0);
      for (const id of people) expect(id).toMatch(/\/about\/#author$/);
    });
  }
});
