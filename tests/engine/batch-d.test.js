// Desert box (What to Plant) and morning refills (Keg vs Preserves Jar). Expected numbers are
// worked out by hand from the wiki's processing times and prices, not with the engine.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { rankCrops } from '../../assets/js/engine/decision.js';
import { allocate, runMinutes, runsIn } from '../../assets/js/engine/machines.js';

const json = (p) => JSON.parse(readFileSync(new URL(`../../${p}`, import.meta.url), 'utf8'));
const crops = json('data/crops.json').crops;
const machines = json('data/machines.json');
const data = { fertilizers: json('data/fertilizers.json'), machines, seasons: json('data/seasons.json'), yearOne: json('data/year-one.json') };
const crop = (id) => crops.find((c) => c.id === id);
const run = (id, o) => allocate(crop(id), machines, { items: 0, counts: {}, days: 28, ...o }).options;
const runs = (id, machine, o) => run(id, o).find((x) => x.machine === machine).runsPerMachine;

test('Year 1 desert box: Oasis seeds only when ticked, and nothing else changes', () => {
  const ids = (o) => rankCrops(crops, data, { season: 'summer', today: 1, tiles: 10, budget: null, farmYear: 1, ...o }).map((x) => x.crop.id);
  const oasis = crops.filter((c) => c.seed_prices.oasis > 0).map((c) => c.id);
  assert.deepEqual([...oasis].sort(), ['beet', 'cactus-fruit', 'rhubarb', 'starfruit'], 'the Oasis crops on the wiki');
  assert.deepEqual(ids().filter((id) => oasis.includes(id)), []);
  assert.deepEqual(ids({ desert: false }), ids());
  assert.deepEqual(ids({ desert: true }).filter((id) => oasis.includes(id)), ['starfruit'], 'Cactus Fruit does not grow outdoors');
  assert.deepEqual(ids({ desert: true }).filter((id) => id !== 'starfruit'), ids(), 'the other crops keep their order');
  // Pierre's Year 2 seeds stay closed: the desert box is about the Oasis only.
  assert.ok(!ids({ desert: true }).includes('red-cabbage'));
  for (const s of ['beet', 'rhubarb']) {
    const season = s === 'beet' ? 'fall' : 'spring';
    assert.ok(ids({ season, desert: true }).includes(s) && !ids({ season }).includes(s), s);
  }
});

test('Year 1 desert box: Starfruit takes two harvests of a Summer 1 planting', () => {
  const best = rankCrops(crops, data, { season: 'summer', today: 1, tiles: 1, budget: null, farmingLevel: 0, farmYear: 1, desert: true });
  const sf = best.find((o) => o.crop.id === 'starfruit');
  // 13 days to grow: harvested on 14 and 27, seeds 400g each from the Oasis.
  assert.deepEqual(sf.r.harvestDays, [14, 27]);
  assert.equal(sf.seed.source, 'oasis');
  assert.ok(Math.abs(sf.costs - 800) < 0.01);
});

test('Year 1 desert box: Deluxe Speed-Gro on Thursdays (days 4, 11, 18, 25)', () => {
  const forSale = (today, desert) => !rankCrops(crops, data, { season: 'summer', today, tiles: 5, budget: null, fertilizer: 'deluxe-speed-gro', farmYear: 1, desert })[0].fertilizer.notForSale;
  assert.deepEqual([4, 11, 18].map((d) => forSale(d, true)), [true, true, true]);
  assert.deepEqual([1, 5, 12].map((d) => forSale(d, true)), [false, false, false]);
  assert.equal(forSale(4, false), false);
});

test('morning refills: runs in 28 and 112 days', () => {
  // Wiki minutes at 1,600 a day: Wine 6.25 days, Juice 3.75, Jelly and Pickles 2.5, Pale Ale 1.41,
  // Beer 1.09, Coffee 0.075. A morning refill rounds up to 7, 4, 3, 2, 2 and 1 days.
  const table = [
    ['starfruit', 'keg', 4, 4],
    ['pumpkin', 'keg', 7, 7],
    ['starfruit', 'preserves-jar', 11, 9],
    ['pumpkin', 'preserves-jar', 11, 9],
    ['hops', 'keg', 19, 14],
    ['wheat', 'keg', 25, 14],
    ['coffee-bean', 'keg', 373, 28],
  ];
  for (const [id, machine, always, mornings] of table) {
    assert.equal(runs(id, machine), always, `${id} ${machine}`);
    assert.equal(runs(id, machine, { mornings: true }), mornings, `${id} ${machine} mornings`);
  }
  assert.deepEqual([runs('starfruit', 'keg', { days: 112 }), runs('starfruit', 'keg', { days: 112, mornings: true })], [17, 16]);
  assert.deepEqual([runs('hops', 'keg', { days: 112 }), runs('hops', 'keg', { days: 112, mornings: true })], [79, 56]);
});

test('morning refills: gold per machine day and the split use the longer run', () => {
  // Starfruit 750g: Wine 2,250g adds 1,500g; Jelly 1,550g adds 800g.
  const [wine, jelly] = ['keg', 'preserves-jar'].map((m) => run('starfruit', { mornings: true }).find((o) => o.machine === m));
  assert.equal(wine.cycleDays, 7);
  assert.equal(jelly.cycleDays, 3);
  assert.ok(Math.abs(wine.gainPerMachineDay - 1500 / 7) < 1e-9);
  assert.ok(Math.abs(jelly.gainPerMachineDay - 800 / 3) < 1e-9);
  assert.equal(wine.days, 6.25, 'the processing time itself does not change');
  // 100 Starfruit, 10 Kegs, 5 Jars, 28 days: 40 Wine, 5 x 9 = 45 Jelly (55 without the box), 15 raw.
  const o = { items: 100, counts: { keg: 10, 'preserves-jar': 5 } };
  const r = allocate(crop('starfruit'), machines, { ...o, days: 28, mornings: true });
  assert.deepEqual(r.plan.map((p) => p.items), [40, 45, 15]);
  assert.equal(r.total, 40 * 2250 + 45 * 1550 + 15 * 750);
  assert.equal(allocate(crop('starfruit'), machines, { ...o, days: 28 }).total, 40 * 2250 + 55 * 1550 + 5 * 750);
});

test('morning refills: a run of exactly whole days is not rounded up', () => {
  assert.equal(runMinutes(1600, 1600, true), 1600);
  assert.equal(runMinutes(4800, 1600, true), 4800);
  assert.equal(runMinutes(1601, 1600, true), 3200);
  assert.equal(runMinutes(10000), 10000);
  assert.equal(runsIn(28, runMinutes(10000, 1600, true)), 4);
});
