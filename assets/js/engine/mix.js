// Mixed crop plan: which crops to plant on which days, on limited tiles and limited gold.
//
// Every planting of a crop on a day is one unknown: how many tiles. Two rules hold on every day
// of the season: tiles in use never pass the tiles you have, and the gold spent so far never
// passes the gold you started with plus what earlier (and that day's) harvests sold for. The most
// profitable set of plantings under those rules is a linear program. Its answer can hold parts of
// a tile, so the plan is then fixed to whole tiles one day at a time, solving the rest again after
// each day. Crops are sold raw, and only what is sold by day 28 counts. Prices, harvest days and quality all come from cropProfit().

import { cropProfit } from './profit.js';
import { shopOffers } from './decision.js';

const EPS = 1e-7;
// How much profit a plan with fewer crops and planting days may give up to be easier to follow.
const SIMPLER = 0.98;
// Among equally good plans the earlier planting wins: a hundredth of a gold per tile and day.
const LATER = 0.01;
const ROUND_UP = [0.3, 0.05, 0.6, 1];

/**
 * Maximise c·x with A·x <= b and x >= 0, where every b >= 0 (so x = 0 is a valid start).
 * Plain tableau simplex: largest gain first, then Bland's rule if it stalls, which cannot cycle.
 * @returns { x, value }
 */
export function maximise(c, A, b) {
  const m = A.length;
  const n = c.length;
  const w = n + m + 1;
  const t = A.map((row, i) => {
    const r = new Float64Array(w);
    r.set(row);
    r[n + i] = 1;
    r[w - 1] = Math.max(0, b[i]);
    return r;
  });
  const z = new Float64Array(w);
  for (let j = 0; j < n; j++) z[j] = -c[j];
  const basis = A.map((_, i) => n + i);
  let stalled = 0;
  for (let step = 0; step < 5000; step++) {
    let col = -1;
    if (stalled < 50) {
      let low = -EPS;
      for (let j = 0; j < w - 1; j++) if (z[j] < low) [low, col] = [z[j], j];
    } else {
      col = z.subarray(0, w - 1).findIndex((v) => v < -EPS);
    }
    if (col < 0) break;
    let row = -1;
    let best = Infinity;
    for (let i = 0; i < m; i++) {
      if (t[i][col] <= EPS) continue;
      const ratio = t[i][w - 1] / t[i][col];
      if (ratio < best - EPS || (ratio < best + EPS && row >= 0 && basis[i] < basis[row])) [best, row] = [Math.min(best, ratio), i];
    }
    if (row < 0) throw new Error('unbounded plan');
    stalled = best < EPS ? stalled + 1 : 0;
    const p = t[row];
    const f = p[col];
    for (let j = 0; j < w; j++) p[j] /= f;
    for (const r of [...t, z]) {
      if (r === p || Math.abs(r[col]) < 1e-12) continue;
      const k = r[col];
      for (let j = 0; j < w; j++) r[j] -= k * p[j];
    }
    basis[row] = col;
  }
  const x = new Array(n).fill(0);
  basis.forEach((j, i) => {
    if (j < n) x[j] = t[i][w - 1];
  });
  return { x, value: z[w - 1] };
}

/**
 * Every planting worth considering: one crop on one day, for one tile.
 * `sales` are { day, gold }; the tile is busy from `day` until the day before `until`.
 */
export function plantings(crops, data, s) {
  const days = data.seasons.days_per_season;
  const { offers, fertilizerPrice } = shopOffers(crops, data, s);
  const list = [];
  for (const { crop, seed } of offers) {
    // Seeds that come back with the harvest (Sunflower) make one long planting, as in the ranking.
    const chain = !!crop.regrow_days || crop.returns_seeds >= 1;
    for (let day = s.today; day <= days; day++) {
      const r = cropProfit(crop, data, {
        plantSeason: s.season,
        plantDay: day,
        farmingLevel: s.farmingLevel ?? 0,
        fertilizer: s.fertilizer || null,
        fertilizerPrice,
        tiller: !!s.tiller,
        agriculturist: !!s.agriculturist,
        seedSource: seed.source,
      });
      if (!r.harvestDays.length) break;
      // A crop that lives on into the next season is counted to the end of this one.
      const harvests = (chain ? r.harvestDays : r.harvestDays.slice(0, 1)).filter((d) => d <= days);
      if (!harvests.length) break;
      const base = { crop, seed, day, sales: harvests.map((d) => ({ day: d, gold: r.perHarvest })), until: harvests[harvests.length - 1] };
      list.push({ ...base, cost: seed.price, free: false });
      if (s.freeSeeds && s.freeSeeds.crop === crop.id && s.freeSeeds.qty > 0) list.push({ ...base, cost: 0, free: true });
    }
  }
  return { list, fertilizerPrice: fertilizerPrice ?? 0 };
}

