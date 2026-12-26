<?php
/**
 * Entity pages: one page per crop, farm animal and artisan machine, plus an index page for each.
 * Like tools and guides, each page holds only a shortcode; the text and numbers are rendered from
 * includes/entity-templates/ and data/entities.json, which is built by the same engine as the
 * calculators (tools/build/entities.mjs), so a page cannot disagree with its tool.
 *
 * @package Stardew_Tools
 */

namespace Stardew_Tools;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Entities {

	/** Fallback name the templates give a scrolling table box; label_tables() swaps it for the caption. */
	const TABLE_LABEL = 'Table: scrolls sideways on small screens';

	/** Day the page templates' text last changed (shown as "Updated" with the data check date). */
	const UPDATED = '2026-12-26';

	/** Data files an entity type's pages are built from. */
	public static function data_sets( $type ) {
		$sets = array(
			'animals'   => array( 'animals', 'buildings' ),
			'machines'  => array( 'machines', 'crops' ),
			'villagers' => array( 'gifts' ),
			'bundles'   => array( 'bundles' ),
		);
		return isset( $sets[ $type ] ) ? $sets[ $type ] : array( 'crops', 'fertilizers', 'machines' );
	}

	/** Entity types whose names are linked automatically in guide and reference text. */
	const AUTOLINK_TYPES = array( 'crops', 'animals', 'machines' );

	const META           = '_stardew_tools_entity';
	const VERSION_OPTION = 'stardew_tools_entities_version';

	/** Type => index page definition (slug, titles, section of the entities.json file). */
	public static function types() {
		return array(
			'crops'    => array(
				'slug'        => 'crops',
				'noun'        => 'crop',
				'title'       => 'Stardew Valley Crops: Prices, Growth and Profit',
				'short'       => 'All Crops',
				'blurb'       => 'Every crop with its price, growth time and profit per tile.',
				'description' => 'Every Stardew Valley 1.6 crop in one table: season, days to grow, regrow time, sell price and profit per tile, with a page and CSV download.',
				'tools'       => array( 'crop-profit-calculator', 'what-to-plant', 'xp-calculator' ),
				'published'   => '2026-10-10',
				'template'    => 'crop',
				'label'       => 'Crop',
			),
			'animals'  => array(
				'slug'        => 'farm-animals',
				'noun'        => 'animal',
				'title'       => 'Stardew Valley Farm Animals: Prices and Income',
				'short'       => 'All Farm Animals',
				'blurb'       => 'Every farm animal with its price, products and income per day.',
				'description' => 'Every Stardew Valley 1.6 farm animal ranked: price, building, products and gold per day at full friendship, with a page for each and a CSV download.',
				'tools'       => array( 'animal-profit-calculator' ),
				'published'   => '2026-10-10',
				'template'    => 'animal',
				'label'       => 'Animal',
			),
			'machines' => array(
				'slug'        => 'machines',
				'noun'        => 'machine',
				'title'       => 'Stardew Valley Artisan Machines: Best Crops for Each',
				'short'       => 'Artisan Machines',
				'blurb'       => 'Kegs and Preserves Jars: which crop earns the most in each.',
				'description' => 'Stardew Valley 1.6 artisan machines ranked by gold per machine per day: which crops to put in Kegs and Preserves Jars, with times and prices.',
				'tools'       => array( 'keg-vs-preserves-jar', 'greenhouse-planner' ),
				'published'   => '2026-10-10',
				'template'    => 'machine',
				'label'       => 'Machine',
			),
			'villagers' => array(
				'slug'        => 'villagers',
				'noun'        => 'villager',
				'title'       => 'Stardew Valley Villagers: Birthdays and Loved Gifts',
				'short'       => 'All Villagers',
				'blurb'       => 'Every villager\'s birthday and the gifts they love, like and hate.',
				'description' => 'Every Stardew Valley 1.6 villager in one table: birthday, loved gifts and the crops you can grow for them, with a page for each villager.',
				'tools'       => array( 'gift-finder' ),
				'published'   => '2026-10-21',
				'template'    => 'villager',
				'label'       => 'Villager',
			),
			'bundles'   => array(
				'slug'        => 'bundles',
				'noun'        => 'room',
				'title'       => 'Stardew Valley Community Center Bundles: Every Room',
				'short'       => 'Community Center Bundles',
				'blurb'       => 'Every bundle room by room: the items, where to find them and the rewards.',
				'description' => 'All Stardew Valley 1.6 Community Center bundles room by room: every item with its season and where to find it, quality needed and the rewards.',
				'tools'       => array( 'bundle-tracker' ),
				'published'   => '2026-10-21',
				'template'    => 'bundle',
				'label'       => 'Bundle room',
			),
		);
	}

