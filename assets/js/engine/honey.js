// Honey: what a Bee House earns in one season with each flower.
//
// A Bee House fills in 4 nights and only starts again once it is emptied. The kind of honey is set
// on the day you collect it, by a flower in bloom in range, so honey that is ready early can wait
// for the flower. Rules and prices come from data/honey.json.

const DAYS = 28;

/** Sell price of one honey: a flower's id, or null for Wild Honey. Artisan rounds down. */
export function honeyPrice(honey, flowerId, { artisan = false } = {}) {
  const f = flowerId ? honey.flowers.find((x) => x.crop === flowerId) : null;
  const base = f ? f.honey_price : honey.rules.wild_price.value;
  return artisan ? Math.floor(base * 1.4 + 1e-9) : base;
}

/** Mead sells for the same whatever honey went in. */
export function meadPrice(honey, { artisan = false } = {}) {
  return artisan ? Math.floor(honey.rules.mead_price.value * 1.4 + 1e-9) : honey.rules.mead_price.value;
}

/**
 * Collection days in one season. `wild` honeys are taken before the bloom, then the rest wait for
 * it if they are ready earlier.
 */
function collections(firstReady, nights, bloom, wild) {
  const out = [];
  let ready = firstReady;
  while (ready <= DAYS) {
    const day = out.length < wild ? ready : Math.max(ready, bloom);
    if (day > DAYS) break;
    out.push({ day, flower: day >= bloom });
    ready = day + nights;
  }
  return out;
}

/**
 * One flower (or none) over a season.
 * @param o { firstReady (first day honey can be collected, default 5), plantDay (default 1),
 *            houses, artisan, mead (put honey worth less than Mead in a Keg) }
 */
export function honeySeason(honey, crop, o = {}) {
  const nights = honey.rules.nights.value;
  const firstReady = o.firstReady ?? 1 + nights;
  const houses = Math.max(1, Math.floor(o.houses || 1));
  const bloom = crop ? (o.plantDay ?? 1) + crop.growth_days : Infinity;
  const worth = (id) => {
    const raw = honeyPrice(honey, id, o);
    return o.mead ? Math.max(raw, meadPrice(honey, o)) : raw;
  };
  const prices = { flower: crop ? worth(crop.id) : 0, wild: worth(null) };
  const goldOf = (days) => days.reduce((n, d) => n + (d.flower ? prices.flower : prices.wild), 0);
  // Always emptying a Bee House when it is ready, against leaving honey in until the flower blooms.
  const always = collections(firstReady, nights, bloom, Infinity).map((d) => ({ ...d, flower: d.day >= bloom }));
  let best = always;
  if (crop && bloom <= DAYS) {
    for (let wild = 0; wild <= always.length; wild++) {
      const days = collections(firstReady, nights, bloom, wild);
      if (goldOf(days) > goldOf(best)) best = days;
    }
  }
  // One flower serves every Bee House within 5 tiles: 60 tiles around it.
  const flowersNeeded = crop ? Math.ceil(houses / honey.rules.range_tiles.value) : 0;
  const seed = crop ? seedOf(crop) : null;
  const seedCost = crop && seed ? flowersNeeded * seed.price : 0;
  return {
    crop,
    bloom: crop ? bloom : null,
    inTime: !crop || (bloom <= DAYS && best.some((d) => d.flower)),
    days: best,
    waits: goldOf(best) > goldOf(always),
    prices,
    flowersNeeded,
    seed,
    seedCost,
    perHouse: goldOf(best),
    perHouseAlways: goldOf(always),
    total: goldOf(best) * houses - seedCost,
  };
}

/** Cheapest everyday shop for the flower's seeds. */
function seedOf(crop) {
  const shops = ['pierre', 'jojamart'].filter((k) => crop.seed_prices[k] > 0).sort((a, b) => crop.seed_prices[a] - crop.seed_prices[b]);
  return shops.length ? { source: shops[0], price: crop.seed_prices[shops[0]] } : null;
}

/** Every flower of the season and Wild Honey, best first. */
export function rankHoney(honey, crops, season, o = {}) {
  const flowers = honey.flowers.map((f) => crops.find((c) => c.id === f.crop)).filter((c) => c && c.seasons.some((s) => s.toLowerCase() === season));
  return [null, ...flowers].map((c) => honeySeason(honey, c, o)).sort((a, b) => b.total - a.total);
}
