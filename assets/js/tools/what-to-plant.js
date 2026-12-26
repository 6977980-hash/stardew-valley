// What to Plant Today: one recommendation, the reasons, a shopping list and the full ranking.
import { rankCrops, reasons, planSteps } from '../engine/decision.js';
import { mixedPlan, bestOneCrop } from '../engine/mix.js';
import { loadData, bindTool, esc, gold, num, plural, stepsHtml } from './common.js';

const data = loadData();
const form = document.getElementById('what-to-plant-form');
const tool = form.closest('.tool');
const pick = tool.querySelector('[data-pick]');
const out = tool.querySelector('[data-results]');
const summary = tool.querySelector('[data-summary]');
const mixBox = tool.querySelector('[data-mix]');
const mixOut = tool.querySelector('[data-mix-out]');
const SHOP = { pierre: "Pierre's", jojamart: 'JojaMart', oasis: 'the Oasis' };
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
// The seeds Mayor Lewis gives every new farm (data/year-one.json start_seeds).
const start = data.yearOne && data.yearOne.start_seeds;
const desertField = form.querySelector('[data-desert]');
const freeField = form.querySelector('[data-free-seeds]');
// The free seeds only count on a Year 1 spring, when the box is ticked.
const freeSeedsFor = (v) => (start && v.free && v.farmyear === '1' && v.season === 'spring' ? { crop: start.crop, qty: start.qty } : null);

// The Oasis is always open from Year 2; in Year 1 it waits for this box.
const desertFor = (v) => v.farmyear === '1' && !!v.desert;

