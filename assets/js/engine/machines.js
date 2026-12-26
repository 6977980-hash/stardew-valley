// Keg vs Preserves Jar: how to split a stock of one crop between the machines you own.
//
// Each machine runs back to back for the days you give it; one run takes `minutes` (1,600 game
// minutes per day, as the wiki states). Items are identical, so the best split is greedy: fill
// the machine with the higher gain over selling raw first, then the other, sell the rest raw.

import { productsFor } from './processing.js';
import { cropSellPrice } from './price.js';

/** Whole runs a machine finishes in `days`. */
export function runsIn(days, minutes, minutesPerDay = 1600) {
  return Math.max(0, Math.floor((days * minutesPerDay) / minutes + 1e-9));
}

/**
 * Game minutes one run really takes. `mornings`: the player refills the machines once each
 * morning, so a run also waits for the next morning: 2,250 minutes (Pale Ale) becomes two days.
 */
export function runMinutes(minutes, minutesPerDay = 1600, mornings = false) {
  return mornings ? Math.ceil(minutes / minutesPerDay - 1e-9) * minutesPerDay : minutes;
}

/**
 * @param crop
 * @param machinesData data/machines.json
 * @param o { items, counts: { keg, 'preserves-jar' }, days, artisan, tiller, rawQuality,
 *            mornings (refill once each morning; default: the moment a run ends) }
 * @returns { rawPrice, options:[...], plan:[...], total, allRaw, extra }
 */
export function allocate(crop, machinesData, o) {
  const items = Math.max(0, Math.floor(o.items || 0));
  const rawPrice = cropSellPrice(crop, o.rawQuality || 'regular', { tiller: !!o.tiller });
  const products = productsFor(crop, machinesData, { artisan: !!o.artisan });

  // One product per machine: the one with the best gain per input item.
  const byMachine = new Map();
  for (const p of products) {
    const gainPerItem = p.price / p.inputCount - rawPrice;
    const cur = byMachine.get(p.machine);
    if (!cur || gainPerItem > cur.gainPerItem) byMachine.set(p.machine, { ...p, gainPerItem });
  }
  const options = [...byMachine.values()].map((p) => {
    const count = Math.max(0, Math.floor((o.counts || {})[p.machine] || 0));
    const cycle = runMinutes(p.minutes, machinesData.minutes_per_day, !!o.mornings);
    const runs = runsIn(o.days ?? 28, cycle, machinesData.minutes_per_day);
    return {
      ...p,
      count,
      runsPerMachine: runs,
      cycleDays: cycle / machinesData.minutes_per_day,
      capacityItems: count * runs * p.inputCount,
      // Extra gold one machine earns per day over selling raw, refilled as early as `mornings` allows.
      gainPerMachineDay: ((p.price - p.inputCount * rawPrice) * machinesData.minutes_per_day) / cycle,
    };
  });

  let left = items;
  const plan = [];
  for (const opt of [...options].sort((a, b) => b.gainPerItem - a.gainPerItem)) {
    if (opt.gainPerItem <= 0 || !opt.capacityItems || left < opt.inputCount) continue;
    const used = Math.min(left - (left % opt.inputCount), opt.capacityItems);
    const outputs = used / opt.inputCount;
    plan.push({ machine: opt.machine, machineName: opt.machineName, product: opt.product, productName: opt.productName, items: used, outputs, value: outputs * opt.price });
    left -= used;
  }
  if (left > 0) plan.push({ machine: null, machineName: null, product: 'raw', productName: crop.name, items: left, outputs: left, value: left * rawPrice });

  const total = plan.reduce((s, p) => s + p.value, 0);
  const allRaw = items * rawPrice;
  return { rawPrice, options, plan, total, allRaw, extra: total - allRaw };
}

/**
 * Machines one tile keeps busy once it is producing steadily: items per harvest x machine time
 * per item, spread over the days between harvests (Ancient Fruit: 7, its regrow time; a replanted
 * crop: its growth time). The same definition is used on every page that says "to keep up".
 * @param crop    crop record
 * @param r       cropProfit() result for that crop (harvestDays, itemsPerHarvest)
 * @param product machine product ({ minutes, input: { count } })
 */
export function machinesToKeepUp(crop, r, product, minutesPerDay = 1600) {
  if (!product || !r.harvestDays.length) return 0;
  const d = r.harvestDays;
  const gap = d.length > 1 ? (d[d.length - 1] - d[0]) / (d.length - 1) : crop.regrow_days || crop.growth_days;
  return (r.itemsPerHarvest * product.minutes) / (product.input?.count || 1) / minutesPerDay / gap;
}
