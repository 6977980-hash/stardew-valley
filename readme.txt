=== Stardew Tools ===
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.30.3
License: GPL-2.0-or-later

Core plugin for StardewTools.net: brand identity, SEO foundation, ad slots, site pages and the bundled Stardew Tools Theme.

== Deployment ==
This repository is the plugin folder itself. Hostinger "Deploy from GitHub" root directory:
public_html/wp-content/plugins/stardew-tools

After each deploy the plugin re-runs its page installers once and purges LiteSpeed Cache by
itself. The Hostinger CDN is separate: purge it in hPanel > Website > Cache Manager.

== Changelog ==

= 0.30.3 (2027-01-01) =
* 1.7 guide says "as of January 2027" (1.6.15 still the newest version). The new version number also clears cached pages that show the 2026 copyright year.

= 0.30.2 (2026-12-29) =
* New Year wording: the 1.7 guide names 2027 instead of a bare "next year"; the tool-page date test accepts any year.

= 0.30.1 (2026-12-26) =
* One change date: the "Updated" line and dateModified follow the sitemap lastmod (Release::changed_at()). "Data last checked" stays the day the data was checked.
* What to Plant: the note about free seeds says how many are planted now, kept for replanting and left unused. The mixed plan is described as a strong plan, not a guaranteed maximum. No engine change.
* Crop Profit Calculator: the hint and the tool description say crops count until they die. Golden Chicken page and Coop or Barn guide: the egg needs 100% Perfection.
* Privacy policy: names file downloads, links to other sites and visits measured without cookies.

= 0.30.0 (2026-12-26) =
* New tool /honey-profit-calculator/: best flower for Bee Houses by season, days to collect (including when to leave honey inside until the bloom), Artisan and Mead. Data in honey.json (tools/data/import-honey.mjs), engine/honey.js.
* Last day to plant: a section on every outdoor crop page (by Speed-Gro type, and the last day that still pays for the seed) and a table on Best Spring, Summer and Fall Crops (entities.json `deadline`).
* What to Plant: "Can a mix of crops earn more?" under the pick, a planting calendar with several crops that checks tiles and gold in hand every day (engine/mix.js, a small linear program rounded to whole tiles). The single-crop ranking is unchanged.
* Consent: visitors whose browser is in a European time zone are asked before Google Analytics loads (assets/js/consent.js); consent mode defaults to denied for the EEA, UK and Switzerland. With AdSense on, Google's own certified message takes over: switch on consent mode under AdSense > Privacy & messaging. The privacy policy says so.
* Ads never show on /data/, whose downloads carry the wiki's non-commercial license.

= 0.29.0 (2026-12-26) =
* What to Plant: "The bus is repaired, so the desert is open" (Year 1 only, off by default) adds the Oasis seeds and its Thursday Deluxe Speed-Gro. Keg vs Preserves Jar: "I refill my machines once each morning" (off by default) rounds each run up to whole days; allocate() takes `mornings`. Results with both boxes empty are unchanged.
* Pages made from the wiki show the version of each wiki page their data was read from (the revid the importers store), linked to that version.
* Internal links to pages Google had not crawled: room pages link each other; Fish Finder and the fishing topic link the Fish Tank, Crafting Calculator the Boiler Room; animal pages link Most Profitable Animals; the Pantry, All Crops and Best Crops pages link the Year 1 and fruit tree guides.

= 0.28.0 (2026-12-26) =
* Tool fixes from the December 2026 audit: ?hour= on tool pages no longer reaches the WordPress date query (Fish Finder links gave a 404); What to Plant holds fertilizer back until a shop sells it (year-one.json fertilizer_sale, imported from the wiki), spends spare free seeds on later plantings, lists free and bought seeds with the gold to pay today, and its math ends on the plan total; bundle table shows room rewards instead of "undefined".
* Wording and schema: best single crop, machine end day, two-season crops, fish pond starting room, animals Marnie sells, trellis warning, profession note, best mood; privacy policy names Google Analytics 4; Organization has no sameAs and the author Person has one @id; 1.7 guide adds the December teaser.

= 0.27.0 (2026-11-22) =
* New guide /animals/most-profitable-animals/: all 11 animals ranked by gold per day raw and as artisan goods (from answers.json guides data), gain from machines, Rancher vs Artisan, a full building of each per day and per year (Pig capped at 84 dry days), payback per animal, income by hearts, hatched animals, buying order and quick questions. Linked from the Animal Profit Calculator, Are Pigs Worth It?, Coop or Barn First and /guides/.