const soldBy = (p, day) => p.sales.reduce((n, x) => n + (x.day <= day ? x.gold : 0), 0);
const busyOn = (p, day) => p.day <= day && day < p.until;

/** The linear program for the days left, given what is already planted. */
function solve(list, s, days, state, later = LATER) {
  const vars = list.filter((p) => p.day >= state.day);
  const fertDays = s.fertilizer ? days - state.day + 1 : 0;
  const n = vars.length + fertDays;
  const c = [...vars.map((p) => soldBy(p, Infinity) - p.cost - later * p.day), ...new Array(fertDays).fill(-state.fertilizerPrice)];
  const A = [];
  const b = [];
  for (let day = state.day; day <= days; day++) {
    const busy = state.done.reduce((k, d) => k + (busyOn(d.p, day) ? d.tiles : 0), 0);
    const tileRow = vars.map((p) => (busyOn(p, day) ? 1 : 0));
    A.push([...tileRow, ...new Array(fertDays).fill(0)]);
    b.push(s.tiles - busy);
    if (s.fertilizer) {
      // Fertilizer stays in the soil, so a tile only needs it the first time it is planted.
      A.push([...tileRow, ...Array.from({ length: fertDays }, (_, i) => (state.day + i <= day ? -1 : 0))]);
      b.push(state.fertilized - busy);
    }
    if (s.budget != null) {
      const gold = s.budget - state.spent + state.done.reduce((k, d) => k + d.tiles * soldBy(d.p, day), 0);
      A.push([...vars.map((p) => (p.day <= day ? p.cost : 0) - soldBy(p, day)), ...Array.from({ length: fertDays }, (_, i) => (state.day + i <= day ? state.fertilizerPrice : 0))]);
      b.push(gold);
    }
  }
  if (vars.some((p) => p.free)) {
    A.push([...vars.map((p) => (p.free ? 1 : 0)), ...new Array(fertDays).fill(0)]);
    b.push(state.freeLeft);
  }
  const r = n ? maximise(c, A, b) : { x: [], value: 0 };
  return { vars, x: r.x, value: r.value };
}

/** Whole tiles, day by day. A part of a tile larger than `roundUp` gets a whole one if there is room and gold. */
function wholePlan(list, s, days, fertilizerPrice, roundUp) {
  const state = { day: s.today, done: [], spent: 0, fertilized: 0, fertilizerPrice, freeLeft: s.freeSeeds ? Math.floor(s.freeSeeds.qty) : 0 };
  for (; state.day <= days; state.day++) {
    const day = state.day;
    const { vars, x } = solve(list, s, days, state);
    const now = vars.map((p, i) => ({ p, want: x[i] })).filter((v) => v.p.day === day && v.want > 1e-4);
    // Room left today for one more tile of a planting.
    const plant = (v, tiles) => {
      const busy = state.done.reduce((k, d) => k + (busyOn(d.p, day) ? d.tiles : 0), 0);
      let k = Math.min(tiles, s.tiles - busy, v.p.free ? state.freeLeft : Infinity);
      const gold = s.budget == null ? Infinity : s.budget - state.spent + state.done.reduce((g, d) => g + d.tiles * soldBy(d.p, day), 0);
      const costOf = (n) => n * v.p.cost + Math.max(0, busy + n - state.fertilized) * (s.fertilizer ? fertilizerPrice : 0);
      while (k > 0 && costOf(k) > gold + EPS) k--;
      if (k <= 0) return 0;
      state.spent += costOf(k);
      if (s.fertilizer) state.fertilized = Math.max(state.fertilized, busy + k);
      if (v.p.free) state.freeLeft -= k;
      const same = state.done.find((d) => d.p === v.p);
      if (same) same.tiles += k;
      else state.done.push({ p: v.p, tiles: k });
      return k;
    };
    for (const v of now) v.want -= plant(v, Math.floor(v.want + 1e-4));
    for (const v of now.sort((a, b) => b.want - a.want)) if (v.want > roundUp) plant(v, 1);
  }
  return state.done;
}