function render(v) {
  const greenhouse = v.season === 'greenhouse';
  const situation = {
    season: v.season,
    today: Math.min(28, Math.max(1, parseInt(v.today, 10) || 1)),
    tiles: Math.max(1, parseInt(v.tiles, 10) || 1),
    budget: v.budget === '' ? null : Math.max(0, parseInt(v.budget, 10) || 0),
    farmingLevel: parseInt(v.level, 10) || 0,
    fertilizer: v.fertilizer || null,
    kegs: parseInt(v.kegs, 10) || 0,
    jars: parseInt(v.jars, 10) || 0,
    tiller: v.tiller,
    artisan: v.artisan,
    agriculturist: v.agri,
    farmYear: v.farmyear === '1' ? 1 : 2,
    desert: desertFor(v),
    freeSeeds: freeSeedsFor(v),
  };
  let all = rankCrops(data.crops, data, situation);
  let ranked = all.filter((o) => !o.unaffordable);
  // Fertilizer can use up the gold (and the free seeds with it): see what the plan is without it.
  let fertNote = '';
  if (situation.fertilizer && situation.budget !== null && (!ranked.length || ranked[0].limitedByBudget)) {
    const plain = rankCrops(data.crops, data, { ...situation, fertilizer: null });
    const top = plain.find((o) => !o.unaffordable);
    const fertName = data.fertilizers.fertilizers.find((f) => f.id === situation.fertilizer).name;
    if (top && !ranked.length) {
      all = plain;
      ranked = plain.filter((o) => !o.unaffordable);
      fertNote = `Your gold does not cover ${fertName}, so this plan leaves it out.`;
    } else if (top && top.total > ranked[0].total) {
      fertNote = `Without ${fertName} your gold goes further: ${top.crop.name} on ${plural(top.tiles, 'tile')} makes about ${gold(top.total)}.`;
    }
  }
  mixBox.hidden = greenhouse || !ranked.length;
  askMix(mixBox.hidden ? null : situation);
  const when = greenhouse ? 'in the greenhouse' : `on ${cap(v.season)} ${situation.today}`;
  form.querySelector('[name="today"]').closest('.field').hidden = greenhouse;
  if (desertField) desertField.hidden = v.farmyear !== '1';
  if (freeField) freeField.hidden = !(start && v.farmyear === '1' && v.season === 'spring');

  if (!ranked.length) {
    summary.textContent = all.length
      ? `Your gold does not cover one seed of any crop that can still be harvested ${when}.`
      : `Nothing can be harvested if you plant ${when}. Plant next season's crops on day 1, or use the greenhouse.`;
    pick.innerHTML = '';
    out.innerHTML = '';
    return;
  }
  const best = ranked[0];
  const next = ranked[1];
  summary.innerHTML = `Plant <strong>${esc(best.crop.name)}</strong> ${esc(when)}: about ${gold(best.total)} profit on ${num(best.tiles)} tile${best.tiles > 1 ? 's' : ''}${next ? `, ${gold(best.total - next.total)} more than ${esc(next.crop.name)}` : ''}${situation.budget === null ? ' (no gold limit)' : ''}.`;

  const seeds = esc(best.crop.seed || `${best.crop.name} seeds`);
  const buyNow = best.tiles - best.freeSeeds;
  const buyLater = best.seedsLater - best.freeLater;
  const shop = [];
  if (best.freeSeeds) shop.push(`${num(best.freeSeeds)} ${seeds}: your free ones, nothing to pay`);
  if (buyNow) shop.push(`${num(buyNow)} ${seeds} from ${esc(SHOP[best.seed.source] || best.seed.source)}: ${gold(best.seed.price * buyNow)}`);
  if (best.fertilizer) shop.push(`${num(best.fertilizer.count)} ${esc(best.fertilizer.name)}: ${best.fertilizer.notForSale ? 'no shop sells it today, so use your own' : best.fertilizer.price == null ? 'not sold for gold' : gold(best.fertilizer.price * best.fertilizer.count)}`);
  shop.push(`<strong>To pay today: ${gold(best.spendNow)}</strong>`);
  if (best.freeLater) shop.push(`Later: replant with ${best.freeLater === best.seedsLater ? 'the' : `your other ${num(best.freeLater)}`} free seeds first`);
  if (buyLater) shop.push(`Later: ${num(buyLater)} more seeds to buy for replanting over the season (${gold(buyLater * best.seed.price)}, paid from sales)`);
  const machineNotes = best.processing
    ? `<p class="cell-sub">Your machines are counted ${greenhouse ? 'until the end of the greenhouse year' : `until ${dayName(best.processing.end, v.season)}, the same for every crop in the list`}.${buyLater ? ' Keep enough gold to replant: products in a machine are paid for later than a raw harvest.' : ''}</p>`
    : '';
  const machine = best.processing
    ? `<p>Put ${best.processing.plan.map((p) => `${num(p.items)} into ${esc(p.machineName)}s (${num(p.outputs)} ${esc(p.productName)})`).join(' and ')}${Math.round(best.processing.rawItems) ? `, and sell the other ${num(best.processing.rawItems)} raw` : ''}.</p>`
    : '';
  pick.innerHTML = `<article class="pick">
    <h3>Plant ${esc(best.crop.name)}</h3>
    <p class="big">${gold(best.total)} <span class="cell-sub">profit${greenhouse ? ' over a year' : ''} on ${plural(best.tiles, 'tile')}</span></p>
    <p class="cell-sub">This is the best single crop.</p>
    ${fertNote ? `<p class="notice">${esc(fertNote)}</p>` : ''}
    ${best.fertilizer && best.fertilizer.notForSale ? `<p class="notice">${esc(fertWait(best.fertilizer.name, situation))} This plan uses the ones you already have and does not count their cost.</p>` : ''}
    ${best.limitedByBudget ? `<p class="notice">Your gold covers ${num(best.tiles)} of ${num(situation.tiles)} tiles.</p>` : ''}
    <h4>Why</h4><ul>${reasons(best, next, gold, all.length - ranked.length).map((r) => `<li>${esc(r)}</li>`).join('')}</ul>
    ${machine}${machineNotes}
    ${extraFree(best, situation)}
    <h4>Shopping list</h4><ul>${shop.map((s) => `<li>${s}</li>`).join('')}</ul>
    <p class="cell-sub">Harvest days: ${best.r.harvestDays.map((d) => (greenhouse ? `day ${d}` : dayName(d, v.season))).join(', ')}</p>
    <details class="math-details"><summary>Explain the math</summary><p class="cell-sub">One tile, sold raw:</p>${stepsHtml(best.r.steps)}<p class="cell-sub">The whole plan:</p>${stepsHtml(planSteps(best))}</details>
  </article>`;

  out.innerHTML = `<table class="results-table">
    <caption>Every crop you could plant ${esc(when)}, best first</caption>
    <thead><tr><th scope="col">Crop</th><th scope="col" class="num">Tiles</th><th scope="col" class="num">Total profit</th><th scope="col" class="num col-hide-sm">Per tile</th><th scope="col" class="num col-hide-sm">Harvests</th></tr></thead>
    <tbody>${ranked
      .slice(0, 12)
      .map(
        (o, i) => `<tr${i === 0 ? ' class="is-best"' : ''}><th scope="row">${esc(o.crop.name)}${o.processing ? `<span class="cell-sub">${esc(o.processing.plan.map((p) => p.productName).join(' + '))}</span>` : ''}</th>
        <td class="num">${num(o.tiles)}</td><td class="num"><strong>${gold(o.total)}</strong></td>
        <td class="num col-hide-sm">${gold(o.perTile)}</td><td class="num col-hide-sm">${o.r.harvestDays.length}</td></tr>`
      )
      .join('')}</tbody></table>`;
}

