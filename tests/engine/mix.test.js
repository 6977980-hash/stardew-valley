// Mixed crop plan: checked against a separate exhaustive search on tiny farms and a separate
// day-by-day bookkeeping of tiles and gold, not against the planner's own numbers.
import test from 'node:test';
import assert from 'node:assert/strict';
import { json } from './helpers.js';
import { mixedPlan, bestOneCrop, maximise } from '../../assets/js/engine/mix.js';

const { crops } = json('data/crops.json');
const data = { fertilizers: json('data/fertilizers.json'), machines: json('data/machines.json'), seasons: json('data/seasons.json'), yearOne: json('data/year-one.json') };

// Average sale at farming level 0 without fertilizer, from the wiki's quality table (1% gold, then
// 2% of the rest silver). Potato: 1.25 a plant on average, the extra ones regular quality.
const avg = (p) => 0.01 * Math.floor(1.5 * p) + 0.99 * 0.02 * Math.floor(1.25 * p) + 0.99 * 0.98 * p;
const HAND = {
  parsnip: { seed: 20, days: 4, sale: avg(35) },
  potato: { seed: 50, days: 6, sale: avg(80) + 0.25 * 80 },
  cauliflower: { seed: 80, days: 12, sale: avg(175) },
  kale: { seed: 70, days: 6, sale: avg(110) },
};

/** Best total from trying every way to plant every tile on every day. */
function everyPlan(ids, tiles, budget, from = 1) {
  const memo = new Map();
  const go = (day, gold, growing) => {
    if (day > 28) return 0;
    let g = gold;
    const left = [];
    let sales = 0;
    for (const [ready, id] of growing) {
      if (ready === day) sales += HAND[id].sale;
      else left.push([ready, id]);
    }
    g += sales;
    const key = `${day}|${g.toFixed(4)}|${left.map((x) => x.join()).sort().join(' ')}`;
    if (memo.has(key)) return sales + memo.get(key);
    let best = -Infinity;
    const plant = (i, room, money, list, spent) => {
      if (i === ids.length) {
        // Nothing ripens or changes until the next harvest, but planting may start on any day.
        best = Math.max(best, go(day + 1, money, list) - spent);
        return;
      }
      const c = HAND[ids[i]];
      for (let k = 0; k <= room && money - k * c.seed >= -1e-9; k++) {
        if (k && day + c.days > 28) break;
        plant(i + 1, room - k, money - k * c.seed, [...list, ...Array.from({ length: k }, () => [day + c.days, ids[i]])], spent + k * c.seed);
      }
    };
    plant(0, tiles - left.length, g, left, 0);
    memo.set(key, best);
    return sales + best;
  };
  return go(from, budget, []);
}

const farms = [
  { ids: ['parsnip', 'potato'], tiles: 2, budget: 70, today: 1 },
  { ids: ['parsnip', 'potato', 'kale'], tiles: 2, budget: 60, today: 9 },
  { ids: ['parsnip', 'potato', 'cauliflower'], tiles: 2, budget: 100, today: 8 },
  { ids: ['parsnip', 'cauliflower', 'kale'], tiles: 3, budget: 150, today: 13 },
  { ids: ['potato', 'cauliflower'], tiles: 1, budget: 80, today: 5 },
];
for (const f of farms) {
  test(`mixed plan on ${f.tiles} tiles, ${f.budget}g, from day ${f.today} (${f.ids.join(', ')}) against every possible plan`, () => {
    const best = everyPlan(f.ids, f.tiles, f.budget, f.today);
    const mix = mixedPlan(crops.filter((c) => f.ids.includes(c.id)), data, { season: 'spring', today: f.today, tiles: f.tiles, budget: f.budget, farmYear: 2, farmingLevel: 0 });
    assert.ok(mix.total <= best + 0.01, `${mix.total} is more than any plan can make (${best})`);
    assert.ok(mix.limit >= best - 0.01, `limit ${mix.limit} below ${best}`);
    assert.ok(mix.total >= best * 0.97, `${mix.total} is far from the best ${best}`);
  });
}

test('new farm: the mix makes about 3,187g (solved separately for the December audit) and beats one crop', () => {
  const s = { season: 'spring', today: 1, tiles: 15, budget: 500, farmYear: 1, farmingLevel: 0, freeSeeds: { crop: 'parsnip', qty: 15 } };
  const mix = mixedPlan(crops, data, s);
  assert.ok(Math.abs(mix.total - 3187) < 15, String(mix.total));
  const one = bestOneCrop(crops, data, s);
  assert.ok(mix.total > one.total * 1.1, `${mix.total} against ${one.total}`);
});

