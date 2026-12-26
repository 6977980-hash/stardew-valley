// Last day to plant: counted by hand as 28 minus the wiki's growth days, over the crop's seasons.
import test from 'node:test';
import assert from 'node:assert/strict';
import { json } from './helpers.js';

const { crops } = json('data/entities.json');
const last = (id, i = 0) => {
  const d = crops[id].deadline.dates[i];
  return `${d.season} ${d.day}`;
};

test('last day to plant for one harvest, no fertilizer', () => {
  // Growth days: Parsnip 4, Potato 6, Cauliflower 12, Melon 12, Starfruit 13, Blueberry 13,
  // Pumpkin 13, Cranberries 7, Corn 14 (Summer and Fall), Ancient Fruit 28 (Spring to Fall).
  const want = { parsnip: 'spring 24', potato: 'spring 22', cauliflower: 'spring 16', melon: 'summer 16', starfruit: 'summer 15', blueberry: 'summer 15', pumpkin: 'fall 15', cranberries: 'fall 21', corn: 'fall 14', 'ancient-fruit': 'summer 28' };
  for (const [id, day] of Object.entries(want)) assert.equal(last(id), day, id);
});

test('Speed-Gro moves the day: Pumpkin grows in 11, 9 and 8 days', () => {
  assert.deepEqual([1, 2, 3].map((i) => last('pumpkin', i)), ['fall 17', 'fall 19', 'fall 20']);
});

test('the last day that pays can be earlier than the last harvest', () => {
  // Cranberries: 240g seed, 2 a harvest at 75g (about 151g with quality and extras): one harvest
  // loses, two pay. The second harvest comes 5 days after the first, so plant by 28 - 7 - 5 = 16.
  assert.deepEqual(crops.cranberries.deadline.paying, { season: 'fall', day: 16 });
  assert.ok(crops.cranberries.deadline.last_profit < 0);
  // Pumpkin: 320g for a 100g seed always pays.
  assert.deepEqual(crops.pumpkin.deadline.paying, { season: 'fall', day: 15 });
  // No shop sells Ancient Seeds, so there is no price to earn back.
  assert.equal(crops['ancient-fruit'].deadline.paying, null);
});

test('greenhouse-only crops have no outdoor deadline', () => assert.equal(crops['cactus-fruit'].deadline, null));
