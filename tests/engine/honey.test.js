// Honey: expected values typed in from the wiki's Honey, Bee House and flower pages, and seasons
// counted by hand on a calendar.
import test from 'node:test';
import assert from 'node:assert/strict';
import { json } from './helpers.js';
import { honeyPrice, honeySeason, meadPrice, rankHoney } from '../../assets/js/engine/honey.js';

const honey = json('data/honey.json');
const { crops } = json('data/crops.json');
const crop = (id) => crops.find((c) => c.id === id);

// wiki Honey page: price, price with Artisan
const WIKI = { tulip: [160, 224], 'blue-jazz': [200, 280], sunflower: [260, 364], 'summer-spangle': [280, 392], poppy: [380, 532], 'fairy-rose': [680, 952] };

test('honey prices match the wiki table', () => {
  assert.deepEqual(honey.flowers.map((f) => f.crop).sort(), Object.keys(WIKI).sort());
  for (const [id, [plain, artisan]] of Object.entries(WIKI)) {
    assert.equal(honeyPrice(honey, id), plain, id);
    assert.equal(honeyPrice(honey, id, { artisan: true }), artisan, id);
  }
  assert.equal(honeyPrice(honey, null), 100);
  assert.equal(honeyPrice(honey, null, { artisan: true }), 140);
  assert.equal(meadPrice(honey), 300);
  assert.equal(meadPrice(honey, { artisan: true }), 420);
});

test('Fairy Rose from day 1: blooms on 13, so 2 wild and 4 flower honeys', () => {
  const r = honeySeason(honey, crop('fairy-rose'), { firstReady: 5, plantDay: 1, houses: 1 });
  assert.deepEqual(r.days.map((d) => d.day), [5, 9, 13, 17, 21, 25]);
  assert.equal(r.perHouse, 2 * 100 + 4 * 680);
  assert.equal(r.waits, false);
});

test('Blue Jazz: leaving the first honey until the bloom on day 8 gives 6 flower honeys, 1,200g against 1,100g', () => {
  const r = honeySeason(honey, crop('blue-jazz'), { firstReady: 5, plantDay: 1, houses: 10 });
  assert.deepEqual(r.days, [8, 12, 16, 20, 24, 28].map((day) => ({ day, flower: true })));
  assert.equal(r.perHouse, 1200);
  assert.equal(r.perHouseAlways, 1100);
  assert.equal(r.total, 12000 - 30); // one Jazz Seeds, 30g at Pierre's
});

test('one flower for up to 60 Bee Houses', () => {
  assert.equal(honeySeason(honey, crop('poppy'), { houses: 60 }).flowersNeeded, 1);
  assert.equal(honeySeason(honey, crop('poppy'), { houses: 61 }).flowersNeeded, 2);
});

test('a flower that blooms too late changes nothing and wild honey comes first', () => {
  const rows = rankHoney(honey, crops, 'fall', { firstReady: 5, plantDay: 17, houses: 5 });
  const rose = rows.find((r) => r.crop && r.crop.id === 'fairy-rose');
  assert.equal(rose.inTime, false);
  assert.equal(rose.perHouse, 600);
  assert.ok(rows.findIndex((r) => !r.crop) < rows.indexOf(rose));
});

test('Mead lifts cheap honey to 300g but leaves Fairy Rose Honey as it is', () => {
  const r = honeySeason(honey, crop('fairy-rose'), { firstReady: 5, mead: true });
  assert.equal(r.perHouse, 2 * 300 + 4 * 680);
  assert.equal(rankHoney(honey, crops, 'spring', { mead: true })[0].crop, null);
});

test('best flower by season: Blue Jazz, Poppy, Fairy Rose', () => {
  assert.deepEqual(['spring', 'summer', 'fall'].map((s) => rankHoney(honey, crops, s, { houses: 10 })[0].crop.id), ['blue-jazz', 'poppy', 'fairy-rose']);
});