// Best possible totals from a separate solver (scipy MILP, whole tiles, its own quality and seed
// rules), worked out for the December 2026 regression audit. The plan may fall a little short.
const solved = [
  [{ season: 'spring', today: 1, tiles: 15, budget: 500, farmYear: 1, farmingLevel: 13, tiller: true, freeSeeds: { crop: 'parsnip', qty: 15 } }, 4922.77],
  [{ season: 'spring', today: 1, tiles: 15, budget: 0, farmYear: 1, freeSeeds: { crop: 'parsnip', qty: 15 } }, 3045.67],
  [{ season: 'spring', today: 1, tiles: 1, budget: 20, farmYear: 1 }, 183.04],
  [{ season: 'spring', today: 1, tiles: 1000, budget: 1000000, farmYear: 2 }, 244378],
  [{ season: 'summer', today: 21, tiles: 15, budget: 200, farmYear: 1 }, 284.64],
  [{ season: 'fall', today: 12, tiles: 30, budget: 700, farmYear: 1 }, 4925.58],
];
for (const [s, best] of solved) {
  test(`mixed plan against the solved best: ${s.season} ${s.today}, ${s.tiles} tiles, ${s.budget}g`, () => {
    const { total } = mixedPlan(crops, data, s);
    assert.ok(total <= best + 0.01, `${total} is more than any plan can make (${best})`);
    assert.ok(total >= best * 0.92, `${total} is far from the best ${best}`);
  });
}

const situations = [
  { season: 'spring', today: 1, tiles: 60, budget: 500, farmYear: 1, freeSeeds: { crop: 'parsnip', qty: 15 } },
  { season: 'summer', today: 1, tiles: 100, budget: 2000, farmYear: 1 },
  { season: 'summer', today: 15, tiles: 40, budget: 1000, farmYear: 2, fertilizer: 'speed-gro' },
  { season: 'fall', today: 3, tiles: 300, budget: 3000, farmYear: 1, farmingLevel: 5, tiller: true },
  { season: 'fall', today: 1, tiles: 25, budget: null, farmYear: 2, farmingLevel: 8 },
];
for (const s of situations) {
  test(`mixed plan keeps to the tiles and the gold: ${s.season} ${s.today}, ${s.tiles} tiles, ${s.budget}g`, () => {
    const mix = mixedPlan(crops, data, s);
    let gold = s.budget ?? 1e9;
    let used = 0;
    const start = gold;
    const soil = { count: 0 };
    const fertPrice = s.fertilizer ? 100 : 0;
    for (let day = s.today; day <= 28; day++) {
      for (const d of mix.done) for (const sale of d.p.sales) if (sale.day === day) gold += d.tiles * sale.gold;
      const here = mix.done.filter((d) => d.p.day === day);
      const busy = mix.done.filter((d) => d.p.day <= day && day < d.p.until).reduce((n, d) => n + d.tiles, 0);
      gold -= here.reduce((n, d) => n + d.tiles * d.p.cost, 0) + Math.max(0, busy - soil.count) * fertPrice;
      soil.count = Math.max(soil.count, busy);
      used = Math.max(used, busy);
      assert.ok(gold > -0.01, `day ${day}: ${gold}g`);
      assert.ok(busy <= s.tiles, `day ${day}: ${busy} tiles`);
    }
    assert.ok(mix.done.every((d) => Number.isInteger(d.tiles) && d.tiles > 0));
    assert.ok(mix.done.every((d) => d.p.sales.every((x) => x.day <= 28)));
    if (s.freeSeeds) assert.ok(mix.done.filter((d) => d.p.free).reduce((n, d) => n + d.tiles, 0) <= 15);
    assert.ok(Math.abs(gold - start - mix.total) < 0.01, `${gold - start} against ${mix.total}`);
    // The limit allows parts of a tile, so a small budget (7 fertilized tiles in summer) stays below it.
    assert.ok(mix.total <= mix.limit + 0.01 && mix.total >= mix.limit * 0.91, `${mix.total} of ${mix.limit}`);
    assert.ok(mix.total >= bestOneCrop(crops, data, s).total);
  });
}

test('nothing to plant on the last day', () => assert.equal(mixedPlan(crops, data, { season: 'spring', today: 28, tiles: 10, budget: 500, farmYear: 2 }), null));

test('maximise solves a textbook problem (3x + 5y: x=2, y=6, 36)', () => {
  const r = maximise([3, 5], [[1, 0], [0, 2], [3, 2]], [4, 12, 18]);
  assert.deepEqual([r.x.map(Math.round), Math.round(r.value)], [[2, 6], 36]);
});
