<?php
/**
 * Topic hubs and guides. A hub is a top-level page for one topic cluster (Crops and Farming,
 * Artisan Goods, ...) that links every tool and guide in it; a guide is a child page of its hub,
 * so its URL and breadcrumb read Home > Hub > Guide. Like the tool pages, each page holds only a
 * shortcode and is rendered from includes/hub-templates/ and includes/guide-templates/, so text
 * and numbers ship with the plugin. Every number in a guide comes from data/answers.json, which
 * is built by the same engine the calculators use.
 *
 * @package Stardew_Tools
 */

namespace Stardew_Tools;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Guides {

	const META           = '_stardew_tools_guide';

	/** Day the hub templates' text last changed. */
	const HUBS_UPDATED = '2026-10-21';
	const VERSION_OPTION = 'stardew_tools_guides_version';

	/** Hub id (also page slug) => definition. Order is the order on the homepage. */
	public static function hubs() {
		return array(
			'crops-and-farming' => array(
				'title'       => 'Stardew Valley Crops and Farming: Tools and Guides',
				'short'       => 'Crops and Farming',
				'blurb'       => 'What to plant, which crops pay, and when fertilizer is worth buying.',
				'description' => 'Everything for Stardew Valley crops in 1.6: what to plant today, crop profit by season, the best crops, fertilizer and Speed-Gro, with verified numbers.',
				'tools'       => array( 'what-to-plant', 'crop-profit-calculator', 'best-spring-crops', 'best-summer-crops', 'best-fall-crops', 'xp-calculator', 'gift-finder', 'bundle-tracker' ),
			),
			'artisan-goods'     => array(
				'title'       => 'Stardew Valley Artisan Goods: Kegs, Jars and Machines',
				'short'       => 'Artisan Goods',
				'blurb'       => 'Kegs or jars, how many machines you need, and what to craft.',
				'description' => 'Stardew Valley artisan goods in 1.6: Keg vs Preserves Jar, how many kegs you need for each crop, and the crafting materials for every machine.',
				'tools'       => array( 'keg-vs-preserves-jar', 'honey-profit-calculator', 'crafting-calculator', 'greenhouse-planner' ),
			),
			'animals'           => array(
				'title'       => 'Stardew Valley Animals: Profit, Products and Upgrades',
				'short'       => 'Animals',
				'blurb'       => 'Which animal earns the most, and whether to sell raw or process.',
				'description' => 'Stardew Valley farm animals in 1.6: gold per day for every animal, truffles and Truffle Oil, cheese and mayonnaise, with hearts, mood and professions.',
				'tools'       => array( 'animal-profit-calculator' ),
			),
			'fishing'           => array(
				'title'       => 'Stardew Valley Fishing and Fish Ponds Guides',
				'short'       => 'Fishing and Fish Ponds',
				'blurb'       => 'Which fish to put in a pond, roe and caviar, and fishing XP.',
				'description' => 'Stardew Valley fishing and fish ponds in 1.6: where and when each fish bites, the best fish for ponds, roe and Caviar, and fishing XP.',
				'tools'       => array( 'fish-finder', 'fish-pond-calculator', 'xp-calculator' ),
			),
			'greenhouse'        => array(
				'title'       => 'Stardew Valley Greenhouse: Layouts, Crops and Profit',
				'short'       => 'Greenhouse',
				'blurb'       => 'Sprinkler layouts, the best greenhouse crops, and how kegs change the answer.',
				'description' => 'Stardew Valley greenhouse planning for 1.6: sprinkler layouts, the best greenhouse crops, Ancient Fruit vs Starfruit, and the kegs a full greenhouse needs.',
				'tools'       => array( 'greenhouse-planner', 'ancient-fruit-vs-starfruit', 'best-greenhouse-crops' ),
			),
		);
	}