= 0.26.0 (2026-11-22) =
* From the 22 Nov GSC export: Best Spring/Summer/Fall/Greenhouse Crops get a "Quick picks" table (most profit, best Year 1 buy, best plant-once and one-harvest crop) and "Ranked" titles; crop pages link their season ranking from the short answer; Fish Pond Calculator shows the pond's cost (gold and materials from data) and leads its title and meta with it; Ginger Island guide adds how many sprinklers the farm needs (bullet + FAQ) with a new title and meta.

= 0.25.1 (2026-11-08) =
* 1.7 news guide: ConcernedApe's 25 Oct 2026 Red Rocks remarks (1.7 "probably" in 2027, "largest Stardew Valley update ever"); timeline row, status rows, FAQ, meta description and two sources. 1.6.15 still latest; Verified-for label unchanged.

= 0.25.0 (2026-11-02) =
* New top-level news guide /stardew-valley-1-7-update/: what is confirmed, hinted or rumoured for Stardew Valley 1.7 (with dates and sources), Clint and Sandy's gifts and birthdays from the gift data, the 1.6.16 patch, and what the site will update when 1.7 ships. Guides can now be top level (empty 'hub') and list their sources; /guides/ shows them under "Game updates".

= 0.24.0 (2026-11-02) =
* Search Console findings: search-intent titles and meta descriptions for Pig, Cow, Strawberry, Coffee Bean, Wheat, Corn, Artichoke and Sweet Gem Berry. Page numbers and data are unchanged.

