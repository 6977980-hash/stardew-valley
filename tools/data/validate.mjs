#!/usr/bin/env node
// Validates data/*.json: required fields, ID uniqueness, number ranges, sources and
// cross-references. Exits non-zero with a list of problems. Run by `npm test`.
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const load = (f) => JSON.parse(readFileSync(join(ROOT, 'data', f), 'utf8'));

export function validate({ crops, fertilizers, machines, professions, seasons, greenhouse, fishponds, animals, skills, crafting, gifts, bundles, casks, dehydrator, buildings, fruittrees, yearone, gingerisland, fish, honey }) {
  const errors = [];
  const err = (where, msg) => errors.push(`${where}: ${msg}`);
  const isInt = (n, min = 0) => Number.isInteger(n) && n >= min;
  const seasonNames = new Set(seasons.seasons);

  const checkSources = (where, sources) => {
    if (!Array.isArray(sources) || !sources.length) return err(where, 'no sources');
    for (const s of sources) {
      if (!/^https:\/\/stardewvalleywiki\.com\//.test(s.url || '')) err(where, `source url invalid: ${s.url}`);
      if (!isInt(s.revid, 1)) err(where, `source ${s.title} has no revision id`);
    }
  };

  for (const [file, d] of Object.entries({ crops, fertilizers, machines, professions, seasons, greenhouse, fishponds, animals, skills, crafting, gifts, bundles, casks, dehydrator, buildings, fruittrees, yearone, gingerisland, fish, honey }).filter(([, d]) => d)) {
    if (!/^stardew-tools\/\w+@\d+$/.test(d.schema || '')) err(file, 'missing schema tag');
    if (!/^\d+\.\d+(\.\d+)?$/.test(d.game_version || '')) err(file, 'missing game_version');
  }
  if (seasons.days_per_season !== 28 || seasons.seasons.length !== 4) err('seasons', 'expected 4 seasons of 28 days');
  checkSources('seasons', seasons.sources);

  const ids = new Set();
  for (const c of crops.crops) {
    const w = `crop ${c.id || c.name}`;
    if (!/^[a-z0-9-]+$/.test(c.id || '')) err(w, 'invalid id');
    if (ids.has(c.id)) err(w, 'duplicate id');
    ids.add(c.id);
    if (!c.name) err(w, 'missing name');
    if (!['fruit', 'vegetable', 'flower', 'other'].includes(c.category)) err(w, `invalid category ${c.category}`);
    if (!c.seasons.length || c.seasons.some((s) => !seasonNames.has(s.toLowerCase()))) err(w, `invalid seasons ${c.seasons}`);
    if (!c.phase_days.length || c.phase_days.some((d) => !isInt(d, 1))) err(w, 'invalid phase_days');
    if (c.phase_days.reduce((s, d) => s + d, 0) !== c.growth_days) err(w, 'phase_days do not add up to growth_days');
    if (c.regrow_days !== null && !isInt(c.regrow_days, 1)) err(w, 'invalid regrow_days');
    if (!isInt(c.base_price, 1)) err(w, 'invalid base_price');
    const y = c.yield || {};
    if (!isInt(y.min, 1) || !isInt(y.max, y.min) || !(y.extra_chance >= 0 && y.extra_chance < 1) || !(y.max_per_level >= 0)) err(w, 'invalid yield');
    for (const [k, v] of Object.entries(c.seed_prices || {})) if (!isInt(v, 0)) err(w, `invalid seed price ${k}`);
    if (!['cross-checked', 'needs-verification'].includes(c.verification_status)) err(w, 'invalid verification_status');
    if (c.verification_status === 'cross-checked' && c.problems.length) err(w, 'marked cross-checked but has problems');
    if (!/^\d{4}-\d{2}-\d{2}$/.test(c.last_verified || '')) err(w, 'missing last_verified');
    if (c.game_version !== crops.game_version) err(w, 'game_version differs from file');
    checkSources(w, c.sources);
    if ((c.sources || []).length < 2) err(w, 'needs at least two sources');
  }

  const fertIds = new Set();
  for (const f of fertilizers.fertilizers) {
    const w = `fertilizer ${f.id}`;
    if (fertIds.has(f.id)) err(w, 'duplicate id');
    fertIds.add(f.id);
    if (f.kind === 'quality' && ![1, 2, 3].includes(f.quality_level)) err(w, 'invalid quality_level');
    if (f.kind === 'speed' && !(f.speed > 0 && f.speed < 1)) err(w, 'invalid speed');
    if (!['quality', 'speed'].includes(f.kind)) err(w, 'invalid kind');
    checkSources(w, f.sources);
  }

  const profIds = new Set(professions.professions.map((p) => p.id));
  for (const p of professions.professions) {
    if (p.requires && !profIds.has(p.requires)) err(`profession ${p.id}`, `requires unknown ${p.requires}`);
    checkSources(`profession ${p.id}`, p.sources);
  }

  if (machines.minutes_per_day !== 1600) err('machines', 'minutes_per_day should be 1600');
  const productIds = new Set();
  for (const m of machines.machines) {
    checkSources(`machine ${m.id}`, m.sources);
    for (const p of m.products) {
      const w = `product ${m.id}/${p.id}`;
      if (productIds.has(p.id)) err(w, 'duplicate product id');
      productIds.add(p.id);
      if (p.input.item && !ids.has(p.input.item)) err(w, `input item ${p.input.item} is not a crop`);
      if (p.input.category && !['fruit', 'vegetable'].includes(p.input.category)) err(w, 'invalid input category');
      if (!isInt(p.input.count, 1)) err(w, 'invalid input count');
      if (!isInt(p.minutes, 1)) err(w, 'invalid minutes');
      const pr = p.price;
      if (!(pr.fixed > 0 || (pr.multiplier > 0 && pr.add >= 0))) err(w, 'invalid price rule');
      checkSources(w, p.sources);
    }
  }
  if (greenhouse.width !== 12 || greenhouse.height !== 10) err('greenhouse', 'expected a 12 x 10 soil area');
  checkSources('greenhouse', greenhouse.sources);
  for (const s of greenhouse.sprinklers) {
    checkSources(`sprinkler ${s.id}`, s.sources);
    for (const [x, y] of s.positions) {
      if (!(x >= -1 && x <= greenhouse.width && y >= -1 && y <= greenhouse.height)) err(`sprinkler ${s.id}`, `position ${x},${y} outside soil and border`);
    }
  }

  if (fishponds) {
    const ids = new Set();
    for (const f of fishponds.fish) {
      const where = `fish ${f.id}`;
      if (ids.has(f.id)) err(where, 'duplicate id');
      ids.add(f.id);
      checkSources(where, f.sources);
      if (!isInt(f.base_price, 1)) err(where, 'base price');
      if (!isInt(f.max_population, 1) || f.max_population > 10) err(where, 'max population');
      if (f.roe && !isInt(f.roe.price, 1)) err(where, 'roe price');
      if (!f.produce.length) err(where, 'no produce rows');
      for (const r of f.produce) {
        if (!(r.share > 0 && r.share <= 1)) err(where, `share of ${r.item}`);
        if (!(r.population.min >= 1 && r.population.max <= f.max_population && r.population.min <= r.population.max)) err(where, `population range of ${r.item}`);
        if (!(r.quantity.min >= 1 && r.quantity.max >= r.quantity.min)) err(where, `quantity of ${r.item}`);
      }
    }
    if (fishponds.fish.length < 60) err('fishponds', `only ${fishponds.fish.length} fish`);
  }
  if (animals) {
    const productIds = new Set(animals.products.map((p) => p.id));
    for (const a of animals.animals) {
      const where = `animal ${a.id}`;
      checkSources(where, a.sources);
      if (a.purchase_price != null && !isInt(a.purchase_price, 1)) err(where, 'purchase price');
      if (!productIds.has(a.products.regular)) err(where, `unknown product ${a.products.regular}`);
      if (a.products.large && !productIds.has(a.products.large)) err(where, `unknown product ${a.products.large}`);
      if (a.produce.mode === 'building' && !isInt(a.produce.frequency_days, 1)) err(where, 'produce frequency');
    }
    for (const p of [...animals.products, ...animals.artisan.goods]) {
      checkSources(`product ${p.id}`, p.sources);
      if (!isInt(p.base_price, 1)) err(`product ${p.id}`, 'base price');
    }
    const goods = new Set(animals.artisan.goods.map((g) => g.id));
    for (const m of animals.artisan.machines) for (const r of m.recipes) {
      if (!productIds.has(r.input)) err(`machine ${m.id}`, `unknown input ${r.input}`);
      if (!goods.has(r.output)) err(`machine ${m.id}`, `unknown output ${r.output}`);
    }
  }
  if (skills) {
    const t = skills.levels.thresholds.map((x) => x.total);
    if (t.length !== 10 || t[9] !== 15000 || t.some((n, i) => i && n <= t[i - 1])) err('skills', 'level thresholds must be 10 rising numbers ending at 15000');
    const cropIds = new Set(crops.crops.map((c) => c.id));
    for (const c of skills.farming.crops) {
      if (!isInt(c.xp, 1)) err('skills', `${c.id}: bad xp`);
      if (!cropIds.has(c.id)) err('skills', `${c.id}: not in crops.json`);
    }
    const fishIds = new Set();
    for (const f of skills.fishing.fish) {
      if (fishIds.has(f.id)) err('skills', `${f.id}: duplicate fish`);
      fishIds.add(f.id);
      if (!isInt(f.difficulty, 1) || !isInt(f.base_xp, 1)) err('skills', `${f.id}: bad difficulty or xp`);
    }
  }
  if (casks) {
    for (const it of casks.aging.items) {
      const d = it.total_days;
      if (!(d.silver > 0 && d.gold > d.silver && d.iridium > d.gold)) err('casks', `${it.id}: days must rise silver < gold < iridium`);
      if (it.base_price == null && !it.price_formula) err('casks', `${it.id}: no price`);
    }
    const m = casks.quality_multipliers;
    if (!(m.silver === 1.25 && m.gold === 1.5 && m.iridium === 2)) err('casks', 'quality multipliers changed');
    if (!casks.cellar.casks.some((f) => f.id === 'max-casks') || !casks.obtain.recipe_ingredients.length) err('casks', 'cellar facts missing');
  }
  if (dehydrator) {
    const ids = dehydrator.machines.flatMap((m) => m.products.map((p) => p.id));
    for (const id of ['dried-fruit', 'dried-mushrooms', 'raisins', 'smoked-fish']) if (!ids.includes(id)) err('dehydrator', `missing ${id}`);
    for (const row of dehydrator.fruit_examples.table) if (!(row.artisan_price >= row.price)) err('dehydrator', `${row.fruit}: artisan price below plain`);
  }
  if (crafting) {
    const ids = new Set(crafting.recipes.map((r) => r.id));
    if (ids.size !== crafting.recipes.length) err('crafting', 'duplicate recipe ids');
    const makers = new Set([...ids, ...crafting.conversions.map((c) => c.id)]);
    for (const r of crafting.recipes) {
      if (!r.ingredients.length || !isInt(r.yield, 1)) err('crafting', `${r.id}: no ingredients or bad yield`);
      for (const i of [...r.ingredients, ...((r.alt_ingredients || {}).ingredients || [])]) {
        if (!isInt(i.qty, 1)) err('crafting', `${r.id}: ${i.id} bad qty`);
        if (!i.raw && !makers.has(i.via)) err('crafting', `${r.id}: ${i.id} has no maker (${i.via})`);
      }
    }
    for (const c of crafting.conversions) if (!c.inputs.length || !isInt(c.yield, 1)) err('crafting', `${c.id}: bad conversion`);
    for (const p of crafting.shop_prices) if (!isInt(p.price, 1)) err('crafting', `${p.id}: bad shop price`);
  }
  if (gifts) {
    const known = new Set(gifts.items.map((i) => i.id));
    const levels = ['love', 'like', 'neutral', 'dislike', 'hate'];
    for (const v of gifts.villagers) {
      if (!seasonNames.has(v.birthday.season) || !isInt(v.birthday.day, 1) || v.birthday.day > 28) err('gifts', `${v.id}: bad birthday`);
      for (const l of levels) {
        if (!v.tastes[l]) err('gifts', `${v.id}: no ${l} list`);
        else for (const id of v.tastes[l].items) if (!known.has(id)) err('gifts', `${v.id}: ${l} item ${id} not in item list`);
      }
    }
    for (const l of levels) for (const id of gifts.universal[l].items) if (!known.has(id)) err('gifts', `universal ${l}: ${id} not in item list`);
    const names = new Set(gifts.villagers.map((v) => v.id));
    for (const e of gifts.universal.exceptions) if (!names.has(e.villager)) err('gifts', `exception for unknown villager ${e.villager}`);
    if (gifts.friendship.points.love !== 80 || gifts.friendship.points.like !== 45) err('gifts', 'friendship points changed');
  }
  if (bundles) {
    const rooms = new Set(bundles.rooms.map((r) => r.id));
    const known = new Set(bundles.items.map((i) => i.id));
    const ids = new Set();
    for (const b of bundles.bundles) {
      if (ids.has(b.id)) err('bundles', `${b.id}: duplicate`);
      ids.add(b.id);
      if (!rooms.has(b.room)) err('bundles', `${b.id}: unknown room ${b.room}`);
      if (!['standard', 'remixed'].includes(b.set)) err('bundles', `${b.id}: bad set`);
      if (b.items) {
        if (!isInt(b.slots, 1) || b.slots > b.items.length) err('bundles', `${b.id}: ${b.slots} slots for ${b.items.length} items`);
        for (const i of b.items) if (!known.has(i.id)) err('bundles', `${b.id}: ${i.id} not in item list`);
      } else if (!isInt(b.gold, 1)) err('bundles', `${b.id}: no items and no gold`);
    }
  }
  if (buildings) {
    const byId = new Map(buildings.buildings.map((b) => [b.id, b]));
    if (byId.size !== buildings.buildings.length) err('buildings', 'duplicate ids');
    for (const k of ['wood', 'stone']) {
      const m = buildings.materials[k];
      if (!m || !isInt(m.year1, 1) || !(m.year2 > m.year1)) err('buildings', `${k} price`);
    }
    checkSources('buildings materials', buildings.materials.sources);
    for (const f of ['coop', 'barn']) {
      const levels = buildings.buildings.filter((b) => b.family === f).sort((a, b) => a.level - b.level);
      if (levels.map((b) => b.level).join() !== '1,2,3') err('buildings', `${f}: expected levels 1-3`);
      let total = { gold: 0, wood: 0, stone: 0 };
      levels.forEach((b, i) => {
        const where = `building ${b.id}`;
        checkSources(where, b.sources);
        if (b.sources.length < 2 || b.verification_status !== 'cross-checked' || b.problems.length) err(where, 'needs two agreeing sources');
        if (!isInt(b.gold, 1) || !isInt(b.materials.wood, 1) || !isInt(b.materials.stone, 1)) err(where, 'cost');
        if (b.capacity !== 4 * b.level) err(where, `capacity ${b.capacity}`);
        if (i && (b.upgrades_from !== levels[i - 1].id || !(b.gold > levels[i - 1].gold))) err(where, 'upgrade chain');
        total = { gold: total.gold + b.gold, wood: total.wood + b.materials.wood, stone: total.stone + b.materials.stone };
        if (b.total.gold !== total.gold || b.total.wood !== total.wood || b.total.stone !== total.stone) err(where, 'running total');
        if (b.total.gold_year1 !== total.gold + total.wood * buildings.materials.wood.year1 + total.stone * buildings.materials.stone.year1) err(where, 'year 1 total');
      });
    }
    if (animals) {
      for (const a of animals.animals) {
        const b = buildings.buildings.find((x) => x.family === a.building && x.level === a.building_level);
        if (!b || b.name !== a.building_name || !b.adds_animals.includes(a.id)) err(`animal ${a.id}`, `building ${a.building_name} not in buildings.json`);
      }
    }
  }
  if (fruittrees) {
    const ids = new Set();
    for (const t of fruittrees.trees) {
      const where = `fruit tree ${t.id}`;
      if (ids.has(t.id)) err(where, 'duplicate id');
      ids.add(t.id);
      checkSources(where, t.sources);
      if (t.sources.length < 2 || t.verification_status !== 'cross-checked') err(where, 'needs two agreeing sources');
      if (!seasonNames.has(t.season)) err(where, `season ${t.season}`);
      if (t.category !== 'fruit' || !isInt(t.base_price, 1) || t.price_by_quality.regular !== t.base_price) err(where, 'base price');
      const q = ['regular', 'silver', 'gold', 'iridium'].map((k) => t.price_by_quality[k]);
      if (q.some((v, i) => !isInt(v, 1) || (i && v <= q[i - 1]))) err(where, 'quality prices');
      if (!isInt(t.days_to_mature, 1)) err(where, 'days to mature');
      if (!(isInt(t.sapling_prices.pierre, 1) || (t.sapling_prices.island_trader && isInt(t.sapling_prices.island_trader.qty, 1)))) err(where, 'no sapling price');
    }
    checkSources('fruittrees', fruittrees.sources);
    for (const [k, r] of Object.entries(fruittrees.rules)) if (!r.evidence) err('fruittrees', `rule ${k} has no evidence`);
  }
  if (yearone) {
    if (!isInt(yearone.start_gold.value, 1)) err('year-one', 'start gold');
    if (!isInt(yearone.egg_festival.day, 1) || yearone.egg_festival.day > 28) err('year-one', 'egg festival day');
    const ferts = new Set(fertilizers.fertilizers.map((f) => f.id));
    if (!yearone.fertilizer_sale || !yearone.fertilizer_sale.length) err('year-one', 'fertilizer sale dates');
    for (const x of yearone.fertilizer_sale || []) {
      if (!ferts.has(x.fertilizer) || !isInt(x.from_year, 1) || !x.evidence) err('year-one', `fertilizer sale ${x.fertilizer}`);
      checkSources(`year-one fertilizer ${x.fertilizer}`, x.sources);
    }
    for (const k of ['start_gold', 'start_seeds', 'egg_festival']) checkSources(`year-one ${k}`, yearone[k].sources);
  }
  if (honey) {
    for (const [k, r] of Object.entries(honey.rules)) {
      if (!r.evidence || r.value == null) err('honey', `rule ${k}`);
      checkSources(`honey ${k}`, r.sources);
    }
    for (const f of honey.flowers) {
      const c = crops.crops.find((x) => x.id === f.crop);
      if (!c || c.category !== 'flower') err('honey', `unknown flower ${f.crop}`);
      else if (f.honey_price !== honey.rules.wild_price.value + honey.rules.flower_factor.value * c.base_price) err('honey', `${f.crop} price`);
      if (f.sources.length < 2) err('honey', `${f.crop} needs two sources`);
    }
  }
  if (gingerisland) {
    const gi = gingerisland;
    const facts = [gi.getting_there.boat_repair, gi.getting_there.ticket, gi.walnuts.total, gi.walnuts.all_unlocks, ...Object.values(gi.farm), ...gi.walnuts.unlocks];
    for (const f of facts) {
      if (!f.evidence || !f.evidence.length) err('ginger-island', `fact without evidence: ${JSON.stringify(f).slice(0, 60)}`);
      checkSources('ginger-island', f.sources);
    }
    if (gi.walnuts.unlocks.reduce((s, u) => s + u.walnuts, 0) !== gi.walnuts.all_unlocks.value) err('ginger-island', 'walnut unlocks do not add up');
    for (const u of gi.walnuts.unlocks) if (!isInt(u.walnuts, 1)) err('ginger-island', `walnuts for ${u.id}`);
    if (!isInt(gi.getting_there.ticket.value, 1)) err('ginger-island', 'ticket');
    for (const t of gi.trader.trades) {
      if (!isInt(t.qty, 1) || t.sources.length < 2) err('ginger-island', `trade ${t.id} needs a quantity and two sources`);
      if (t.crop && !crops.crops.some((c) => c.id === t.crop)) err('ginger-island', `trade ${t.id}: unknown crop ${t.crop}`);
    }
    for (const r of gi.irrigated.crops) {
      if (r.phase_days.reduce((s, d) => s + d, 0) !== r.growth_days) err('ginger-island', `irrigated ${r.crop} stages`);
      const c = crops.crops.find((x) => x.id === r.crop);
      if (!c || r.growth_days >= c.growth_days) err('ginger-island', `irrigated ${r.crop} must be faster than dry growth`);
    }
    for (const id of gi.farm.outdoor_ok.value) if (!crops.crops.some((c) => c.id === id)) err('ginger-island', `outdoor_ok: unknown crop ${id}`);
  }
  if (fish) {
    const ids = new Set();
    for (const f of fish.fish) {
      const where = `fish ${f.id}`;
      if (ids.has(f.id)) err(where, 'duplicate id');
      ids.add(f.id);
      checkSources(where, f.sources);
      if (f.verification_status !== 'cross-checked' || f.sources.length < 2) err(where, 'needs two agreeing sources');
      if (!isInt(f.base_price, 1)) err(where, 'price');
      if (!f.seasons.length || f.seasons.some((s) => !seasonNames.has(s))) err(where, `seasons ${f.seasons}`);
      if (!['sun', 'rain', 'any'].includes(f.weather)) err(where, `weather ${f.weather}`);
      if (!f.time.length || f.time.some(([a, b]) => !(a >= 6 && b <= 26 && a < b))) err(where, `time ${JSON.stringify(f.time)}`);
      if (!f.locations.length) err(where, 'no location');
    }
    if (!fish.rules.magic_bait.evidence) err('fish', 'magic bait rule has no evidence');
  }
  return errors;
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const errors = validate({
    crops: load('crops.json'),
    fertilizers: load('fertilizers.json'),
    machines: load('machines.json'),
    professions: load('professions.json'),
    seasons: load('seasons.json'),
    greenhouse: load('greenhouse.json'),
    fishponds: load('fishponds.json'),
    animals: load('animals.json'),
    skills: load('skills.json'),
    crafting: load('crafting.json'),
    gifts: load('gifts.json'),
    bundles: load('bundles.json'),
    casks: load('casks.json'),
    dehydrator: load('dehydrator.json'),
    buildings: load('buildings.json'),
    fruittrees: load('fruittrees.json'),
    yearone: load('year-one.json'),
    gingerisland: load('ginger-island.json'),
    fish: load('fish.json'),
    honey: load('honey.json'),
  });
  if (errors.length) {
    console.error(`Data validation failed (${errors.length}):\n  ` + errors.join('\n  '));
    process.exit(1);
  }
  console.log('Data valid: crops, fertilizers, machines, professions, seasons, greenhouse, fishponds, animals, skills, crafting, gifts, bundles, casks, dehydrator, buildings, fruittrees, year-one, ginger-island, fish, honey');
}
