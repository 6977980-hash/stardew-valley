// Fixes from the December 2026 audit. Expected numbers are worked out by hand from wiki facts
// (Parsnip: 4 days, 20g seed; planted on Spring 1 it is harvested on 5, 9, 13, 17, 21 and 25).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { rankCrops, reasons, planSteps, fertilizerPricesOn } from '../../assets/js/engine/decision.js';

const json = (p) => JSON.parse(readFileSync(new URL(`../../${p}`, import.meta.url), 'utf8'));
const crops = json('data/crops.json').crops;
const data = { fertilizers: json('data/fertilizers.json'), machines: json('data/machines.json'), seasons: json('data/seasons.json'), yearOne: json('data/year-one.json') };
const free = { crop: 'parsnip', qty: 15 };
const newFarm = { season: 'spring', today: 1, tiles: 15, budget: 500, farmingLevel: 0, farmYear: 1, freeSeeds: free };
const pick = (s, id) => rankCrops(crops, data, s).find((o) => o.crop.id === id);
const near = (a, b, msg) => assert.ok(Math.abs(a - b) < 0.01, `${msg}: ${a} vs ${b}`);

test('free seeds the first planting has no room for are used for replanting', () => {
  const p = pick({ ...newFarm, tiles: 5 }, 'parsnip');
  assert.equal(p.r.harvestDays.length, 6);
  assert.deepEqual([p.freeSeeds, p.seedsLater, p.freeLater], [5, 25, 10]);
  assert.equal(p.spendNow, 0);
  // 30 plantings, 15 free: 15 bought at 20g.
  near(p.costs, 15 * 20, 'seeds bought');
  // One harvest needs no replanting, so the spare seeds save nothing.
  const late = pick({ ...newFarm, tiles: 5, today: 24 }, 'parsnip');
  assert.equal(late.freeLater, 0);
  near(late.costs, 0, 'nothing bought');
});

test('fertilizer is only for sale when and where the wiki says', () => {
  const prices = (id, today, farmYear, o = {}) => fertilizerPricesOn(data.fertilizers.fertilizers.find((f) => f.id === id), { season: 'spring', today, farmYear, oasisClosed: farmYear === 1, ...o }, data.yearOne);
  for (const id of ['basic-fertilizer', 'speed-gro']) {
    assert.deepEqual(prices(id, 14, 1), {}, `${id} not before Spring 15`);
    assert.deepEqual(prices(id, 15, 1), { pierre: 100 });
    assert.deepEqual(prices(id, 1, 1, { season: 'summer' }), { pierre: 100 });
    assert.deepEqual(prices(id, 1, 2), { pierre: 100 });
  }
  assert.deepEqual(prices('quality-fertilizer', 20, 1), {});
  assert.deepEqual(prices('quality-fertilizer', 1, 2), { pierre: 150 });
  assert.deepEqual(prices('deluxe-speed-gro', 4, 1), {}, 'no bus, no Oasis');
  assert.deepEqual(prices('deluxe-speed-gro', 4, 1, { oasisClosed: false }), { oasis: 80 }, 'the 4th is a Thursday');
  assert.deepEqual(prices('deluxe-speed-gro', 5, 2), { pierre: 150 });
  assert.deepEqual(prices('deluxe-speed-gro', 25, 2), { pierre: 150, oasis: 80 });
});

test('a plan never charges for fertilizer no shop sells that day', () => {
  const early = pick({ ...newFarm, fertilizer: 'deluxe-speed-gro' }, 'potato');
  assert.equal(early.fertilizer.notForSale, true);
  assert.equal(early.fertilizer.price, null);
  assert.equal(early.spendNow, 10 * 50);
  const y2 = pick({ ...newFarm, farmYear: 2, freeSeeds: null, fertilizer: 'deluxe-speed-gro' }, 'potato');
  assert.equal(y2.fertilizer.notForSale, false);
  assert.equal(y2.tiles, 2, '500g buys two sets of a 50g seed and 150g Deluxe Speed-Gro');
  near(y2.r.fertilizerCost, 150, 'the profit uses the same price');
  // Pages with no year (best crops, guides) keep the listed price.
  near(pick({ season: 'spring', today: 1, tiles: 1, budget: null, fertilizer: 'deluxe-speed-gro' }, 'potato').r.fertilizerCost, 80, 'no year');
});

test('the gold to pay today never passes the budget', () => {
  for (const budget of [0, 40, 100, 500, 1234]) {
    for (const fertilizer of [null, 'speed-gro', 'quality-fertilizer', 'deluxe-speed-gro']) {
      for (const [today, farmYear] of [[1, 1], [15, 1], [4, 2], [5, 2]]) {
        for (const o of rankCrops(crops, data, { ...newFarm, budget, fertilizer, today, farmYear })) {
          if (!o.unaffordable) assert.ok(o.spendNow <= budget, `${o.crop.id} ${budget} ${fertilizer} ${today}/${farmYear}: ${o.spendNow}`);
        }
      }
    }
  }
});

test('the plan math ends on the total shown', () => {
  const plans = [{ ...newFarm }, { ...newFarm, tiles: 5 }, { ...newFarm, kegs: 10 }, { ...newFarm, season: 'summer', farmYear: 2, budget: 5000, tiles: 31, kegs: 20, fertilizer: 'speed-gro', artisan: true }];
  for (const s of plans) {
    for (const o of rankCrops(crops, data, s).filter((x) => !x.unaffordable)) {
      const steps = planSteps(o);
      const total = steps.pop();
      near(steps.reduce((n, x) => n + x.value, 0), total.value, o.crop.id);
      assert.equal(total.value, o.total);
    }
  }
});

test('the machine end day is given with the plan and shared by every crop', () => {
  const all = rankCrops(crops, data, { season: 'summer', today: 1, farmYear: 2, tiles: 31, budget: 5000, kegs: 20, farmingLevel: 0 }).filter((o) => o.processing);
  const ends = new Set(all.map((o) => o.processing.end));
  assert.equal(ends.size, 1);
  assert.ok([...ends][0] > 28, 'Corn and Sunflower carry the window into Fall');
});

test('the only affordable crop is not called the only one in time', () => {
  const all = rankCrops(crops, data, { ...newFarm, budget: 0 });
  const ok = all.filter((o) => !o.unaffordable);
  assert.equal(ok.length, 1);
  assert.match(reasons(ok[0], undefined, undefined, all.length - ok.length)[0], /gold you have/);
  assert.match(reasons(ok[0], undefined)[0], /harvested in time/);
});

test('no "undefined" in the generated answers', () => {
  assert.ok(!/"[^"]*\bundefined\b[^"]*"/.test(readFileSync(new URL('../../data/answers.json', import.meta.url), 'utf8')));
  const missing = json('data/answers.json').tables.bundles.flatMap((r) => r.bundles).find((b) => b.id === 'missing' || b.name === 'The Missing Bundle');
  assert.equal(missing.reward, 'Movie Theater');
});
