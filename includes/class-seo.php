<?php
/**
 * SEO foundation: titles, meta descriptions, canonical, robots, Open Graph, Twitter cards,
 * JSON-LD and sitemap/robots.txt tweaks. Steps aside when Yoast or Rank Math is active so
 * tags are never printed twice.
 *
 * @package Stardew_Tools
 */

namespace Stardew_Tools;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Seo {

	const META_DESCRIPTION = '_stardew_tools_description';
	const META_NOINDEX     = '_stardew_tools_noindex';
	const TITLE_MAX        = 60;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'sitemap_providers' ), 10, 2 );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'sitemap_exclude_noindex' ) );
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 10, 2 );
		// Priority 1: before core's redirect_canonical turns ?author=1 into /author/<username>/.
		add_action( 'template_redirect', array( __CLASS__, 'block_author_enumeration' ), 1 );
		add_filter( 'rest_endpoints', array( __CLASS__, 'hide_user_endpoints' ) );
		add_action( 'template_redirect', array( __CLASS__, 'crawl_hygiene' ), 2 );
		add_filter( 'wp_sitemaps_posts_entry', array( __CLASS__, 'sitemap_lastmod' ), 10, 2 );
		add_filter( 'oembed_response_data', array( __CLASS__, 'oembed_data' ) );

		if ( self::other_seo_plugin_active() ) {
			return;
		}
		add_filter( 'pre_get_document_title', array( __CLASS__, 'document_title' ), 20 );
		add_filter( 'document_title_separator', array( __CLASS__, 'separator' ) );
		add_filter( 'document_title_parts', array( __CLASS__, 'title_parts' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_action( 'wp_head', array( __CLASS__, 'meta_tags' ), 3 );
		add_action( 'wp_head', array( __CLASS__, 'json_ld' ), 30 );
	}

	public static function other_seo_plugin_active() {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' );
	}

	public static function register_meta() {
		foreach ( array( 'page', 'post' ) as $type ) {
			register_post_meta(
				$type,
				self::META_DESCRIPTION,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
			register_post_meta(
				$type,
				self::META_NOINDEX,
				array(
					'type'          => 'boolean',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}

	/* ---------- Titles ---------- */

	public static function document_title( $title ) {
		if ( is_front_page() ) {
			return Config::get( 'home_title' );
		}
		return $title;
	}

	public static function separator() {
		return '|';
	}

	public static function title_parts( $parts ) {
		unset( $parts['tagline'] );
		if ( is_404() ) {
			$parts['title'] = 'Page Not Found';
		}
		$parts['site'] = Config::get( 'brand_name' );
		// Google cuts titles near 60 characters, which would cut the end of a long page title.
		// Such pages drop the brand; it is still in og:site_name and the Organization schema.
		if ( isset( $parts['title'] ) && mb_strlen( wp_strip_all_tags( html_entity_decode( $parts['title'] ) ) . ' | ' . $parts['site'] ) > self::TITLE_MAX ) {
			unset( $parts['site'] );
		}
		return $parts;
	}

	/* ---------- Description, canonical, social ---------- */

	public static function description() {
		if ( is_front_page() ) {
			$custom = is_page() ? get_post_meta( get_queried_object_id(), self::META_DESCRIPTION, true ) : '';
			return $custom ? $custom : Config::get( 'meta_description' );
		}
		if ( is_singular() ) {
			$id     = get_queried_object_id();
			$custom = get_post_meta( $id, self::META_DESCRIPTION, true );
			if ( $custom ) {
				return $custom;
			}
			$post = get_post( $id );
			$text = has_excerpt( $id ) ? $post->post_excerpt : $post->post_content;
			$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $text ) ) ) );
			if ( '' !== $text ) {
				return self::trim_words( $text, 155 );
			}
		}
		return Config::get( 'meta_description' );
	}

	/** Cut at a word boundary to at most $max characters, adding an ellipsis when cut. */
	public static function trim_words( $text, $max ) {
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut   = mb_substr( $text, 0, $max - 1 );
		$space = mb_strrpos( $cut, ' ' );
		if ( false !== $space && $space > $max * 0.6 ) {
			$cut = mb_substr( $cut, 0, $space );
		}
		return rtrim( $cut, " ,.;:-" ) . '…';
	}

	public static function canonical_url() {
		if ( is_front_page() ) {
			return home_url( '/' );
		}
		if ( is_singular() ) {
			return wp_get_canonical_url();
		}
		return '';
	}

	public static function meta_tags() {
		if ( is_404() ) {
			return;
		}
		$desc  = self::description();
		$url   = self::canonical_url();
		$title = wp_get_document_title();
		// Guides and reference pages have their own share image (assets/og/) and are articles.
		$own   = (string) apply_filters( 'stardew_tools_og_image', '' );
		$image = $own ? $own : Config::asset( Config::get( 'og_image' ) );
		$type  = is_front_page() ? 'website' : ( is_singular( 'post' ) || $own ? 'article' : 'website' );

		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $desc ) );
		// Core prints rel=canonical for singular content; add it where core does not.
		if ( $url && is_front_page() && ! is_page() ) {
			printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $url ) );
		}
		$og = array(
			'og:locale'       => 'en_US',
			'og:site_name'    => Config::get( 'brand_name' ),
			'og:type'         => $type,
			'og:title'        => is_front_page() ? Config::get( 'primary_h1' ) : $title,
			'og:description'  => $desc,
			'og:url'          => $url,
			'og:image'        => $image,
			'og:image:width'  => '1200',
			'og:image:height' => '630',
			'og:image:alt'    => $own ? $title : Config::get( 'brand_name' ) . ' — ' . Config::get( 'primary_h1' ),
		);
		foreach ( $og as $property => $content ) {
			if ( '' === $content ) {
				continue;
			}
			printf( "<meta property=\"%s\" content=\"%s\">\n", esc_attr( $property ), esc_attr( $content ) );
		}
		printf( "<meta name=\"twitter:card\" content=\"summary_large_image\">\n" );
	}

	/* ---------- Robots ---------- */

	public static function robots( $robots ) {
		$noindex = is_404() || is_search() || is_author() || is_date() || is_attachment() || is_category() || is_tag() || is_tax();
		if ( is_singular() && get_post_meta( get_queried_object_id(), self::META_NOINDEX, true ) ) {
			$noindex = true;
		}
		if ( $noindex ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}

	public static function robots_txt( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}
		// Search results are not blocked here: they carry noindex, and a robots.txt block would
		// stop crawlers from ever seeing it.
		if ( false !== strpos( $output, "\nSitemap:" ) ) {
			return $output;
		}
		return rtrim( $output ) . "\n\nSitemap: " . esc_url_raw( home_url( '/wp-sitemap.xml' ) ) . "\n";
	}

	/** Author archives add nothing for a one-author site and leak usernames. */
	public static function block_author_enumeration() {
		if ( is_admin() ) {
			return;
		}
		if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/** The REST users list and user lookups (with Gravatar hashes) are for logged-in editors only. */
	public static function hide_user_endpoints( $endpoints ) {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	}

	/**
	 * Send crawlers to one URL per page: feeds (there is no blog, so they are empty) are gone,
	 * /page/N/ on a page goes back to the page, upper-case paths go to the lower-case one, and
	 * empty category or tag archives are 404s.
	 */
	public static function crawl_hygiene() {
		if ( is_admin() ) {
			return;
		}
		if ( is_feed() ) {
			status_header( 410 );
			nocache_headers();
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'X-Robots-Tag: noindex' );
			echo 'This site has no feeds.';
			exit;
		}
		if ( is_singular() && get_query_var( 'paged' ) > 1 ) {
			wp_safe_redirect( get_permalink( get_queried_object_id() ), 301 );
			exit;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		if ( '' !== $path && strtolower( $path ) !== $path && is_singular() ) {
			$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
			wp_safe_redirect( get_permalink( get_queried_object_id() ) . ( '' !== $query ? '?' . $query : '' ), 301 );
			exit;
		}
		if ( ( is_category() || is_tag() ) && ! have_posts() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
		}
	}

	/**
	 * Page text comes from plugin templates and data, so post_modified does not move when a
	 * page changes. Use the newest of post_modified (a hand edit) and the time the rendered page
	 * last changed, which Release::stamp_pages() records per page on each deploy.
	 */
	public static function sitemap_lastmod( $entry, $post ) {
		$stamp = get_post_meta( $post->ID, Release::LASTMOD_META, true );
		if ( $stamp && ( empty( $entry['lastmod'] ) || strtotime( $stamp ) > strtotime( $entry['lastmod'] ) ) ) {
			$entry['lastmod'] = gmdate( 'Y-m-d\TH:i:s+00:00', strtotime( $stamp ) );
		}
		return $entry;
	}

	/** Embeds of a page named the WordPress user; author pages are closed, so leave the name out. */
	public static function oembed_data( $data ) {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}

	/* ---------- Sitemap ---------- */

	public static function sitemap_providers( $provider, $name ) {
		// No author or category pages in the sitemap: one author, and no blog.
		return in_array( $name, array( 'users', 'taxonomies' ), true ) ? false : $provider;
	}

	public static function sitemap_exclude_noindex( $args ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			'relation' => 'OR',
			array(
				'key'     => self::META_NOINDEX,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'   => self::META_NOINDEX,
				'value' => '',
			),
		);
		return $args;
	}

	/* ---------- Structured data ---------- */

	/** @return array[] Schema.org nodes for the current request. */
	public static function schema_graph() {
		$home  = home_url( '/' );
		$brand = Config::get( 'brand_name' );
		$graph = array();

		if ( is_404() ) {
			return $graph;
		}
		if ( is_front_page() ) {
			$graph[] = array(
				'@type'       => 'WebSite',
				'@id'         => $home . '#website',
				'url'         => $home,
				'name'        => $brand,
				'description' => Config::get( 'short_desc' ),
				'inLanguage'  => 'en',
				'publisher'   => array( '@id' => $home . '#organization' ),
			);
		} elseif ( is_singular() ) {
			$graph[] = self::breadcrumb_schema( get_queried_object_id() );
		}
		if ( is_page( 'about' ) ) {
			// The About page is the author's profile: Article bylines link here with rel="author".
			$about   = home_url( '/about/' );
			$graph[] = array(
				'@type'        => 'ProfilePage',
				'@id'          => $about . '#profile',
				'url'          => $about,
				'name'         => wp_get_document_title(),
				'inLanguage'   => 'en',
				'dateModified' => get_post_modified_time( 'c', true, get_queried_object_id() ),
				'mainEntity'   => array_merge(
					self::author(),
					array(
						'jobTitle' => 'Founder',
						'worksFor' => array( '@id' => $home . '#organization' ),
						'knowsAbout' => array( 'Stardew Valley', 'Stardew Valley farming', 'Game data' ),
						'description' => 'Creator of Stardew Tools. Has played Stardew Valley for about two years on PlayStation, mobile and Xbox.',
					)
				),
			);
		}
		// Every page's Article or WebApplication names this node as publisher, and search engines
		// do not follow an @id to another page, so it is printed on every page.
		$graph[] = self::organization();
		return apply_filters( 'stardew_tools_schema_graph', $graph );
	}

	/** The site's Organization node (the publisher of every page). */
	public static function organization() {
		$home = home_url( '/' );
		return array(
			'@type'   => 'Organization',
			'@id'     => $home . '#organization',
			'name'    => Config::get( 'brand_name' ),
			'url'     => $home,
			'logo'    => array(
				'@type'  => 'ImageObject',
				'url'    => Config::asset( 'assets/brand/icon-512.png' ),
				'width'  => 512,
				'height' => 512,
			),
			'email'   => Config::get( 'contact_email' ),
			// No sameAs: the only public profile is the founder's own, and it belongs to the Person.
			'founder' => self::author(),
		);
	}

	/** The author of every page, as a schema.org Person with one id across the site. */
	public static function author() {
		return array(
			'@type'  => 'Person',
			'@id'    => home_url( '/about/' ) . '#author',
			'name'   => Config::get( 'author' ),
			'url'    => home_url( '/about/' ),
			'sameAs' => array( Config::get( 'author_linkedin' ) ),
		);
	}

	/** BreadcrumbList for a page, following its parent pages. */
	public static function breadcrumb_schema( $post_id ) {
		$items = array();
		foreach ( self::breadcrumb_trail( $post_id ) as $i => $crumb ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => html_entity_decode( $crumb['name'], ENT_QUOTES, 'UTF-8' ),
				'item'     => $crumb['url'],
			);
		}
		return array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}

	/** @return array[] List of ['name' => ..., 'url' => ...] from Home to the post. */
	public static function breadcrumb_trail( $post_id ) {
		$trail = array(
			array(
				'name' => 'Home',
				'url'  => home_url( '/' ),
			),
		);
		$ancestors = array_reverse( get_post_ancestors( $post_id ) );
		foreach ( array_merge( $ancestors, array( $post_id ) ) as $id ) {
			$trail[] = array(
				'name' => self::breadcrumb_label( $id ),
				'url'  => get_permalink( $id ),
			);
		}
		return $trail;
	}

	/**
	 * Short crumb name: the plugin's short label for its pages ("Parsnip", "Crops and Farming"),
	 * otherwise the page title, as plain text (no &amp;).
	 */
	public static function breadcrumb_label( $post_id ) {
		$label = apply_filters( 'stardew_tools_breadcrumb_label', '', $post_id );
		if ( '' === $label ) {
			$label = get_the_title( $post_id );
		}
		return html_entity_decode( wp_strip_all_tags( $label ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	public static function json_ld() {
		$graph = self::schema_graph();
		if ( empty( $graph ) ) {
			return;
		}
		$data = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
	}
}