/** Profit of whole-tile plantings, with the gold in hand after each day something happens. */
export function runPlan(done, s, fertilizerPrice = 0) {
  const days = [...new Set(done.flatMap((d) => [d.p.day, ...d.p.sales.map((x) => x.day)]))].sort((a, b) => a - b);
  let gold = s.budget ?? 0;
  let fertilized = 0;
  let sold = 0;
  let spent = 0;
  const timeline = days.map((day) => {
    const income = done.reduce((k, d) => k + d.tiles * d.p.sales.reduce((n, x) => n + (x.day === day ? x.gold : 0), 0), 0);
    const planted = done.filter((d) => d.p.day === day);
    const busy = done.reduce((k, d) => k + (busyOn(d.p, day) ? d.tiles : 0), 0);
    const newSoil = s.fertilizer ? Math.max(0, busy - fertilized) : 0;
    fertilized += newSoil;
    const cost = planted.reduce((k, d) => k + d.tiles * d.p.cost, 0) + newSoil * fertilizerPrice;
    gold += income - cost;
    sold += income;
    spent += cost;
    return { day, income, planted, busy, fertilized: newSoil, cost, gold };
  });
  return { timeline, total: sold - spent, spent, sold };
}

/**
 * @param s the What to Plant situation (see rankCrops): season (not the greenhouse), today, tiles,
 *          budget (null = no limit), farmingLevel, fertilizer, tiller, agriculturist, farmYear,
 *          desert, freeSeeds. Kegs and jars are not used: everything is sold raw.
 * @returns { total, limit, crops, timeline, done } or null when nothing can be planted. `limit` is
 *          what no plan under the same rules can pass.
 * @param o { simple: leave out crops and days that hardly matter, above: skip the work and return null
 *          when no plan can make more than this }
 */
export function mixedPlan(crops, data, situation, { simple = true, above = -Infinity } = {}) {
  const s = { ...situation, tiles: Math.max(1, Math.floor(situation.tiles || 1)), today: Math.max(1, situation.today || 1) };
  const days = data.seasons.days_per_season;
  const { list, fertilizerPrice } = plantings(crops, data, s);
  const start = { day: s.today, done: [], spent: 0, fertilized: 0, fertilizerPrice, freeLeft: s.freeSeeds ? Math.floor(s.freeSeeds.qty) : 0 };
  const limit = solve(list, s, days, start, 0).value;
  if (limit <= above) return null;
  const make = (use) => {
    // On a small farm one tile more or less today changes the whole season, so try each way of rounding.
    let top = null;
    for (const roundUp of ROUND_UP) {
      const done = wholePlan(use, s, days, fertilizerPrice, roundUp);
      const plan = { done, ...runPlan(done, s, fertilizerPrice) };
      if (!top || plan.total > top.total + EPS) top = plan;
    }
    return top;
  };
  let best = make(list);
  if (!best.done.length) return null;
  const floor = best.total * SIMPLER;
  const tilesBy = (plan, key) => {
    const by = new Map();
    for (const d of plan.done) by.set(d.p[key], (by.get(d.p[key]) || 0) + d.tiles);
    return [...by].sort((a, b) => a[1] - b[1]).map(([k]) => k);
  };
  if (!simple) return { ...best, limit, crops: tilesBy(best, 'crop').reverse() };
  // Leave out the crops, then the planting days, that matter least.
  let use = list;
  for (const key of ['crop', 'day']) {
    for (const value of tilesBy(best, key)) {
      const kept = new Set(tilesBy(best, key).filter((k) => k !== value));
      if (!kept.size) break;
      const fewer = use.filter((p) => kept.has(p[key]));
      const plan = make(fewer);
      if (plan.total >= floor) [best, use] = [plan, fewer];
    }
  }
  return { ...best, limit, crops: tilesBy(best, 'crop').reverse() };
}

/**
 * The best plan that uses one crop only, under the same rules as mixedPlan(), so the two totals
 * can be compared: raw sales, gold in hand every day, nothing counted after day 28.
 */
export function bestOneCrop(crops, data, situation) {
  let best = null;
  for (const crop of crops) {
    // A crop whose upper limit is no better than the best plan so far needs no plan of its own.
    const plan = mixedPlan([crop], data, situation, { simple: false, above: best ? best.total : -Infinity });
    if (plan && (!best || plan.total > best.total)) best = plan;
  }
  return best;
}
