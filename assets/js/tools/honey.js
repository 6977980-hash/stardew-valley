// Honey Profit Calculator: the best flower for your Bee Houses, and when to collect.
import { rankHoney, meadPrice } from '../engine/honey.js';
import { loadData, bindTool, esc, gold, num, plural } from './common.js';

const { honey, crops } = loadData();
const form = document.getElementById('honey-form');
const tool = form.closest('.tool');
const pick = tool.querySelector('[data-pick]');
const out = tool.querySelector('[data-results]');
const summary = tool.querySelector('[data-summary]');
const SHOP = { pierre: "Pierre's", jojamart: 'JojaMart' };
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
const nameOf = (r) => (r.crop ? r.crop.name : 'Wild Honey');
const honeyOf = (r) => (r.crop ? `${r.crop.name} Honey` : 'Wild Honey');
const list = (days) => days.map((d) => d.day).join(', ');

function render(v) {
  const opts = { firstReady: parseInt(v.first, 10) || 1, plantDay: parseInt(v.planted, 10) || 1, houses: parseInt(v.houses, 10) || 1, artisan: v.artisan, mead: v.mead };
  const rows = rankHoney(honey, crops, v.season, opts);
  const best = rows[0];
  const wild = rows.find((r) => !r.crop);
  const season = cap(v.season);
  const houses = plural(opts.houses, 'Bee House');

  if (best.crop) {
    summary.innerHTML = `Plant <strong>${esc(best.crop.name)}</strong> on ${season} ${opts.plantDay}: ${houses} make about <strong>${gold(best.total)}</strong> by ${season} 28, ${gold(best.total - wild.total)} more than without a flower.`;
  } else {
    const late = rows.some((r) => r.crop && !r.inTime);
    const why = v.mead ? 'Every honey is worth the same as Mead here, so a flower does not pay' : late ? 'no flower planted that late changes a honey you can still collect' : 'the seed costs more than the flower adds';
    summary.innerHTML = `No flower needed: ${houses} make about <strong>${gold(best.total)}</strong> by ${season} 28. ${esc(cap(why))}.`;
  }

  const wildDays = best.days.filter((d) => !d.flower);
  const flowerDays = best.days.filter((d) => d.flower);
  const mead = meadPrice(honey, opts);
  const toMead = (raw) => v.mead && raw === mead;
  const steps = [];
  if (best.crop) {
    steps.push(`Plant ${plural(best.flowersNeeded, best.crop.name, best.crop.name)} within ${honey.rules.range.value} tiles of the Bee Houses on ${season} ${opts.plantDay}${best.seed ? ` (${gold(best.seedCost)} at ${esc(SHOP[best.seed.source])})` : ''}. ${best.flowersNeeded > 1 ? 'They bloom' : 'It blooms'} on ${season} ${best.bloom}. Do not pick ${best.flowersNeeded > 1 ? 'them' : 'it'}.`);
    if (wildDays.length) steps.push(`Collect ${toMead(best.prices.wild) ? 'honey for Mead' : 'Wild Honey'} on ${season} ${list(wildDays)}: ${gold(best.prices.wild)} each.`);
    if (best.waits) steps.push(`<strong>${wildDays.length ? 'Then leave the next honey' : 'Leave the first honey'} inside until ${season} ${flowerDays[0].day}</strong>, when the flower is open. That makes ${gold((best.perHouse - best.perHouseAlways) * opts.houses)} more than emptying the Bee Houses as soon as they are ready.`);
    if (flowerDays.length) steps.push(`Collect ${esc(honeyOf(best))} on ${season} ${list(flowerDays)}: ${gold(best.prices.flower)} each.`);
  } else if (best.days.length) {
    steps.push(`Collect on ${season} ${list(best.days)}: ${gold(best.prices.wild)} each${toMead(best.prices.wild) ? ' as Mead' : ''}.`);
  }
  if (v.mead) steps.push(`One Keg can turn a honey into Mead every day, so ${plural(Math.ceil(opts.houses / honey.rules.nights.value), 'Keg')} keep${Math.ceil(opts.houses / honey.rules.nights.value) === 1 ? 's' : ''} up with ${houses}.`);
  pick.innerHTML = steps.length
    ? `<article class="pick"><h3>${best.crop ? esc(best.crop.name) : 'No flower'}</h3><p class="big">${gold(best.total)} <span class="cell-sub">${best.seedCost ? 'after seeds, ' : ''}${gold(best.perHouse)} per Bee House</span></p><ul>${steps.map((s) => `<li>${s}</li>`).join('')}</ul></article>`
    : '';

  out.innerHTML = `<table class="results-table">
    <caption>Every flower you can plant in ${season}, best first</caption>
    <thead><tr><th scope="col">Flower</th><th scope="col" class="num">Total</th><th scope="col" class="num">Each</th><th scope="col" class="num">Flower honeys</th><th scope="col" class="num col-hide-sm">Blooms</th></tr></thead>
    <tbody>${rows
      .map((r, i) => {
        const note = r.crop && !r.inTime ? '<span class="tag">blooms too late</span>' : '';
        const each = r.crop ? r.prices.flower : r.prices.wild;
        return `<tr${i === 0 ? ' class="is-best"' : ''}><th scope="row">${esc(nameOf(r))}${note}${r.seedCost ? `<span class="cell-sub">seeds ${gold(r.seedCost)}</span>` : ''}</th>
        <td class="num"><strong>${gold(r.total)}</strong></td><td class="num">${gold(each)}</td>
        <td class="num">${r.crop ? `${r.days.filter((d) => d.flower).length} of ${r.days.length}` : `0 of ${r.days.length}`}</td><td class="num col-hide-sm">${r.crop ? (r.bloom > 28 ? 'next season' : `Day ${num(r.bloom)}`) : '–'}</td></tr>`;
      })
      .join('')}</tbody></table>`;
}

bindTool({ form, storageKey: 'st:honey', render, assumes: (v) => ({ first: [cap(v.season), v.mead ? 'honey worth less than Mead goes into Kegs' : 'honey sold as it is'] }) });