	/**
	 * Guide id (also page slug) => definition. A guide with an empty 'hub' is a top-level page
	 * (game update news), listed on /guides/ under "Game updates". 'sources' replaces the
	 * "Where these numbers come from" box with a list of [title, url] links.
	 */
	public static function guides() {
		return array(
			'stardew-valley-1-7-update'  => array(
				'hub'         => '',
				'title'       => 'Stardew Valley 1.7 Update: Release Date and What We Know',
				'short'       => 'Stardew Valley 1.7 Update',
				'blurb'       => 'Probably 2027, no exact date. What is confirmed (Clint, Sandy, a new farm), what is only hinted, and what 1.6.16 is.',
				'description' => 'Stardew Valley 1.7 has no release date, but ConcernedApe says probably 2027 and its largest update yet. Confirmed: Clint, Sandy and a new farm type.',
				'published'   => '2026-11-02',
				'updated'     => '2026-12-26',
				'data'        => array( 'gifts' ),
				'tools'       => array( 'gift-finder', 'bundle-tracker' ),
				'sources'     => array(
					array( 'Nintendo Life: Stardew Valley creator announces version 1.7 update (August 2025)', 'https://www.nintendolife.com/news/2025/08/stardew-valley-creator-announces-version-1-7-update' ),
					array( 'Kotaku: the 1.7 update, marriage, map editor and children (IGN interview, February 2026)', 'https://kotaku.com/stardew-valleys-1-7-update-marriage-map-editor-children-2000665425' ),
					array( 'Nintendo Life: Stardew Valley\'s two new marriage candidates revealed (February 2026)', 'https://www.nintendolife.com/news/2026/02/stardew-valleys-two-new-marriage-candidates-have-been-revealed' ),
					array( 'Screen Rant: ConcernedApe on 1.7 plans (Game Informer interview, May 2026)', 'https://screenrant.com/stardew-valley-17-update-may-2026/' ),
					array( 'OpenCritic / TheGamer: the cryptic 1.7 riddle (October 2026)', 'https://opencritic.com/news/37052/concernedape-teases-new-stardew-valley-update-in-cryptic-post' ),
					array( 'GamingBible: Stardew Valley 1.7, everything we know (October 2026)', 'https://www.gamingbible.com/news/stardew-valley-1-7-guide-535479-20261007' ),
					array( 'Stardew Valley Wiki: Version History', 'https://stardewvalleywiki.com/Version_History' ),
					array( 'Stardew Valley Wiki: Migrate to Stardew Valley 1.6.16 (for mod authors)', 'https://stardewvalleywiki.com/Modding:Migrate_to_Stardew_Valley_1.6.16' ),
					array( 'Stardew Valley Wiki: Migrate to Stardew Valley 1.7 (for mod authors)', 'https://stardewvalleywiki.com/Modding:Migrate_to_Stardew_Valley_1.7' ),
					array( 'Haunted Chocolatier development blog', 'https://www.hauntedchocolatier.net/' ),
					array( 'OpenCritic / Screen Rant: Haunted Chocolatier size and gameplay (October 2026)', 'https://opencritic.com/news/37671/stardew-valley-creator-gives-official-update-on-haunted-chocolatier-size-and-gameplay' ),
					array( 'Game Rant: official Stardew Valley arcade machines (October 2026)', 'https://gamerant.com/stardew-valley-arcade-machines-october-25-2026/' ),
					array( 'GamesRadar+: 1.7 is "looking to be the largest" and will probably come out next year (November 2026)', 'https://www.gamesradar.com/games/simulation/stardew-valley-update-1-7-is-looking-to-be-the-largest-yet-concernedape-says-and-itll-probably-come-out-sometime-next-year/' ),
					array( 'Power Up Gaming: 1.7 biggest update yet, 2027 tentatively teased (November 2026)', 'https://powerupgaming.co.uk/2026/11/04/stardew-valley-1-7-could-be-its-biggest-update-yet-with-2027-tentatively-teased/' ),
					array( 'Game Rant: ConcernedApe shares a cryptic teaser, possibly for 1.7 (December 2026)', 'https://gamerant.com/stardew-valley-update-1-7-teaser/' ),
					array( 'Player.One: Pierre\'s damaged shop and the Joja route theories (December 2026)', 'https://www.player.one/pierres-shop-trouble-stardew-valley-17-teaser-fuels-joja-route-theories-164697' ),
				),
			),
			'speed-gro-vs-fertilizer'    => array(
				'hub'         => 'crops-and-farming',
				'title'       => 'Speed-Gro vs Fertilizer: Which Is Worth Buying?',
				'short'       => 'Speed-Gro vs Fertilizer',
				'blurb'       => 'Crop by crop: when Speed-Gro adds a harvest, and when fertilizer just costs you gold.',
				'description' => 'Is Speed-Gro or fertilizer worth it in Stardew Valley 1.6? Profit per tile for 11 crops with Basic and Quality Fertilizer, Speed-Gro and Deluxe Speed-Gro.',
				'published'   => '2026-10-09',
				'updated'     => '2026-10-21',
				'data'        => array( 'crops', 'fertilizers' ),
				'tools'       => array( 'crop-profit-calculator', 'what-to-plant' ),
			),
			'how-many-kegs-do-i-need'    => array(
				'hub'         => 'artisan-goods',
				'title'       => 'How Many Kegs Do I Need? Kegs per Crop',
				'short'       => 'How Many Kegs Do I Need?',
				'blurb'       => 'Kegs per plant for Hops, Ancient Fruit, Starfruit and more, so no fruit waits in a chest.',
				'description' => 'How many kegs do you need in Stardew Valley? Kegs per plant for Hops, Ancient Fruit, Starfruit, Melon and berries, worked out from keg times in 1.6.',
				'published'   => '2026-10-09',
				'updated'     => '2026-10-21',
				'data'        => array( 'crops', 'machines' ),
				'tools'       => array( 'keg-vs-preserves-jar', 'greenhouse-planner' ),
			),
			'are-pigs-worth-it'          => array(
				'hub'         => 'animals',
				'title'       => 'Are Pigs Worth It? Truffles vs Truffle Oil',
				'short'       => 'Are Pigs Worth It?',
				'blurb'       => 'How fast a 16,000g pig pays for itself, and when Truffle Oil beats selling truffles.',
				'description' => 'Are pigs worth 16,000g in Stardew Valley 1.6? Truffles per day, Truffle Oil vs raw truffles with and without Artisan, and how long a pig takes to pay back.',
				'published'   => '2026-10-09',
				'updated'     => '2026-10-21',
				'data'        => array( 'animals', 'buildings' ),
				'tools'       => array( 'animal-profit-calculator' ),
			),
			'best-fish-for-fish-ponds'   => array(
				'hub'         => 'fishing',
				'title'       => 'Best Fish for Fish Ponds in Stardew Valley (1.6)',
				'short'       => 'Best Fish for Fish Ponds',
				'blurb'       => 'The ponds that earn the most gold a day, raw or as Aged Roe and Caviar.',
				'description' => 'The best fish for fish ponds in Stardew Valley 1.6, ranked by gold per day: roe raw or as Aged Roe and Caviar, jars per pond, and legendary fish.',
				'published'   => '2026-10-09',
				'updated'     => '2026-10-21',
				'data'        => array( 'fishponds' ),
				'tools'       => array( 'fish-pond-calculator' ),
			),
			'are-casks-worth-it'         => array(
				'hub'         => 'artisan-goods',
				'title'       => 'Are Casks Worth It? Aged Wine, Cheese and Ale',
				'short'       => 'Are Casks Worth It?',
				'blurb'       => 'Gold per cask per day for wine, cheese and ale, and what a full cellar costs.',
				'description' => 'Are casks worth it in Stardew Valley 1.6? Aged prices for wine, cheese, beer, mead and pale ale, gold per cask per day, and the wood for a 189-cask cellar.',
				'published'   => '2026-10-10',
				'updated'     => '2026-10-21',
				'data'        => array( 'casks' ),
				'tools'       => array( 'keg-vs-preserves-jar', 'crafting-calculator' ),
			),
			'dehydrator-vs-keg'          => array(
				'hub'         => 'artisan-goods',
				'title'       => 'Dehydrator vs Keg: Which Uses Your Fruit Better?',
				'short'       => 'Dehydrator vs Keg',
				'blurb'       => 'Dried fruit earns far more per machine per day, wine earns more per fruit. Which limit are you at?',
				'description' => 'Dehydrator vs Keg in Stardew Valley 1.6: dried fruit, raisins and wine compared per fruit and per machine-day for nine fruits, plus the Fish Smoker.',
				'published'   => '2026-10-10',
				'updated'     => '2026-10-21',
				'data'        => array( 'dehydrator', 'machines' ),
				'tools'       => array( 'keg-vs-preserves-jar', 'crafting-calculator' ),
			),
			'coop-or-barn-first'         => array(
				'hub'         => 'animals',
				'title'       => 'Coop or Barn First? Every Animal You Can Buy, Compared',
				'short'       => 'Coop or Barn First?',
				'blurb'       => 'Which building starts earning sooner, and which animals pay themselves back fastest.',
				'description' => 'Coop or barn first in Stardew Valley 1.6? Building costs, gold per day at 0, 3 and 5 hearts, and payback with the building for every animal you can buy.',
				'published'   => '2026-10-10',
				'updated'     => '2026-10-21',
				'data'        => array( 'animals', 'buildings' ),
				'tools'       => array( 'animal-profit-calculator' ),
			),
			'most-profitable-animals'    => array(
				'hub'         => 'animals',
				'title'       => 'Most Profitable Animals in Stardew Valley, Ranked (1.6)',
				'short'       => 'Most Profitable Animals',
				'blurb'       => 'Every farm animal ranked by gold per day, raw and processed, plus a full barn of each and Rancher vs Artisan.',
				'description' => 'Most profitable animals in Stardew Valley 1.6, ranked by gold per day raw and as artisan goods, with a full barn of each and Rancher vs Artisan.',
				'published'   => '2026-11-22',
				'updated'     => '2026-11-22',
				'data'        => array( 'animals', 'buildings' ),
				'tools'       => array( 'animal-profit-calculator' ),
			),
			'how-to-make-money-year-1'   => array(
				'hub'         => 'crops-and-farming',
				'title'       => 'How to Make Money in Year 1: A Season-by-Season Plan',
				'short'       => 'Making Money in Year 1',
				'blurb'       => 'What to buy with your first 500g, the best crop each season, and when jars, a coop and trees pay.',
				'description' => 'How to make money fast in Stardew Valley Year 1 (1.6): what to plant on Spring 1, the best crop you can buy each season, jars and the Greenhouse.',
				'published'   => '2026-10-21',
				'updated'     => '2026-10-21',
				'data'        => array( 'crops', 'year-one', 'crafting', 'skills', 'bundles', 'buildings' ),
				'tools'       => array( 'what-to-plant', 'crop-profit-calculator', 'best-spring-crops', 'best-summer-crops', 'best-fall-crops' ),
			),
			'ginger-island-farm'         => array(
				'hub'         => 'crops-and-farming',
				'title'       => 'Ginger Island Farm: Best Crops, Sprinklers and Walnuts',
				'short'       => 'Ginger Island Farm',
				'blurb'       => 'How to reach the island farm, which walnuts to spend first, how many sprinklers you need, and the best crops for a year with no seasons.',
				'description' => 'Best Ginger Island crops in Stardew Valley 1.6, ranked for a full year, plus how many sprinklers the farm needs, which walnuts to spend first and Taro.',
				'published'   => '2026-10-26',
				'updated'     => '2026-11-22',
				'data'        => array( 'ginger-island', 'crops', 'fruittrees', 'machines' ),
				'tools'       => array( 'crop-profit-calculator', 'keg-vs-preserves-jar', 'greenhouse-planner' ),
			),
			'best-fruit-trees'           => array(
				'hub'         => 'crops-and-farming',
				'title'       => 'Best Fruit Trees in Stardew Valley: Which Sapling Pays Back?',
				'short'       => 'Best Fruit Trees',
				'blurb'       => 'Every sapling\'s cost, when to plant it, what it earns each year and whether to make Wine.',
				'description' => 'Best fruit trees in Stardew Valley 1.6: sapling prices, when to plant, fruit price by quality, payback, Wine vs Jelly and greenhouse income.',
				'published'   => '2026-10-21',
				'updated'     => '2026-10-21',
				'data'        => array( 'fruittrees', 'machines', 'dehydrator', 'casks', 'bundles' ),
				'tools'       => array( 'keg-vs-preserves-jar', 'greenhouse-planner', 'crop-profit-calculator' ),
			),
			'best-greenhouse-setup-for-money' => array(
				'hub'         => 'greenhouse',
				'title'       => 'Best Greenhouse Setup for Money: Kegs Decide the Crop',
				'short'       => 'Best Greenhouse Setup for Money',
				'blurb'       => 'Ancient Fruit, Starfruit or Hops: the answer changes with how many kegs you own.',
				'description' => 'The most profitable Stardew Valley greenhouse in 1.6 depends on your kegs: yearly profit for Ancient Fruit, Starfruit and Hops with 0 to 170 kegs.',
				'published'   => '2026-10-09',
				'updated'     => '2026-10-21',
				'data'        => array( 'crops', 'greenhouse', 'machines' ),
				'tools'       => array( 'greenhouse-planner', 'ancient-fruit-vs-starfruit', 'keg-vs-preserves-jar' ),
			),
		);
	}