= 0.23.0 (2026-10-26) =
* Audit 2026-10-26 suggestion S-3: new printable page /gift-chart/ (Gift Chart): all 34 villagers in birthday order with their own loved gifts and hates, and the cheapest loved (else liked) crop a Year 1 farm can have on each birthday (plant-by day, or grown earlier and kept; Pierre's and JojaMart seeds only, no Oasis or Pierre Year 2 seeds). Also the Year 1 crops that please the most villagers each season with who to skip, and the fish villagers love or like with where to catch them. Print button and print styles (no site chrome, full tables).
* Built in tools/build/gift-chart.mjs into data/answers.json "gift_chart" with the Gift Finder's taste rules (category likes counted); tests/engine/gift-chart.test.js and tests/e2e/gift-chart.spec.js. Linked from All Villagers, the Gift Finder, site search and llms.txt.

= 0.22.0 (2026-10-26) =
* Audit 2026-10-26 suggestion S-4: new tool /fish-finder/ (Fish Finder): pick season, weather, hour and place and see every fish that bites, most valuable first, with location, hours, seasons, weather, base price, difficulty and the Community Center bundles that take it. Covers 66 fish (48 rod, 3 Night Market, 5 legendary, 10 crab pot). Server-rendered reference table of every fish. Listed under Finders on /tools/ and linked from the Fishing hub.
* data/fish.json from tools/data/import-fish.mjs: the wiki's Fish page tables, each fish cross-checked against its own page (price, difficulty, hours, weather, seasons). Bundles from bundles.json, prices against fishponds.json. Validated in tools/data/validate.mjs; engine assets/js/engine/fish.js with tests/engine/fish.test.js.

= 0.21.0 (2026-10-26) =
* Audit 2026-10-26 suggestion S-1 (closes F-66): new guide /crops-and-farming/ginger-island-farm/ (about 2,800 words): boat repair and ticket, every Golden Walnut unlock in the order that matters for farming, how the island farm differs, all 44 crops ranked for a 112-day year (established, first year, and Keg/Jar with Artisan), 100 tiles with the Kegs and Jars to keep up, irrigated Taro Root and Rice, fruit trees on the island, the 20 walnuts farming gives (Gourmand Frog, harvest drops), Farm Obelisk, Warp Totem: Island and Island Obelisk.
* data/ginger-island.json from tools/data/import-ginger-island.mjs (every fact with its wiki sentence; values two pages state must agree; saplings checked against fruittrees.json). Validated in tools/data/validate.mjs; tests/engine/ginger-island.test.js.
* Crop Profit Calculator: new "Ginger Island farm (one year)" season (all crops, Cactus Fruit included, 112 days). Linked from the Crops and Farming hub and the /guides/ late-game stage.

= 0.20.0 (2026-10-26) =
* Audit 2026-10-26 Phase 3 (content), 2 fixes:
* F-106 Entity pages say what is true for that entry and leave shared rules to one place. Median share of 5-word text shared with more than half the pages of the same type: crops 55% -> 36%, farm animals 59% -> 39%, villagers 63% -> 39% (new integration test keeps it under 45%). Villager pages: own gift lists only, "Also loved by" per loved gift, a birthday gift plan from the crop data (crops ready by the birthday with plant-by day, seed and sell price, or one to keep from the season before), weekday of the birthday, exceptions to the universal lists; the universal lists, points table and 10-heart maths moved to All Villagers (#universal-gifts). Crop pages: a facts sentence (regrow, trellis, giant crop, items per harvest, best machine), average sale price per item at levels 0/5/10 instead of the shared quality table, Keg vs Jar in numbers; the counting rules and quality chances moved to All Crops (#how-we-count). Trellis text corrected (trellis crops block your path). Animal pages compare the animals of the same building with payback, give full-building income and machines needed; counting rules moved to All Farm Animals (#how-we-count). The sources note names each entry's own wiki pages. "The The Missing Bundle" fixed.
* F-107 One definition of checked data on Methodology, About, /data/, tools and guides: a value is used only when two separate wiki sources agree ("verified" in the gift and bundle files means the same as cross-checked). Methodology explains that "Verified for 1.6.15" means checked against the wiki for that version, not tested in a save file.

= 0.19.0 (2026-10-26) =
* Audit 2026-10-26 Phase 5 (speed, security and ops), 5 fixes:
* F-97 The deploy check no longer stats every plugin file on each request: the file-time fingerprint is kept 5 minutes in a transient (a new version number is still seen at once), and a visitor's request only schedules the install as a wp-cron event; admin pages, cron and WP-CLI run it, and a visitor runs it only if the cron event is 10 minutes overdue.
* F-98 Links to plugin pages come from one path => address map (Pages::url): one query builds it, a transient keeps it, and it is cleared when a page is saved, deleted or trashed, when permalinks change and on each deploy. Replaces 100+ get_page_by_path queries per uncached render in Entities/Tools/Guides/Search/llms.txt and the theme's fallback menu.
* F-99 Installer: the lock is an atomic INSERT IGNORE (stale lock taken over by one UPDATE); kses is off while the installers save the plugin's own text, and generated-text hashes are of the saved text, so About/Methodology/Changelog cannot get stuck; pages the owner drafts stay drafts (only pages retire_orphans drafted, marked _stardew_tools_retired, are republished); the search index cache is cleared on each deploy.
* F-104 Security headers on every page: X-Content-Type-Options, X-Frame-Options SAMEORIGIN, Referrer-Policy strict-origin-when-cross-origin, Permissions-Policy, and HSTS (1 year) on https. The deploy copies the brand favicon.ico to the site root if none is there, and /favicon.ico requests that reach WordPress redirect to it.
* F-105 Engine and tool modules (assets/js/engine, assets/js/tools) are cached for a day with revalidation instead of a year immutable, so a browser that ignores the import map cannot keep a stale module.

= 0.18.1 (2026-10-26) =
* Google Analytics 4 (G-ZYXVVT76GG) on every public page via includes/class-analytics.php: async gtag.js first in <head>, marked data-no-optimize/data-no-defer for LiteSpeed. Not printed for logged-in editors/admins, previews or feeds. Filter stardew_tools_ga_id ('' turns it off).

= 0.18.0 (2026-10-26) =
* Audit 2026-10-26 Phase 2 (crawl, index and technical SEO), 5 fixes:
* F-96 Sitemap lastmod is per page: each deploy renders every published page and moves its lastmod only when its title, description or text changed (Release::stamp_pages, post meta _stardew_tools_content_hash / _stardew_tools_lastmod). A release that changes one tool no longer marks all 142 pages as modified.
* F-100 Tool pages show the date their own data was checked (Tools::checked: Data::checked of the tool's data files), not the crops file's date, in the byline and dateModified.
* F-101 Titles that would pass 60 characters with " | Stardew Tools" drop the brand suffix (Seo::TITLE_MAX); the brand stays in og:site_name and the Organization schema.
* F-102 Bundle room pages get links from the Bundle Tracker (answer box and each room), from every crop page's "Bundles" line and from the Year 1 money guide's Pantry section.
* F-103 Entity index pages' CollectionPage has dateModified; Best Spring/Summer/Fall/Greenhouse Crops have their own share images (assets/og/tool-best-*-crops.jpg) used in og:image and the Article schema; oEmbed responses no longer include author_name/author_url; the theme no longer prints feed links (feeds return 410), its fallback menu skips unpublished pages, and its version fallback reads style.css.

= 0.17.0 (2026-10-26) =
* Audit 2026-10-26 Phase 4 (tools UX, mobile and accessibility), 5 fixes:
* F-91 Every calculator prints an "Assumes: ..." line above its result, built from the form (year, farming level, fertilizer, professions, machines). Greenhouse Planner and Ancient Fruit vs Starfruit short answers name their settings and the planner's different opening settings; the /greenhouse/ table says level 0, no professions. Crafting Calculator opens on Year 1 shop prices.
* F-92 Crafting Calculator: a ?recipe= link (search results) shows that recipe; a saved list is kept and comes back with "Show my list" or "Add to list" (engine startingList()).
* F-93 What to Plant Today counts the 15 free Parsnip Seeds on a Year 1 spring (box "I still have my 15 free Parsnip Seeds", engine option freeSeeds), suggests planting them next to the pick, and says why the Year 1 guide picks Parsnip (more soil than gold; crossover tile count in answers.json).
* F-94 Site search: word-start matching, one-letter typos ("strawbery"), plurals and a synonyms list ("af", "jelly", "cc"); "tea" no longer finds Bug Steak.
* F-95 Search box aria-expanded follows the result list; Greenhouse Planner grid cells and swatches are hidden from screen readers behind one summary label.

= 0.16.0 (2026-10-26) =
* Audit 2026-10-26 Phase 1 (wrong numbers and contradictions), 19 fixes:
* F-72 What to Plant Today: in Year 1 the Oasis is closed (desert bus not repaired), so Beet, Rhubarb, Starfruit and Cactus Fruit seeds are not suggested. Engine option `desert` reopens it.
* F-73 Gift Finder: universal and villager category tastes now count ("All Vegetables", "All Cooking", "All Artisan Goods", "All Flowers", "All Fruit Tree Fruits", "All Gems", "All Fruit", "All Milk", ...). Parsnip is liked by 28 villagers instead of 0; each row names the category. Category members come from wiki categories and the repo's crop and fruit tree data (tools/data/import-gifts.mjs --categories); categories without a member list stay markers.
* F-89 Gift Finder: Apple, Peach and the other tree fruit, Starfruit, Ancient Fruit and every category member are in the item list; an unknown ?item= says "Item not found" instead of quietly showing Pearl.
* F-74 What to Plant reference table uses Year 1 (no Garlic or Rice) and names its caption example from the rows.
* F-75 Kegs to keep up: one steady-state formula (machinesToKeepUp) for Ancient Fruit vs Starfruit, the Greenhouse Planner and the keg guide: 90 Kegs per 100 Ancient Fruit.
* F-76 Pantry by the end of Fall; F-77 Pumpkin is 13 days; F-78 unranked crop pages compare with the ranked leader correctly; F-79 seed-cost rule spelled out on /crops/ and /data/; F-80 iridium smelts in 8 hours.
* F-81 Year 1 guide wording (replant the same tiles; Melon XP among Year 1 seeds; Cactus Fruit not listed as an outdoor crop); F-82 fruit tree guide derives tied leaders and the per-gold deal from data; F-83 villager pages note the 8-heart cap before the Bouquet; F-84 /bundles/ says 30 bundles in 6 rooms plus the Missing Bundle, and the tracker no longer adds every option of "pick N of M" bundles; F-85 Egg Festival Strawberries planted the same day everywhere; F-86 Best Summer/Fall Crops tag Pierre's Year 2 seeds "Year 2+"; F-87 pig payback uses the year average; F-88 not-sold animals show "n/a (not sold)"; F-90 /villagers/ shows category loves (Penny: All Books).

= 0.15.1 (2026-10-21) =
* What to Plant Today: new Year field (default Year 1). In Year 1 it no longer suggests Garlic, Unmilled Rice, Red Cabbage or Artichoke, whose seeds Pierre sells from Year 2 (data/year-one.json). The short answer on the page uses Year 1.

= 0.15.0 (2026-10-21) =
* New guide: Best Fruit Trees (/crops-and-farming/best-fruit-trees/): all 8 trees, sapling prices, when to plant, fruit price by quality and year, payback, Wine/Jelly/Dried Fruit per fruit, four-year totals, Greenhouse income, Banana and Mango, bundles.
* New guide: Making Money in Year 1 (/crops-and-farming/how-to-make-money-year-1/): Spring 1 with 500g, every crop you can buy in Year 1 by season with seed payback and gold back per gold of seed, Egg Festival Strawberries, Year 2 and desert seeds, Farming XP to Preserves Jars and Kegs, Pantry bundles, coop and trees.
* Data: data/fruittrees.json (tools/data/import-fruittrees.mjs: Fruit Trees, each sapling page and Fruits must agree) and data/year-one.json (tools/data/import-year-one.mjs: starting gold and seeds, Egg Festival, Pierre's Year 2 seeds, desert access). Engine assets/js/engine/fruittrees.js, tested against the wiki's own prices for every quality, Tiller, Wine, Jelly and Dried Fruit.
* Links: both guides on the Crops and Farming hub, /guides/ start-here path, /tools/, the Greenhouse hub and the tool pages they use.

= 0.14.1 (2026-10-21) =
* About: "About the creator" section in the founder's own words (two years playing on PlayStation, mobile and Xbox); Person description in the ProfilePage schema.

= 0.14.0 (2026-10-21) =
* Every tool sends a reference table in the first HTML (default answer readable without JavaScript and by crawlers): 11 tools, data from answers.json "tables".
* New reference pages: /villagers/ (one per villager: birthday, loved/liked gifts, growable gifts, gifts to avoid, 10-heart math) and /bundles/ (one per Community Center room with item tables and seasons; Vault and Missing Bundle on the index).
* Own 1200x630 share image per crop, animal, machine, villager, room and guide (npm run og), og:type article, hand-written tips on top crop and all animal pages.
* All 8 guides over 1,500 words; Quick questions (visible Q&A, no FAQPage schema) on guides and hubs; fishing hub covers catching, tackle, crab pots, legendary fish and the Fish Smoker; /machines/ lists every artisan machine.
* About/Methodology/Contact: no unsupported in-game test claim, corrections policy, AI-assistance note, ProfilePage schema. llms.txt rewritten with key facts, hubs, reference pages and data.
* Data: versioned CSV copies, datapackage.json (Frictionless) and a column dictionary on /data/.
* Tests: stale e2e checks fixed (greenhouse share link, home tool links), JS tables are focusable regions; new content-aeo e2e spec and integration checks.

= 0.13.0 (2026-10-21) =
* Speed: guide and hub pages no longer jump while loading (the "On this page" box is sent closed and opened on wide screens before first paint); short answer sits above it on phones.
* Tools load only the engine files they use, with modulepreload links in the head (no import waterfall). Hero art is drawn with merged paths, 103 KB to 47 KB, same pixels.
* Accessibility: each scrolling table is named after its caption, "On this page" is a nav landmark, the guide "Next step" box is no longer a nested aside.
* All Crops table: profit is the second column, crop names stay in view while scrolling on phones, with a hint above. Byline separators replaced by spacing (no dangling "·"); 404 wording.

= 0.12.0 (2026-10-21) =
* Tools: result next to the form on laptops, short answer folds on phones, home planner and shared links open at the result.
* Inputs: every number box is read the same way (min/max, blank = default, 1e5, decimals) and says what it used; XP target follows the level; plurals.
* Crafting list in share links and cleared by Reset; Bundle Tracker keeps focus, survives bad saved data, enforces Remixed slots, season filter.
* Search: villagers, pond fish and recipes; one Escape closes; index cached and loaded on first open instead of inlined on every page.
* Fallbacks: notice when a tool can't load, menu works without nav.js. Home: one "Browse all tools" link, New badges expire after 30 days.

= 0.11.0 (2026-10-21) =
* Security: no username leak through ?author= or the REST users list, XML-RPC and pingbacks off, no WordPress version in feeds, dev files and raw data blocked.
* Search: empty feeds return 410, /page/N/ and upper-case URLs redirect, robots.txt no longer hides noindex search pages, sitemap dates follow each release.
* Structured data: Organization on every page, complete Article data on Best Crops pages, short breadcrumb names, UtilitiesApplication tools.
* Links: crop names in Best Crops tables, season and building link rows on crop and animal pages, "Learn more" guides under every tool, Gift Finder and Bundle Tracker on the home page.
* Ops: GitHub Actions CI, release lock and cache purge on every deploy, orphaned pages go to draft.

= 0.10.0 (2026-10-21) =
* Animal price questions answered on animal pages, new Animal Prices page, crop "Price, Uses and Profit" pages.

= 0.9.0 (2026-10-21) =
* Calculator and page corrections from the October audit.

= 0.8.2 (2026-10-13) =
* Dataset license on /data/.