// The mixed plan takes longer than the ranking, so it is worked out only while its box is open.
let mixFor = null;
let mixTimer = 0;
function askMix(situation) {
  mixFor = situation;
  clearTimeout(mixTimer);
  if (!situation || !mixBox.open) return;
  mixOut.innerHTML = '<p class="cell-sub">Working it out…</p>';
  mixTimer = setTimeout(() => {
    mixOut.innerHTML = mixHtml(situation);
  }, 30);
}
mixBox.addEventListener('toggle', () => askMix(mixFor));

function mixHtml(s) {
  const mix = mixedPlan(data.crops, data, s);
  const one = bestOneCrop(data.crops, data, s);
  if (!mix || !one || mix.total <= 0) return '<p>Nothing you plant now earns back its seeds by day 28 when sold raw, so there is no mix to show.</p>';
  const end = `${cap(s.season)} 28`;
  const single = one.crops[0].name;
  const rule = `Both numbers fill more tiles as sales come in, only spend gold you already have, sell raw and stop at ${end}, so they can differ from the pick above, which keeps the tiles you can afford today.`;
  const machines = s.kegs || s.jars ? ' Your Kegs and Jars are not counted here.' : '';
  if (mix.crops.length < 2 || mix.total < one.total * 1.005) {
    return `<p><strong>No, not here.</strong> A mix makes no more than ${esc(single)} alone: about ${gold(one.total)} by ${end}.</p><p class="cell-sub">${rule}${machines}</p>`;
  }
  const names = mix.crops.map((c) => c.name);
  const plant = (t) =>
    t.planted
      .slice()
      .sort((a, b) => b.tiles - a.tiles)
      .map((d) => `${num(d.tiles)} ${esc(d.p.crop.name)}${d.p.free ? ' (free seeds)' : ''}`)
      .join(', ') + (t.fertilized ? `<span class="cell-sub">${num(t.fertilized)} fertilizer</span>` : '');
  return `<p><strong>Yes: about ${gold(mix.total)}</strong> by ${end} with ${esc(names.slice(0, -1).join(', '))} and ${esc(names[names.length - 1])}. ${esc(single)} alone makes ${gold(one.total)}, so the mix adds ${gold(mix.total - one.total)}.</p>
    <div class="table-wrap"><table class="results-table">
    <caption>Planting calendar</caption>
    <thead><tr><th scope="col">Day</th><th scope="col">Plant (tiles)</th><th scope="col" class="num col-hide-sm">Pay</th><th scope="col" class="num col-hide-sm">Sales</th>${s.budget === null ? '' : '<th scope="col" class="num">Gold after</th>'}</tr></thead>
    <tbody>${mix.timeline
      .map((t) => `<tr><th scope="row">${cap(s.season)} ${t.day}</th><td>${t.planted.length ? plant(t) : 'Harvest only'}</td><td class="num col-hide-sm">${t.cost ? gold(t.cost) : '–'}</td><td class="num col-hide-sm">${t.income ? gold(t.income) : '–'}</td>${s.budget === null ? '' : `<td class="num">${gold(t.gold)}</td>`}</tr>`)
      .join('')}</tbody></table></div>
    <p class="cell-sub">${rule}${machines} Harvest first on each of these days, sell, then plant. Sales are averages.</p>`;
}