	public static function init() {
		add_shortcode( 'stardew_hub', array( __CLASS__, 'hub_shortcode' ) );
		add_shortcode( 'stardew_guide', array( __CLASS__, 'guide_shortcode' ) );
		add_shortcode( 'stardew_guides_index', array( __CLASS__, 'index_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 30 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'stardew_tools_schema_graph', array( __CLASS__, 'schema' ) );
		add_filter( 'stardew_tools_breadcrumb_label', array( __CLASS__, 'breadcrumb_label' ), 10, 2 );
		add_filter( 'stardew_tools_og_image', array( __CLASS__, 'og_image' ) );
	}

	/** A guide's own share image (assets/og/guide-<id>.jpg). */
	public static function og_image( $url ) {
		$cur = self::current();
		return $url || ! $cur || 'guide' !== $cur[0] ? $url : Entities::og_file( 'guide-' . $cur[1] );
	}

	/** Breadcrumb name for a hub or guide page: its short name, not the full SEO title. */
	public static function breadcrumb_label( $label, $post_id ) {
		$part = self::parse( (string) get_post_meta( $post_id, self::META, true ) );
		if ( '' !== $label || ! $part ) {
			return $label;
		}
		$defs = 'hub' === $part[0] ? self::hubs() : self::guides();
		return $defs[ $part[1] ]['short'];
	}

	/* ---------- Pages ---------- */

	/** Creates missing hub and guide pages. Existing published pages are never overwritten. */
	public static function install() {
		foreach ( self::hubs() as $id => $def ) {
			self::ensure_page( $id, $def, '[stardew_hub id="' . $id . '"]', 0, 'hub:' . $id );
		}
		foreach ( self::guides() as $id => $def ) {
			if ( '' === $def['hub'] ) {
				self::ensure_page( $id, $def, '[stardew_guide id="' . $id . '"]', 0, 'guide:' . $id );
				continue;
			}
			$hub = get_page_by_path( $def['hub'], OBJECT, 'page' );
			if ( $hub ) {
				self::ensure_page( $def['hub'] . '/' . $id, $def, '[stardew_guide id="' . $id . '"]', $hub->ID, 'guide:' . $id );
			}
		}
		update_option( self::VERSION_OPTION, STARDEW_TOOLS_VERSION );
	}

	private static function ensure_page( $path, $def, $content, $parent, $meta ) {
		$existing = get_page_by_path( $path, OBJECT, 'page' );
		if ( $existing && 'draft' !== $existing->post_status ) {
			update_post_meta( $existing->ID, self::META, $meta );
			Pages::sync_generated( $existing->ID, $def['title'], $def['description'] );
			return;
		}
		if ( $existing && ! Pages::may_republish( $existing ) ) {
			return;
		}
		$postarr = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $def['title'],
			'post_name'    => basename( $path ),
			'post_content' => $content,
			'post_parent'  => $parent,
			'post_author'  => self::author_id(),
		);
		// Back-date to the publication day, but never into the future or WordPress schedules the page.
		if ( isset( $def['published'] ) && strtotime( $def['published'] . ' 09:00:00' ) <= current_time( 'timestamp' ) ) { // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
			$postarr['post_date'] = $def['published'] . ' 09:00:00';
		}
		if ( $existing ) {
			$postarr['ID'] = $existing->ID;
		}
		$page_id = $existing ? wp_update_post( $postarr ) : wp_insert_post( $postarr );
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_post_meta( $page_id, self::META, $meta );
			update_post_meta( $page_id, Seo::META_DESCRIPTION, $def['description'] );
			delete_post_meta( $page_id, Pages::RETIRED_META );
		}
	}