	/** One line under an entry's name in site search. */
	public static function search_text( $type, $e ) {
		switch ( $type ) {
			case 'crops':
				return ucfirst( $e['category'] ) . ', ' . implode( ' / ', array_map( 'ucfirst', $e['seasons'] ) );
			case 'animals':
				return ucfirst( $e['building'] );
			case 'villagers':
				return 'Birthday ' . ucfirst( $e['birthday']['season'] ) . ' ' . (int) $e['birthday']['day'] . '; loved gifts';
			case 'bundles':
				return 'Community Center room: ' . count( $e['bundles'] ) . ' bundles';
		}
		return 'Artisan machine';
	}

	public static function data() {
		static $d = null;
		if ( null === $d ) {
			$d = Data::get( 'entities' );
		}
		$empty = array_fill_keys( array_keys( self::types() ), array() );
		return $d ? array_merge( $empty, $d ) : $empty;
	}

	/**
	 * Crops whose searches ask something the default title does not answer (Search Console, October 2026).
	 * Optional keys: title, end (last sentence of the description), season (open it with the season).
	 */
	const CROP_SEO = array(
		'strawberry'      => array(
			'title' => 'Strawberry in Stardew Valley: Sell Price, Harvests and Profit',
			'end'   => 'Harvests by planting day, best machine, gifts and profit per tile.',
		),
		'coffee-bean'     => array(
			'title' => 'Coffee Bean in Stardew Valley: How to Get It, Uses and Profit',
			'end'   => 'How to get the seeds, what to do with the beans and profit per tile.',
		),
		'wheat'           => array(
			'title' => 'Wheat in Stardew Valley: What to Do With It, Price and Profit',
			'end'   => 'What to do with it: bundles, gifts, best machine and profit per tile.',
		),
		'corn'            => array(
			'title' => 'Corn in Stardew Valley: What to Do With It, Price and Profit',
			'end'   => 'What to do with it: bundles, gifts, best machine and profit per tile.',
		),
		'artichoke'       => array(
			'title'  => 'Artichoke in Stardew Valley: Season, Price, Uses and Profit',
			'season' => true,
		),
		'sweet-gem-berry' => array(
			'title' => 'Sweet Gem Berry in Stardew Valley: Rare Seeds and Profit',
			'end'   => 'Where to get Rare Seeds, whether to sell or process it and profit per tile.',
		),
	);

	/** Animals whose price is already in the search result, so the title offers what it does not show. */
	const ANIMAL_PAYBACK_TITLE = array( 'pig', 'cow' );

	/** Page definition for one entity (title, short name, meta description). */
	public static function def( $type, $id ) {
		$d = self::data();
		if ( ! isset( $d[ $type ][ $id ] ) ) {
			return null;
		}
		$e = $d[ $type ][ $id ];
		if ( 'crops' === $type ) {
			$seo   = isset( self::CROP_SEO[ $id ] ) ? self::CROP_SEO[ $id ] : array();
			$title = isset( $seo['title'] ) ? $seo['title'] : $e['name'] . ' in Stardew Valley: Price, Uses and Profit';
			$seed  = '';
			$shops = array(
				'pierre'   => "Pierre's",
				'jojamart' => 'JojaMart',
				'oasis'    => 'the Oasis',
			);
			foreach ( $shops as $k => $label ) {
				if ( ! empty( $e['seed_prices'][ $k ] ) ) {
					$seed = sprintf( '; seeds %s at %s', number_format( $e['seed_prices'][ $k ] ) . 'g', $label );
					break;
				}
			}
			$desc = sprintf(
				'%1$s %5$s for %2$s (%3$s iridium)%4$s. %6$s',
				$e['name'],
				number_format( $e['prices']['regular'] ) . 'g',
				number_format( $e['prices']['iridium'] ) . 'g',
				$seed,
				( empty( $seo['season'] ) ? '' : 'grows in ' . implode( ' and ', $e['seasons'] ) . ' and ' ) . ( preg_match( '/(ies|ps)$/', $e['name'] ) ? 'sell' : 'sells' ),
				isset( $seo['end'] ) ? $seo['end'] : 'Prices by quality, bundles, gifts, best machine and profit per tile.'
			);
		} elseif ( 'animals' === $type ) {
			$b = isset( $e['building_needed'] ) ? $e['building_needed'] : null;
			if ( $e['price'] ) {
				$title = 'How Much Does ' . self::article( $e['name'] ) . ' ' . $e['name'] . ' Cost in Stardew Valley? (' . number_format( $e['price'] ) . 'g)';
				$desc  = sprintf(
					'%1$s %2$s costs %3$s at %4$s%5$s. Earns %6$s a day; payback incl. building and income by hearts.',
					ucfirst( self::article( $e['name'] ) ),
					$e['name'],
					number_format( $e['price'] ) . 'g',
					$e['shop'] ? $e['shop'] : 'Marnie\'s Ranch',
					$b ? ' and needs a ' . $b['name'] . ' (' . number_format( $b['total']['gold'] ) . 'g from scratch)' : '',
					number_format( $e['full']['raw'] ) . 'g'
				);
				if ( $b && in_array( $id, self::ANIMAL_PAYBACK_TITLE, true ) ) {
					$title = $e['name'] . ' Cost in Stardew Valley (' . number_format( $e['price'] ) . 'g): Payback and Income';
					$desc  = sprintf(
						'%1$s %2$s costs %3$s at %4$s, but needs a %5$s (%6$s from scratch). See how long it takes to pay back and what it earns by hearts.',
						ucfirst( self::article( $e['name'] ) ),
						$e['name'],
						number_format( $e['price'] ) . 'g',
						$e['shop'] ? $e['shop'] : 'Marnie\'s Ranch',
						$b['name'],
						number_format( $b['total']['gold'] ) . 'g'
					);
				}
			} else {
				$title = $e['name'] . ' in Stardew Valley: How to Get One and Income';
				$desc  = sprintf(
					"The %1\$s isn't sold: you hatch it from an egg. It lives in a %2\$s, earns about %3\$s a day at five hearts. How to get one and its income.",
					$e['name'],
					$b ? $b['name'] : $e['building'],
					number_format( $e['full']['raw'] ) . 'g'
				);
			}
		} elseif ( 'villagers' === $type ) {
			$title = $e['name'] . '\'s Loved Gifts and Birthday in Stardew Valley';
			$loves = array_slice( $e['tastes']['love']['own'], 0, 3 );
			$desc  = sprintf(
				'%1$s loves %2$s and more. Birthday: %3$s. Every loved, liked and hated gift, and crops you can grow for %1$s.',
				$e['name'],
				$loves ? implode( ', ', $loves ) : 'the universal loves',
				ucfirst( $e['birthday']['season'] ) . ' ' . (int) $e['birthday']['day']
			);
		} elseif ( 'bundles' === $type ) {
			$title = $e['name'] . ' Bundles in Stardew Valley: Items and Rewards';
			$desc  = sprintf(
				'All %1$d %2$s bundles: every item with its quantity, quality, season and where to find it, plus the rewards. Completing the room gives: %3$s.',
				count( $e['bundles'] ),
				$e['name'],
				$e['reward']
			);
		} else {
			$title = $e['name'] . ': Best Crops per Day in Stardew Valley';
			$desc  = sprintf( 'Which crops earn the most in a %1$s in Stardew Valley 1.6: all %2$d crops it accepts ranked by gold per machine per day, with times and prices.', $e['name'], $e['accepted'] );
		}
		// Keep meta descriptions where search results will not cut them off.
		if ( strlen( $desc ) > 155 ) {
			$desc = rtrim( substr( $desc, 0, strrpos( substr( $desc, 0, 154 ), ' ' ) ), ' ,.;:' ) . '…';
		}
		return array(
			'title'       => $title,
			'short'       => $e['name'],
			'description' => $desc,
		);
	}

