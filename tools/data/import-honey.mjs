#!/usr/bin/env node
// Builds data/honey.json: how often a Bee House gives honey, where it works, how flowers change the
// price, and what Mead sells for. Every rule is paired with the wiki sentence that states it, and
// the import fails if that sentence is gone. The price of each flower's honey must agree on the
// Honey page, the Bee House page and the wiki's formula with the flower prices in data/crops.json.
//
//   node tools/data/import-honey.mjs
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { fetchRendered } from './wiki.mjs';
import { text } from './import-buildings.mjs';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const GAME_VERSION = '1.6.15';
const failures = [];
const ref = (p) => ({ title: p.title, url: p.url, revid: p.revid });
const num = (s) => Number(s.replace(/,/g, ''));

/** The first match of re on the page's text as { value, evidence, sources }, or a failure. */
function rule(p, re, value = (m) => num(m[1])) {
  const m = text(p.html).match(re);
  if (!m) {
    failures.push(`${p.title}: evidence not found ${re}`);
    return null;
  }
  return { value: value(m), evidence: m[0].trim(), sources: [ref(p)] };
}

const honey = await fetchRendered('Honey');
const bee = await fetchRendered('Bee House');
const mead = await fetchRendered('Mead');
const { crops } = JSON.parse(readFileSync(join(ROOT, 'data', 'crops.json'), 'utf8'));

const rules = {
  nights: rule(bee, /place a Bee House on the farm during any season but winter, and wait (\d+) nights/),
  no_winter: rule(honey, /produced by the Bee House every 4 days in every season other than Winter in the valley, and in every season on Ginger Island/, () => true),
  not_indoors: rule(bee, /Bee houses can be placed indoors .{0,40}but will not produce honey there/, () => true),
  range: rule(bee, /within (\d+) tiles in any cardinal direction of a blooming flower \(for a total area of 60, excluding the tile the Bee House is placed on\)/),
  range_tiles: rule(bee, /for a total area of (\d+), excluding the tile the Bee House is placed on/),
  closest_flower: rule(bee, /When there is more than one type of flower within range, the closest flower takes priority/, () => true),
  type_at_harvest: rule(honey, /The honey type is determined when harvested, rather than when it becomes ready/, () => true),
  flower_kept: rule(honey, /Flowers are not consumed when a hive produces honey, and multiple hives can make honey from the same flower/, () => true),
  flower_factor: rule(honey, /base honey sell price \+ \(base flower sell price \S+ (\d+)\)/),
  wild_price: rule(honey, /N\/A \(Wild Honey\) Spring Summer Fall N\/A (\d+)g/),
  mead_price: rule(mead, /The sell price of Mead is (\d+)g/),
  mead_hours: rule(mead, /made from placing Honey inside a Keg , taking (\d+) hours/),
};

const flowers = [];
const honeyText = text(honey.html);
const beeText = text(bee.html);
for (const c of crops.filter((x) => x.category === 'flower' && x.verification_status === 'cross-checked')) {
  const a = honeyText.match(new RegExp(`${c.name} (?:Spring |Summer |Fall )+${c.growth_days} Days (\\d+)g (\\d+)g`));
  const b = beeText.match(new RegExp(`${c.name} (\\d+)g`));
  if (!a || !b) {
    failures.push(`${c.name}: no honey price on the Honey or Bee House page`);
    continue;
  }
  const formula = rules.wild_price && rules.flower_factor ? rules.wild_price.value + rules.flower_factor.value * c.base_price : null;
  if (num(a[1]) !== num(b[1]) || num(a[1]) !== formula) failures.push(`${c.name}: honey ${a[1]}g on Honey, ${b[1]}g on Bee House, ${formula}g by the formula`);
  flowers.push({ crop: c.id, name: c.name, honey_price: num(a[1]), artisan_price: num(a[2]), sources: [ref(honey), ref(bee)], verification_status: 'cross-checked' });
}
if (flowers.length < 6) failures.push(`only ${flowers.length} flowers found`);

if (failures.length) {
  console.error('Honey import failed:\n  ' + failures.join('\n  '));
  process.exit(1);
}
const today = new Date().toISOString().slice(0, 10);
const out = {
  schema: 'stardew-tools/honey@1',
  game_version: GAME_VERSION,
  generated: today,
  last_verified: today,
  source: 'Stardew Valley Wiki (CC BY-NC-SA 3.0)',
  sources: [honey, bee, mead].map(ref),
  rules,
  flowers,
};
writeFileSync(join(ROOT, 'data', 'honey.json'), JSON.stringify(out, null, 1) + '\n');
console.log(`honey.json: ${flowers.length} flowers, ${Object.keys(rules).length} rules`);