	private static function author_id() {
		$admins = get_users(
			array(
				'role'    => 'administrator',
				'number'  => 1,
				'orderby' => 'ID',
				'fields'  => 'ID',
			)
		);
		return $admins ? (int) $admins[0] : 0;
	}

	/** ['hub'|'guide', id] for the current page, or null. */
	public static function current() {
		if ( ! is_page() ) {
			return null;
		}
		return self::parse( (string) get_post_meta( get_queried_object_id(), self::META, true ) );
	}

	/** ['hub'|'guide', id] for a page's meta value ("guide:are-pigs-worth-it"), or null when unknown. */
	public static function parse( $meta ) {
		$part = explode( ':', $meta, 2 );
		if ( 2 !== count( $part ) ) {
			return null;
		}
		$defs = 'hub' === $part[0] ? self::hubs() : ( 'guide' === $part[0] ? self::guides() : array() );
		return isset( $defs[ $part[1] ] ) ? $part : null;
	}

	/** Whether a page's hub or guide still exists; with null, whether any are defined. */
	public static function knows( $meta ) {
		return null === $meta ? (bool) self::hubs() : null !== self::parse( $meta );
	}

	public static function hub_url( $id ) {
		return Pages::url( $id );
	}

	public static function guide_url( $id ) {
		$guides = self::guides();
		if ( ! isset( $guides[ $id ] ) ) {
			return '';
		}
		return Pages::url( '' === $guides[ $id ]['hub'] ? $id : $guides[ $id ]['hub'] . '/' . $id );
	}