	/** Whether an entry gets a page of its own (a few Community Center rooms are only on the index). */
	public static function has_page( $type, $id ) {
		$e = self::data()[ $type ][ $id ];
		return ! isset( $e['page'] ) || $e['page'];
	}

	/** "a" or "an" for a name. */
	public static function article( $name ) {
		return preg_match( '/^[AEIOU]/i', $name ) ? 'an' : 'a';
	}

	/** The Animal Prices page: every animal's price, building and payback in one table. */
	public static function prices_def() {
		$n = count( self::data()['animals'] );
		return array(
			'title'       => 'Stardew Valley Animal Prices: All ' . $n . ' Animals and Buildings',
			'short'       => 'Animal Prices',
			'description' => "Every Stardew Valley animal's price in one table: Marnie's price, the building and upgrade cost, gold per day and payback with the building (1.6).",
		);
	}

	/** The Gift Chart page: every villager's loves, hates and a cheap Year 1 birthday crop in one table. */
	public static function chart_def() {
		$n = count( self::data()['villagers'] );
		return array(
			'title'       => 'Stardew Valley Gift Chart: All ' . $n . ' Villagers on One Page',
			'short'       => 'Gift Chart',
			'description' => 'Printable Stardew Valley gift chart: every villager\'s birthday, loved gifts and hates, plus a cheap crop to grow for each Year 1 birthday (1.6).',
		);
	}