/** When the free seeds are not the pick: what they add planted on tiles of their own. */
function extraFree(best, situation) {
  const free = situation.freeSeeds;
  if (!free || best.crop.id === free.crop) return '';
  // The soil this pick leaves empty; with none left, what the seeds would add on extra tiles.
  const room = situation.tiles - best.tiles;
  const tiles = room > 0 ? Math.min(room, free.qty) : free.qty;
  const own = rankCrops(data.crops, data, { ...situation, tiles, budget: 0, fertilizer: null, kegs: 0, jars: 0 }).find((o) => o.crop.id === free.crop && !o.unaffordable);
  if (!own) return '';
  const where = room > 0 ? `on the ${plural(tiles, 'tile')} this leaves empty` : `if you can clear ${num(tiles)} more tiles`;
  const seeds = esc(own.crop.seed || `${own.crop.name} seeds`);
  const unused = free.qty - tiles - own.freeLater;
  const which = tiles < free.qty ? `${num(tiles)} of your ${num(free.qty)} free ${seeds}` : `your ${num(free.qty)} free ${seeds}`;
  const later = own.freeLater ? `, and keep ${num(own.freeLater)} to replant there` : '';
  const spare = unused > 0 ? ` ${num(unused)} of the free seeds stay${unused === 1 ? 's' : ''} unused.` : '';
  // Empty soil here always means the gold ran out first, so only then can cheaper seeds win.
  const cheap = room > 0 ? ' With more empty soil than gold, the free seeds plus cheap seeds can beat this pick; raise "Tiles you can plant" to see.' : '';
  return `<p class="notice">Plant ${which} too, ${where}${later}: about ${gold(own.total)} more profit by the end of ${cap(situation.season)}.${spare}${cheap}</p>`;
}

/** When the shops start to sell this fertilizer, in words. */
function fertWait(name, s) {
  const fert = data.fertilizers.fertilizers.find((f) => f.name === name);
  const when = ((data.yearOne && data.yearOne.fertilizer_sale) || [])
    .filter((x) => x.fertilizer === fert.id)
    .map((x) => {
      const shop = x.shop === 'oasis' ? 'the Oasis' : 'Pierre';
      if (x.weekday) return `${shop} sells it on Thursdays${s.farmYear === 1 && !s.desert ? ' once the bus is repaired' : ''}`;
      return `${shop} sells it from ${x.from_day ? `${cap(x.from_season)} ${x.from_day}` : `Year ${x.from_year}`}`;
    });
  return `No shop sells ${name} today${when.length ? `: ${when.join(' and ')}` : ''}.`;
}

const SEASONS = ['spring', 'summer', 'fall', 'winter'];
function dayName(d, season) {
  const i = SEASONS.indexOf(season) + Math.floor((d - 1) / 28);
  return `${cap(SEASONS[i % 4])} ${((d - 1) % 28) + 1}`;
}

bindTool({
  form,
  storageKey: 'st:what-to-plant',
  render,
  assumes: (v) => {
    const kegs = parseInt(v.kegs, 10) || 0;
    const jars = parseInt(v.jars, 10) || 0;
    const machines = kegs || jars ? [kegs && plural(kegs, 'Keg'), jars && plural(jars, 'Preserves Jar')].filter(Boolean).join(' and ') : 'no Kegs or Jars';
    const free = freeSeedsFor(v);
    return { first: [v.farmyear === '1' ? 'Year 1' : 'Year 2 or later'], then: [desertFor(v) ? 'desert open' : '', machines, free ? `your ${free.qty} free ${start.seed}` : ''] };
  },
});