	/** Published guides that use a tool, for the "Guides" block on tool pages. */
	public static function for_tool( $tool_id ) {
		$out = array();
		foreach ( self::guides() as $id => $def ) {
			$url = in_array( $tool_id, $def['tools'], true ) ? self::guide_url( $id ) : '';
			if ( $url ) {
				$out[] = array( $url, $def['short'], $def['blurb'] );
			}
		}
		return $out;
	}

	/** Published tools of a list, as [url, short, blurb]. */
	private static function tool_links( $ids ) {
		$defs = Tools::definitions();
		$out  = array();
		foreach ( $ids as $id ) {
			$url = isset( $defs[ $id ] ) ? Tools::url( $id ) : '';
			if ( $url ) {
				$out[] = array( $url, $defs[ $id ]['short'], $defs[ $id ]['blurb'] );
			}
		}
		return $out;
	}

	/* ---------- Rendering ---------- */

	public static function hub_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => '' ), $atts, 'stardew_hub' );
		$hubs = self::hubs();
		if ( ! isset( $hubs[ $atts['id'] ] ) ) {
			return '';
		}
		$hub_id  = $atts['id'];
		$hub     = $hubs[ $hub_id ];
		$answers = Data::get( 'answers' );
		$tools   = self::tool_links( $hub['tools'] );
		$guides  = array();
		foreach ( self::guides() as $gid => $g ) {
			$url = $g['hub'] === $hub_id ? self::guide_url( $gid ) : '';
			if ( $url ) {
				$guides[] = array( $url, $g['short'], $g['blurb'] );
			}
		}
		ob_start();
		echo '<div class="hub" data-hub="' . esc_attr( $hub_id ) . '">';
		$file = STARDEW_TOOLS_DIR . 'includes/hub-templates/' . $hub_id . '.php';
		if ( file_exists( $file ) ) {
			include $file;
		}
		if ( $tools ) {
			echo '<section aria-labelledby="hub-tools"><h2 id="hub-tools">Tools</h2>';
			self::link_list( $tools );
			echo '</section>';
		}
		if ( $guides ) {
			echo '<section aria-labelledby="hub-guides"><h2 id="hub-guides">Guides</h2>';
			self::link_list( $guides );
			echo '</section>';
		}
		Entities::hub_section( $hub_id );
		self::other_hubs( $hub_id );
		echo '</div>';
		return ob_get_clean();
	}

	/** The /guides/ page: every guide under its topic, with a link to the topic page. */
	public static function index_shortcode() {
		ob_start();
		echo '<div class="hub"><p>Each guide answers one question with numbers taken from the game data, and links to the calculator that lets you try your own farm. Start with the path for where your farm is now, or browse the guides by topic below.</p>';
		self::stages();
		$news = array();
		foreach ( self::guides() as $gid => $g ) {
			$url = '' === $g['hub'] ? self::guide_url( $gid ) : '';
			if ( $url ) {
				$news[] = array( $url, $g['short'], $g['blurb'] );
			}
		}
		if ( $news ) {
			echo '<section><h2>Game updates</h2><p>What is coming to Stardew Valley next, and what it changes for your farm and these tools.</p>';
			self::link_list( $news );
			echo '</section>';
		}
		foreach ( self::hubs() as $hub_id => $hub ) {
			$hub_url = self::hub_url( $hub_id );
			if ( ! $hub_url ) {
				continue;
			}
			$rows = array();
			foreach ( self::guides() as $gid => $g ) {
				$url = $g['hub'] === $hub_id ? self::guide_url( $gid ) : '';
				if ( $url ) {
					$rows[] = array( $url, $g['short'], $g['blurb'] );
				}
			}
			echo '<section><h2><a href="' . esc_url( $hub_url ) . '">' . esc_html( $hub['short'] ) . '</a></h2><p>' . esc_html( $hub['blurb'] ) . '</p>';
			self::link_list( $rows );
			echo '</section>';
		}
		echo '<p>Want to try the numbers yourself? See all <a href="' . esc_url( home_url( '/tools/' ) ) . '">tools and calculators</a>.</p></div>';
		return ob_get_clean();
	}

	/** "Start here" path on /guides/: the pages that matter at each stage of a save, in order. */
	private static function stages() {
		$stages = array(
			'Year 1, Spring: your first crops'          => array( 'guide:how-to-make-money-year-1', 'tool:what-to-plant', 'tool:best-spring-crops', 'guide:speed-gro-vs-fertilizer', 'entity:bundles' ),
			'Year 1, Summer and Fall: grow the farm'    => array( 'tool:best-summer-crops', 'guide:coop-or-barn-first', 'guide:how-many-kegs-do-i-need', 'entity:villagers' ),
			'Greenhouse and Year 2: build the machines' => array( 'guide:best-greenhouse-setup-for-money', 'guide:best-fruit-trees', 'guide:dehydrator-vs-keg', 'guide:best-fish-for-fish-ponds', 'guide:are-pigs-worth-it', 'guide:most-profitable-animals' ),
			'Late game: age and scale up'               => array( 'guide:ginger-island-farm', 'guide:are-casks-worth-it', 'tool:greenhouse-planner', 'tool:keg-vs-preserves-jar' ),
		);
		$all    = self::guides();
		$tools  = Tools::definitions();
		$types  = Entities::types();
		echo '<section aria-labelledby="guides-stages"><h2 id="guides-stages">Start here: by game stage</h2>';
		foreach ( $stages as $label => $refs ) {
			$rows = array();
			foreach ( $refs as $ref ) {
				list( $kind, $id ) = explode( ':', $ref );
				if ( 'guide' === $kind && isset( $all[ $id ] ) && self::guide_url( $id ) ) {
					$rows[] = array( self::guide_url( $id ), $all[ $id ]['short'], $all[ $id ]['blurb'] );
				} elseif ( 'tool' === $kind && isset( $tools[ $id ] ) && Tools::url( $id ) ) {
					$rows[] = array( Tools::url( $id ), $tools[ $id ]['short'], $tools[ $id ]['blurb'] );
				} elseif ( 'entity' === $kind && isset( $types[ $id ] ) && Entities::url( $id, '' ) ) {
					$rows[] = array( Entities::url( $id, '' ), $types[ $id ]['short'], $types[ $id ]['blurb'] );
				}
			}
			if ( $rows ) {
				echo '<h3>' . esc_html( $label ) . '</h3>';
				self::link_list( $rows );
			}
		}
		echo '</section>';
	}

	public static function guide_shortcode( $atts ) {
		$atts   = shortcode_atts( array( 'id' => '' ), $atts, 'stardew_guide' );
		$guides = self::guides();
		if ( ! isset( $guides[ $atts['id'] ] ) ) {
			return '';
		}
		$file = STARDEW_TOOLS_DIR . 'includes/guide-templates/' . $atts['id'] . '.php';
		if ( ! file_exists( $file ) ) {
			return '';
		}
		$guide_id = $atts['id'];
		$guide    = $guides[ $guide_id ];
		$answers  = Data::get( 'answers' );
		$g        = isset( $answers['guides'] ) ? $answers['guides'] : array();
		$version  = Config::get( 'game_version' );
		$sets     = isset( $guide['data'] ) ? $guide['data'] : array( 'crops' );
		$checked  = Release::updated_on( get_the_ID(), Data::modified( $guide['published'], $sets, isset( $guide['updated'] ) ? $guide['updated'] : '' ) );
		$data_checked = Data::checked( $sets );
		$tool_url = function ( $id ) {
			return Tools::url( $id );
		};
		$gold     = function ( $n ) {
			return number_format( (float) $n ) . 'g';
		};
		ob_start();
		echo '<div class="guide" data-guide="' . esc_attr( $guide_id ) . '">';
		?>
		<p class="guide-byline"><span>By <a href="<?php echo esc_url( home_url( '/about/' ) ); ?>" rel="author"><?php echo esc_html( Config::get( 'author' ) ); ?></a></span> <span>Updated <time datetime="<?php echo esc_attr( $checked ); ?>"><?php echo esc_html( gmdate( 'F j, Y', strtotime( $checked ) ) ); ?></time></span> <span class="badge badge--ok">Verified for Stardew Valley <?php echo esc_html( $version ); ?></span></p>
		<?php
		include $file;
		$tools = self::tool_links( $guide['tools'] );
		if ( $tools ) {
			// A clear next step after the last paragraph: the matching tool, then a related guide.
			$next_guide = '';
			foreach ( $guides as $gid => $other ) {
				$url = $gid !== $guide_id && $other['hub'] === $guide['hub'] ? self::guide_url( $gid ) : '';
				if ( $url ) {
					$next_guide = '<a href="' . esc_url( $url ) . '">' . esc_html( $other['short'] ) . '</a>';
					break;
				}
			}
			echo '<div class="next-step"><p class="next-step__text"><strong>Next step:</strong> ' . ( '' === $guide['hub'] ? 'get your save ready.' : 'put your own numbers in.' ) . '</p><a class="btn btn--primary" href="' . esc_url( $tools[0][0] ) . '">Open the ' . esc_html( $tools[0][1] ) . '</a>';
			if ( $next_guide ) {
				echo '<p class="next-step__more">Then read ' . $next_guide . '.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
			}
			echo '</div>';
			echo '<section class="guide-tools" aria-labelledby="guide-tools"><h2 id="guide-tools">Work it out for your farm</h2>';
			self::link_list( $tools );
			echo '</section>';
		}
		if ( ! empty( $guide['sources'] ) ) {
			echo '<section class="tool-meta" aria-labelledby="guide-sources"><h2 id="guide-sources">Sources</h2><p>Every statement about the update on this page comes from one of these, checked ' . esc_html( gmdate( 'F j, Y', strtotime( $guide['updated'] ) ) ) . '. Gift and villager facts come from our <a href="' . esc_url( home_url( '/methodology/' ) ) . '">verified game data</a> for ' . esc_html( $version ) . '.</p><ul>';
			foreach ( $guide['sources'] as $src ) {
				echo '<li><a href="' . esc_url( $src[1] ) . '" rel="noopener">' . esc_html( $src[0] ) . '</a></li>';
			}
			echo '</ul></section>';
		} else {
		?>
		<section class="tool-meta" aria-labelledby="guide-sources">
			<h2 id="guide-sources">Where these numbers come from</h2>
			<p>Every number on this page is calculated by the same engine as our calculators, from game data taken from the <a href="https://stardewvalleywiki.com/" rel="noopener">Stardew Valley Wiki</a> and cross-checked between two wiki sources (last checked <?php echo esc_html( $data_checked ); ?>). See the <a href="<?php echo esc_url( home_url( '/methodology/' ) ); ?>">methodology</a>, and <a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">tell us</a> if something looks wrong in your game.</p>
		</section>
		<?php
		}
		$more = array();
		foreach ( $guides as $gid => $other ) {
			$url = $gid !== $guide_id ? self::guide_url( $gid ) : '';
			if ( $url ) {
				$more[] = array( $url, $other['short'], $other['blurb'] );
			}
		}
		usort(
			$more,
			function ( $a, $b ) use ( $guides, $guide ) {
				$same = function ( $row ) use ( $guides, $guide ) {
					foreach ( $guides as $g ) {
						if ( $g['short'] === $row[1] ) {
							return $g['hub'] === $guide['hub'] ? 0 : 1;
						}
					}
					return 1;
				};
				return $same( $a ) <=> $same( $b );
			}
		);
		$hub_url = '' === $guide['hub'] ? '' : self::hub_url( $guide['hub'] );
		if ( $more || $hub_url ) {
			echo '<section aria-labelledby="guide-more"><h2 id="guide-more">More guides</h2>';
			if ( $hub_url ) {
				echo '<p>All tools and guides on this topic: <a href="' . esc_url( $hub_url ) . '">' . esc_html( self::hubs()[ $guide['hub'] ]['short'] ) . '</a>.</p>';
			}
			self::link_list( array_slice( $more, 0, 4 ) );
			echo '</section>';
		}
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * "Quick questions": the follow-up questions players search for, each as an H3 with a one or two
	 * sentence answer. Visible Q&A only (no FAQPage schema). $items: question => answer HTML.
	 */
	public static function quick_questions( $items ) {
		$items = array_filter( (array) $items );
		if ( ! $items ) {
			return;
		}
		echo '<section class="quick-questions" aria-labelledby="quick-questions"><h2 id="quick-questions">Quick questions</h2>';
		foreach ( $items as $q => $a ) {
			echo '<h3>' . esc_html( $q ) . '</h3><p>' . wp_kses_post( $a ) . '</p>';
		}
		echo '</section>';
	}

	private static function link_list( $links ) {
		if ( ! $links ) {
			return;
		}
		echo '<ul class="related-list">';
		foreach ( $links as $l ) {
			echo '<li><a href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a><span>' . esc_html( $l[2] ) . '</span></li>';
		}
		echo '</ul>';
	}

	private static function other_hubs( $hub_id ) {
		$links = array();
		foreach ( self::hubs() as $id => $hub ) {
			$url = $id !== $hub_id ? self::hub_url( $id ) : '';
			if ( $url ) {
				$links[] = array( $url, $hub['short'], $hub['blurb'] );
			}
		}
		if ( $links ) {
			echo '<section aria-labelledby="hub-more"><h2 id="hub-more">Other topics</h2>';
			self::link_list( $links );
			echo '</section>';
		}
	}

	/* ---------- Assets and structured data ---------- */

	public static function enqueue() {
		if ( ! self::current() ) {
			return;
		}
		$css = 'assets/css/tools.css';
		wp_enqueue_style( 'stardew-tools-tools', STARDEW_TOOLS_URL . $css, array(), STARDEW_TOOLS_VERSION . '.' . filemtime( STARDEW_TOOLS_DIR . $css ) );
	}

	public static function body_class( $classes ) {
		$cur = self::current();
		if ( $cur ) {
			$classes[] = 'is-' . $cur[0];
		}
		return $classes;
	}

	public static function schema( $graph ) {
		$cur = self::current();
		if ( ! $cur ) {
			return $graph;
		}
		$url = get_permalink( get_queried_object_id() );
		if ( 'guide' === $cur[0] ) {
			$def     = self::guides()[ $cur[1] ];
			$graph[] = array(
				'@type'            => 'Article',
				'headline'         => $def['title'],
				'description'      => $def['description'],
				'url'              => $url,
				'mainEntityOfPage' => $url,
				'image'            => self::og_image( '' ) ? self::og_image( '' ) : Config::asset( Config::get( 'og_image' ) ),
				'datePublished'    => $def['published'],
				'dateModified'     => Release::updated_on( get_queried_object_id(), Data::modified( $def['published'], isset( $def['data'] ) ? $def['data'] : array( 'crops' ), isset( $def['updated'] ) ? $def['updated'] : '' ) ),
				'author'           => Seo::author(),
				'publisher'        => array( '@id' => home_url( '/' ) . '#organization' ),
				'about'            => array(
					'@type' => 'VideoGame',
					'name'  => 'Stardew Valley',
				),
				'inLanguage'       => 'en',
			);
			return $graph;
		}
		$def   = self::hubs()[ $cur[1] ];
		$items = array();
		foreach ( self::tool_links( $def['tools'] ) as $l ) {
			$items[] = $l[0];
		}
		foreach ( self::guides() as $gid => $g ) {
			$gurl = $g['hub'] === $cur[1] ? self::guide_url( $gid ) : '';
			if ( $gurl ) {
				$items[] = $gurl;
			}
		}
		$list = array();
		foreach ( $items as $i => $item ) {
			$list[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'url'      => $item,
			);
		}
		$graph[] = array(
			'@type'       => 'CollectionPage',
			'name'        => $def['title'],
			'description' => $def['description'],
			'url'          => $url,
			'inLanguage'   => 'en',
			'dateModified' => Release::updated_on( get_queried_object_id(), Data::modified( '2026-10-09', array( 'crops' ), self::HUBS_UPDATED ) ),
			'mainEntity'   => array(
				'@type'           => 'ItemList',
				'itemListElement' => $list,
			),
		);
		return $graph;
	}
}