	public static function init() {
		add_shortcode( 'stardew_gift_chart', array( __CLASS__, 'chart_shortcode' ) );
		add_shortcode( 'stardew_entity', array( __CLASS__, 'entity_shortcode' ) );
		add_shortcode( 'stardew_entity_index', array( __CLASS__, 'index_shortcode' ) );
		add_shortcode( 'stardew_data_page', array( __CLASS__, 'data_shortcode' ) );
		add_shortcode( 'stardew_animal_prices', array( __CLASS__, 'prices_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 30 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'the_content', array( __CLASS__, 'autolink' ), 20 );
		add_filter( 'the_content', array( __CLASS__, 'label_tables' ), 21 );
		add_filter( 'stardew_tools_schema_graph', array( __CLASS__, 'schema' ) );
		add_filter( 'stardew_tools_breadcrumb_label', array( __CLASS__, 'breadcrumb_label' ), 10, 2 );
		add_filter( 'stardew_tools_og_image', array( __CLASS__, 'og_image' ) );
	}

	/** File prefix of each type's share images in assets/og/ (built by tools/brand/og-cards.mjs). */
	const OG_PREFIX = array(
		'crops'     => 'crop',
		'animals'   => 'animal',
		'machines'  => 'machine',
		'villagers' => 'villager',
		'bundles'   => 'bundles',
	);

	/** URL of a share image in assets/og/, or '' when it was not built. */
	public static function og_file( $name ) {
		$file = 'assets/og/' . $name . '.jpg';
		return file_exists( STARDEW_TOOLS_DIR . $file ) ? STARDEW_TOOLS_URL . $file . '?ver=' . STARDEW_TOOLS_VERSION : '';
	}

	/** The current reference page's own share image. */
	public static function og_image( $url ) {
		$cur = self::current();
		if ( $url || ! $cur || 'entity' !== $cur[0] || ! isset( self::OG_PREFIX[ $cur[1] ] ) ) {
			return $url;
		}
		return self::og_file( self::OG_PREFIX[ $cur[1] ] . '-' . $cur[2] );
	}

	/** Breadcrumb name for a reference page: "Parsnip" or "Crops", not the full SEO title. */
	public static function breadcrumb_label( $label, $post_id ) {
		$part = self::parse( (string) get_post_meta( $post_id, self::META, true ) );
		if ( '' !== $label || ! $part ) {
			return $label;
		}
		if ( 'entity' === $part[0] ) {
			return self::data()[ $part[1] ][ $part[2] ]['name'];
		}
		if ( 'index' === $part[0] ) {
			return preg_replace( '/^All /', '', self::types()[ $part[1] ]['short'] );
		}
		if ( 'giftchart' === $part[0] ) {
			return self::chart_def()['short'];
		}
		return 'data' === $part[0] ? self::data_def()['short'] : self::prices_def()['short'];
	}

	/* ---------- Pages ---------- */

	public static function install() {
		$d = self::data();
		foreach ( self::types() as $type => $t ) {
			$index = self::ensure_page( $t['slug'], $t, '[stardew_entity_index type="' . $type . '"]', 0, 'index:' . $type );
			if ( ! $index ) {
				continue;
			}
			foreach ( array_keys( $d[ $type ] ) as $id ) {
				if ( ! self::has_page( $type, $id ) ) {
					continue;
				}
				$def = self::def( $type, $id );
				self::ensure_page( $t['slug'] . '/' . $id, $def, '[stardew_entity type="' . $type . '" id="' . $id . '"]', $index, 'entity:' . $type . ':' . $id );
			}
		}
		self::ensure_page( 'data', self::data_def(), '[stardew_data_page]', 0, 'data' );
		self::ensure_page( 'animal-prices', self::prices_def(), '[stardew_animal_prices]', 0, 'prices' );
		self::ensure_page( 'gift-chart', self::chart_def(), '[stardew_gift_chart]', 0, 'giftchart' );
		update_option( self::VERSION_OPTION, STARDEW_TOOLS_VERSION );
	}

	/** The CSV downloads: file => [label, entity type it comes from, columns described]. */
	public static function csv_files() {
		return array(
			'stardew-crops.csv'             => array( 'Crops', 'crops', 'one row per crop: seasons, growth and regrow days, sell prices by quality, and profit per tile at Farming levels 0, 6 and 10' ),
			'stardew-farm-animals.csv'      => array( 'Farm animals', 'animals', 'one row per animal: building, price, days to mature, gold per day raw and as artisan goods at five hearts, building cost, and payback days with and without the building' ),
			'stardew-machine-rankings.csv'  => array( 'Machine rankings', 'machines', 'one row per crop per machine: the product, its price, the days it takes and extra gold per machine per day' ),
		);
	}

	public static function csv_url( $file ) {
		return STARDEW_TOOLS_URL . 'assets/data/' . $file;
	}

	public static function data_def() {
		return array(
			'title'       => 'Stardew Valley Data Downloads (CSV)',
			'short'       => 'Data Downloads',
			'description' => 'Free CSV downloads of Stardew Valley 1.6 crop, farm animal and machine data, cross-checked against the wiki and calculated by the same engine as our tools.',
		);
	}

	public static function data_shortcode() {
		$file = STARDEW_TOOLS_DIR . 'includes/entity-templates/data.php';
		return file_exists( $file ) ? self::render( $file, 'data', '', self::data() ) : '';
	}

	public static function prices_shortcode() {
		$file = STARDEW_TOOLS_DIR . 'includes/entity-templates/animal-prices.php';
		return file_exists( $file ) ? self::render( $file, 'animals', '', self::data() ) : '';
	}

	public static function chart_shortcode() {
		$file = STARDEW_TOOLS_DIR . 'includes/entity-templates/gift-chart.php';
		return file_exists( $file ) ? self::render( $file, 'villagers', '', self::data() ) : '';
	}

	/** Permalink of the Gift Chart page, or '' when it isn't published. */
	public static function chart_url() {
		return Pages::url( 'gift-chart' );
	}

	/** Permalink of the Animal Prices page, or '' when it isn't published. */
	public static function prices_url() {
		return Pages::url( 'animal-prices' );
	}

	/**
	 * Creates a missing page. On an existing one our title and description follow the data unless
	 * the owner edited them (Pages::sync_generated); published page text is never overwritten.
	 */
	private static function ensure_page( $path, $def, $content, $parent, $meta ) {
		$existing = get_page_by_path( $path, OBJECT, 'page' );
		if ( $existing && 'draft' !== $existing->post_status ) {
			update_post_meta( $existing->ID, self::META, $meta );
			Pages::sync_generated( $existing->ID, $def['title'], $def['description'] );
			delete_post_meta( $existing->ID, self::META . '_auto' );
			return $existing->ID;
		}
		if ( $existing && ! Pages::may_republish( $existing ) ) {
			return 0;
		}
		$admins   = get_users(
			array(
				'role'    => 'administrator',
				'number'  => 1,
				'orderby' => 'ID',
				'fields'  => 'ID',
			)
		);
		$postarr  = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $def['title'],
			'post_name'    => basename( $path ),
			'post_content' => $content,
			'post_parent'  => $parent,
			'post_author'  => $admins ? (int) $admins[0] : 0,
		);
		if ( $existing ) {
			$postarr['ID'] = $existing->ID;
		}
		$page_id = $existing ? wp_update_post( $postarr ) : wp_insert_post( $postarr );
		if ( ! $page_id || is_wp_error( $page_id ) ) {
			return 0;
		}
		update_post_meta( $page_id, self::META, $meta );
		update_post_meta( $page_id, Seo::META_DESCRIPTION, $def['description'] );
		delete_post_meta( $page_id, Pages::RETIRED_META );
		Pages::sync_generated( $page_id, $def['title'], $def['description'] );
		return $page_id;
	}

	/** ['index'|'entity', type, id?] for the current page, or null. */
	public static function current() {
		if ( ! is_page() ) {
			return null;
		}
		return self::parse( (string) get_post_meta( get_queried_object_id(), self::META, true ) );
	}

	/** Whether a page's entry still exists; with null, whether the entity data loaded at all. */
	public static function knows( $meta ) {
		return null === $meta ? ! empty( self::data()['crops'] ) : null !== self::parse( $meta );
	}

	/** ['data'], ['prices'], ['giftchart'], ['index', type] or ['entity', type, id] for a page's meta value, or null. */
	public static function parse( $meta ) {
		$part = explode( ':', $meta );
		if ( 'data' === $part[0] || 'prices' === $part[0] || 'giftchart' === $part[0] ) {
			return array( $part[0] );
		}
		if ( 'index' === $part[0] && isset( $part[1], self::types()[ $part[1] ] ) ) {
			return array( 'index', $part[1] );
		}
		if ( 'entity' === $part[0] && isset( $part[1], $part[2], self::data()[ $part[1] ][ $part[2] ] ) ) {
			return array( 'entity', $part[1], $part[2] );
		}
		return null;
	}

	/** Permalink of an entity page, or '' when it isn't published. */
	public static function url( $type, $id ) {
		$types = self::types();
		if ( ! isset( $types[ $type ] ) ) {
			return '';
		}
		return Pages::url( $types[ $type ]['slug'] . ( $id ? '/' . $id : '' ) );
	}

	/* ---------- Rendering ---------- */

	public static function entity_shortcode( $atts ) {
		$atts  = shortcode_atts( array( 'type' => '', 'id' => '' ), $atts, 'stardew_entity' );
		$type  = $atts['type'];
		$id    = $atts['id'];
		$data  = self::data();
		$types = self::types();
		if ( ! isset( $types[ $type ], $data[ $type ][ $id ] ) ) {
			return '';
		}
		$file  = STARDEW_TOOLS_DIR . 'includes/entity-templates/' . $types[ $type ]['template'] . '.php';
		if ( ! file_exists( $file ) ) {
			return '';
		}
		return self::render( $file, $type, $id, $data );
	}

	public static function index_shortcode( $atts ) {
		$atts  = shortcode_atts( array( 'type' => '' ), $atts, 'stardew_entity_index' );
		$type  = $atts['type'];
		$file  = STARDEW_TOOLS_DIR . 'includes/entity-templates/index-' . $type . '.php';
		if ( ! isset( self::types()[ $type ] ) || ! file_exists( $file ) ) {
			return '';
		}
		return self::render( $file, $type, '', self::data() );
	}

	private static function render( $file, $type, $id, $data ) {
		$e        = $id ? $data[ $type ][ $id ] : null;
		$all      = $data;
		$version  = Config::get( 'game_version' );
		$sets     = self::data_sets( $type );
		$checked  = Release::updated_on( get_the_ID(), Data::modified( '2026-10-10', $sets, self::UPDATED ) );
		$data_checked = Data::checked( $sets );
		$tool_url = function ( $tool ) {
			return Tools::url( $tool );
		};
		$ent_url  = function ( $t, $i ) {
			return self::url( $t, $i );
		};
		$guide_url = function ( $gid ) {
			return Guides::guide_url( $gid );
		};
		$gold     = function ( $n ) {
			return number_format( (float) $n ) . 'g';
		};
		$link     = function ( $t, $i, $text ) {
			$url = self::url( $t, $i );
			return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
		};
		ob_start();
		echo '<div class="entity" data-entity="' . esc_attr( $type . ( $id ? ':' . $id : '' ) ) . '">';
		?>
		<p class="guide-byline"><span>By <a href="<?php echo esc_url( home_url( '/about/' ) ); ?>" rel="author"><?php echo esc_html( Config::get( 'author' ) ); ?></a></span> <span>Updated <time datetime="<?php echo esc_attr( $checked ); ?>"><?php echo esc_html( gmdate( 'F j, Y', strtotime( $checked ) ) ); ?></time></span> <span class="badge badge--ok">Verified for Stardew Valley <?php echo esc_html( $version ); ?></span></p>
		<?php
		include $file;
		if ( $id ) {
			$index = self::url( $type, '' );
			?>
		<section class="tool-meta" aria-labelledby="entity-sources">
			<h2 id="entity-sources">Where these numbers come from</h2>
			<?php
			// Name the wiki pages behind this entry, so the note says something about this page.
			$wiki    = 'https://stardewvalleywiki.com/';
			$sources = array();
			if ( ! empty( $e['sources'] ) ) {
				$sources = $e['sources'];
			} elseif ( ! empty( $e['wiki_url'] ) ) {
				$sources = array( $e['wiki_url'], $wiki . 'Crops' );
			} elseif ( 'animals' === $type && ! empty( $e['name'] ) ) {
				$sources = array( $wiki . str_replace( ' ', '_', $e['name'] ), $wiki . 'Animals', $wiki . 'Marnie%27s_Ranch' );
			}
			if ( ! $sources && 'bundles' === $type ) {
				$sources = array( $wiki . 'Bundles', $wiki . 'Remixed_Bundles' );
			} elseif ( ! $sources && 'machines' === $type && ! empty( $e['name'] ) ) {
				$sources = array( $wiki . str_replace( ' ', '_', $e['name'] ), $wiki . 'Artisan_Goods' );
			}
			// The exact version of each wiki page the data was read from, so a reader can see what
			// it said then even if the wiki has been edited since.
			$revisions = Data::revisions( $sets );
			$src_links = array();
			foreach ( $sources as $src ) {
				$title       = str_replace( '_', ' ', rawurldecode( preg_replace( '/#.*$/', '', substr( $src, strlen( $wiki ) ) ) ) );
				$key         = Data::wiki_key( $src );
				$rev         = isset( $revisions[ $key ] ) ? $revisions[ $key ] : 0;
				$src_links[] = '<a href="' . esc_url( $src ) . '" rel="noopener">' . esc_html( $title ) . '</a>' . ( $rev ? ' (<a href="' . esc_url( $wiki . 'mediawiki/index.php?oldid=' . $rev ) . '" rel="noopener">version ' . (int) $rev . '</a>)' : '' );
			}
			$src_links = array_values( array_unique( $src_links ) );
			?>
			<p><?php if ( $src_links ) : ?>Source: the Stardew Valley Wiki pages <?php echo implode( ', ', $src_links ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?>; each value is cross-checked on two wiki sources. A version number opens the page as it was when we read it.<?php else : ?>Source: the <a href="https://stardewvalleywiki.com/" rel="noopener">Stardew Valley Wiki</a>; each value is cross-checked on two wiki sources.<?php endif; ?> Checked <?php echo esc_html( $data_checked ); ?>.<?php echo in_array( $type, self::AUTOLINK_TYPES, true ) ? ' Profit comes from our calculator engine.' : ''; ?> <a href="<?php echo esc_url( home_url( '/methodology/' ) ); ?>">Methodology</a> · <a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Report a wrong number</a><?php echo $index ? ' · <a href="' . esc_url( $index ) . '">' . esc_html( self::types()[ $type ]['short'] ) . '</a>' : ''; ?></p>
		</section>
			<?php
		}
		echo '</div>';
		return ob_get_clean();
	}

	/* ---------- Internal links ---------- */

	/** Hub id => entity type whose reference pages belong on it. */
	const HUB_TYPES = array(
		'crops-and-farming' => 'crops',
		'artisan-goods'     => 'machines',
		'animals'           => 'animals',
	);

	/** Prints a "Reference pages" section on a hub: the index plus a link to every entry. */
	public static function hub_section( $hub_id ) {
		if ( ! isset( self::HUB_TYPES[ $hub_id ] ) ) {
			return;
		}
		$type  = self::HUB_TYPES[ $hub_id ];
		$index = self::url( $type, '' );
		if ( ! $index ) {
			return;
		}
		$links = array();
		foreach ( self::data()[ $type ] as $id => $e ) {
			$url = self::url( $type, $id );
			if ( $url ) {
				$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $e['name'] ) . '</a>';
			}
		}
		echo '<section aria-labelledby="hub-ref"><h2 id="hub-ref">Reference pages</h2>';
		echo '<p><a href="' . esc_url( $index ) . '">' . esc_html( self::types()[ $type ]['title'] ) . '</a>: ' . esc_html( self::types()[ $type ]['blurb'] ) . '</p>';
		echo '<p class="entity-links">' . implode( ' · ', $links ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		echo '</section>';
	}

	const AUTOLINK_MAX = 14;

	/**
	 * Names each sideways-scrolling table box after its table's caption. The templates give every box
	 * the same fallback label, so a screen reader's list of regions showed several identical entries.
	 */
	public static function label_tables( $html ) {
		static $n = 0;
		if ( false === strpos( $html, self::TABLE_LABEL ) ) {
			return $html;
		}
		return preg_replace_callback(
			'#(<div class="table-wrap"[^>]*?) aria-label="' . preg_quote( self::TABLE_LABEL, '#' ) . '"([^>]*>\s*<table[^>]*>\s*<caption)([^>]*)>#',
			function ( $m ) use ( &$n ) {
				if ( preg_match( '/\sid="([^"]+)"/', $m[3], $id ) ) {
					return $m[1] . ' aria-labelledby="' . $id[1] . '"' . $m[2] . $m[3] . '>';
				}
				$id = 'table-cap-' . ( ++$n );
				return $m[1] . ' aria-labelledby="' . $id . '"' . $m[2] . ' id="' . $id . '"' . $m[3] . '>';
			},
			$html
		);
	}

	/**
	 * Links the first mention of each crop, animal and machine name in guide and entity page text
	 * to its page. Headings, tables, existing links and the page's own subject are left alone.
	 */
	public static function autolink( $html ) {
		if ( ! is_page() || ! in_the_loop() || ! is_main_query() || false === strpos( $html, '<' ) ) {
			return $html;
		}
		$post_id = get_queried_object_id();
		$cur     = self::current();
		if ( $cur && ( 'entity' !== $cur[0] || ! in_array( $cur[1], self::AUTOLINK_TYPES, true ) ) ) {
			return $html; // Villager and room pages link their crops themselves ("Golden Pumpkin" is not Pumpkin).
		}
		if ( ! $cur && '' === (string) get_post_meta( $post_id, Guides::META, true ) ) {
			return $html;
		}
		$names = array();
		foreach ( self::data() as $type => $items ) {
			if ( ! is_array( $items ) || ! in_array( $type, self::AUTOLINK_TYPES, true ) ) {
				continue; // game_version, and villager and room names (common words such as "Sandy").
			}
			foreach ( $items as $id => $e ) {
				if ( $cur && $cur[1] === $type && $cur[2] === $id ) {
					continue;
				}
				$url = self::url( $type, $id );
				if ( $url ) {
					$names[ $e['name'] ] = $url;
				}
			}
		}
		if ( ! $names ) {
			return $html;
		}
		uksort(
			$names,
			function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		$pattern = '/\b(' . implode( '|', array_map( 'preg_quote', array_keys( $names ) ) ) . ')(s|es)?\b/i';
		$lookup  = array_change_key_case( $names );

		$prev = libxml_use_internal_errors( true );
		$doc  = new \DOMDocument();
		$doc->loadHTML( '<?xml encoding="utf-8"?><div id="st-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$root = $doc->getElementById( 'st-root' );
		if ( ! $root ) {
			return $html;
		}
		$skip   = array( 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'caption', 'button', 'script', 'style', 'code', 'select', 'label', 'summary' );
		$done   = array();
		$walk   = function ( $node ) use ( &$walk, $skip, $pattern, $lookup, &$done, $doc ) {
			foreach ( iterator_to_array( $node->childNodes ) as $child ) {
				if ( XML_ELEMENT_NODE === $child->nodeType ) {
					if ( ! in_array( strtolower( $child->nodeName ), $skip, true ) && 'entity-links' !== $child->getAttribute( 'class' ) ) {
						$walk( $child );
					}
					continue;
				}
				if ( XML_TEXT_NODE !== $child->nodeType || count( $done ) >= self::AUTOLINK_MAX ) {
					continue;
				}
				$text = $child->nodeValue;
				if ( ! preg_match_all( $pattern, $text, $m, PREG_OFFSET_CAPTURE ) ) {
					continue;
				}
				$frag = $doc->createDocumentFragment();
				$pos  = 0;
				foreach ( $m[0] as $i => $hit ) {
					$key = strtolower( $m[1][ $i ][0] );
					if ( isset( $done[ $key ] ) || ! isset( $lookup[ $key ] ) || count( $done ) >= self::AUTOLINK_MAX ) {
						continue;
					}
					$done[ $key ] = true;
					if ( $hit[1] > $pos ) {
						$frag->appendChild( $doc->createTextNode( substr( $text, $pos, $hit[1] - $pos ) ) );
					}
					$a = $doc->createElement( 'a' );
					$a->setAttribute( 'href', $lookup[ $key ] );
					$a->appendChild( $doc->createTextNode( $hit[0] ) );
					$frag->appendChild( $a );
					$pos = $hit[1] + strlen( $hit[0] );
				}
				if ( $pos > 0 ) {
					if ( $pos < strlen( $text ) ) {
						$frag->appendChild( $doc->createTextNode( substr( $text, $pos ) ) );
					}
					$node->replaceChild( $frag, $child );
				}
			}
		};
		$walk( $root );
		$out = '';
		foreach ( $root->childNodes as $c ) {
			$out .= $doc->saveHTML( $c );
		}
		return $out;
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
			$classes[] = 'is-entity';
			$classes[] = 'is-guide';
		}
		return $classes;
	}

	public static function schema( $graph ) {
		$cur = self::current();
		if ( ! $cur ) {
			return $graph;
		}
		$url = get_permalink( get_queried_object_id() );
		if ( 'data' === $cur[0] ) {
			$def      = self::data_def();
			$graph[]  = array(
				'@type'               => 'Dataset',
				'name'                => $def['title'],
				'description'         => $def['description'],
				'url'                 => $url,
				// Google's Dataset report warns without a license; this is the wiki licence the page itself states.
				'license'             => 'https://creativecommons.org/licenses/by-nc-sa/3.0/',
				'isAccessibleForFree' => true,
				'keywords'            => array( 'Stardew Valley', 'crops', 'farm animals', 'artisan machines', 'profit', 'CSV' ),
				'version'             => Config::get( 'game_version' ),
				'dateModified'        => Release::updated_on( get_queried_object_id(), Data::modified( '2026-10-10' ) ),
				'inLanguage'          => 'en',
				'isBasedOn'           => 'https://stardewvalleywiki.com/',
				'creator'             => Seo::author(),
				'publisher'           => array(
					'@type' => 'Organization',
					'@id'   => home_url( '/' ) . '#organization',
					'name'  => Config::get( 'brand_name' ),
					'url'   => home_url( '/' ),
				),
				'distribution'        => array_map(
					function ( $f ) {
						return array(
							'@type'          => 'DataDownload',
							'name'           => $f,
							'encodingFormat' => 'text/csv',
							'contentUrl'     => self::csv_url( $f ),
						);
					},
					array_keys( self::csv_files() )
				),
			);
			return $graph;
		}
		if ( 'prices' === $cur[0] || 'giftchart' === $cur[0] ) {
			$chart = 'giftchart' === $cur[0];
			$def   = $chart ? self::chart_def() : self::prices_def();
			$type  = $chart ? 'villagers' : 'animals';
			$items = array();
			foreach ( array_keys( self::data()[ $type ] ) as $id ) {
				$u = self::url( $type, $id );
				if ( $u ) {
					$items[] = array(
						'@type'    => 'ListItem',
						'position' => count( $items ) + 1,
						'url'      => $u,
					);
				}
			}
			$graph[] = array(
				'@type'        => 'CollectionPage',
				'name'         => $def['title'],
				'description'  => $def['description'],
				'url'          => $url,
				'inLanguage'   => 'en',
				'dateModified' => Release::updated_on( get_queried_object_id(), $chart ? Data::modified( '2026-10-26', array( 'gifts', 'crops', 'fish', 'year-one' ), self::UPDATED ) : Data::modified( '2026-10-21', array( 'animals', 'buildings' ), self::UPDATED ) ),
				'mainEntity'   => array(
					'@type'           => 'ItemList',
					'itemListElement' => $items,
				),
			);
			return $graph;
		}
		if ( 'entity' === $cur[0] ) {
			$def     = self::def( $cur[1], $cur[2] );
			$graph[] = array(
				'@type'            => 'Article',
				'headline'         => $def['title'],
				'description'      => $def['description'],
				'url'              => $url,
				'mainEntityOfPage' => $url,
				'image'            => self::og_image( '' ) ? self::og_image( '' ) : Config::asset( Config::get( 'og_image' ) ),
				'datePublished'    => self::types()[ $cur[1] ]['published'],
				'dateModified'     => Release::updated_on( get_queried_object_id(), Data::modified( '2026-10-10', self::data_sets( $cur[1] ), self::UPDATED ) ),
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
		$def   = self::types()[ $cur[1] ];
		$items = array();
		foreach ( array_keys( self::data()[ $cur[1] ] ) as $id ) {
			$u = self::url( $cur[1], $id );
			if ( $u ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => count( $items ) + 1,
					'url'      => $u,
				);
			}
		}
		$graph[] = array(
			'@type'        => 'CollectionPage',
			'name'         => $def['title'],
			'description'  => $def['description'],
			'url'          => $url,
			'inLanguage'   => 'en',
			'dateModified' => Release::updated_on( get_queried_object_id(), Data::modified( $def['published'], self::data_sets( $cur[1] ), self::UPDATED ) ),
			'mainEntity'   => array(
				'@type'           => 'ItemList',
				'itemListElement' => $items,
			),
		);
		return $graph;
	}
}
