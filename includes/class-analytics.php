<?php
/**
 * Google Analytics 4 (gtag.js) on every public page.
 *
 * Printed first in <head>, as Google asks. The loader is async, so it never blocks rendering.
 * The tag carries data-no-optimize / data-no-defer so LiteSpeed Cache does not combine, defer or
 * delay it. Visitors in Europe and the UK are asked first (assets/js/consent.js).
 * Logged-in editors and admins are not tracked, so the owner's own visits stay out of reports.
 *
 * @package Stardew_Tools
 */

namespace Stardew_Tools;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Analytics {

	const MEASUREMENT_ID = 'G-ZYXVVT76GG';

	/** EEA, United Kingdom and Switzerland, for Google's own consent check. */
	const CONSENT_REGIONS = array( 'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'IS', 'LI', 'NO', 'GB', 'CH' );

	/** Time zones used there, outlying islands and territories included (a JavaScript regex). */
	const CONSENT_ZONES = '^(Europe\\/|Arctic\\/Longyearbyen|Atlantic\\/(Azores|Canary|Faroe|Faeroe|Madeira|Reykjavik|Jan_Mayen)|Africa\\/Ceuta|Asia\\/(Nicosia|Famagusta)|America\\/(Cayenne|Guadeloupe|Marigot|Martinique)|Indian\\/(Mayotte|Reunion)|(GB|Eire|Portugal|Poland|Iceland|CET|EET|MET|WET)(-|$))';

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'head' ), 1 );
	}

	/** Measurement ID, or '' to switch tracking off (filter stardew_tools_ga_id). */
	public static function id() {
		$id = (string) apply_filters( 'stardew_tools_ga_id', self::MEASUREMENT_ID );
		return preg_match( '/^G-[A-Z0-9]{4,20}$/', $id ) ? $id : '';
	}

	/** Whether this request is tracked: not admin screens, previews, feeds or editors' own visits. */
	public static function allowed_here() {
		if ( is_admin() || is_feed() || is_preview() || is_customize_preview() ) {
			return false;
		}
		if ( current_user_can( 'edit_posts' ) ) {
			return false;
		}
		return (bool) apply_filters( 'stardew_tools_ga_allowed', true );
	}

	public static function head() {
		$id = self::id();
		if ( '' === $id || ! self::allowed_here() ) {
			return;
		}
		$js = 'assets/js/consent.js';
		// With AdSense on, Google's own certified consent message asks instead (AdSense > Privacy &
		// messaging, consent mode switched on there) and tells gtag the answer.
		$config = array(
			'id'      => $id,
			'key'     => 'st:consent',
			'cmp'     => (bool) Ads::settings()['load_script'],
			'privacy' => home_url( '/privacy-policy/' ),
			'js'      => add_query_arg( 'ver', STARDEW_TOOLS_VERSION . '.' . filemtime( STARDEW_TOOLS_DIR . $js ), STARDEW_TOOLS_URL . $js ),
		);
		printf(
			"<script data-no-optimize=\"1\" data-no-defer=\"1\">(function(c){%s})(%s);</script>\n",
			self::script(), // phpcs:ignore WordPress.Security.EscapeOutput -- static script below.
			wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG )
		);
	}

	/**
	 * Decides in the browser, because pages are cached for every country alike.
	 * - Time zone in Europe: Google Analytics is not loaded until the visitor accepts (consent.js).
	 * - Elsewhere: it loads at once, unless the visitor rejected it on the privacy page.
	 * - As a second check Google itself treats visitors whose address is in the EEA, the UK or
	 *   Switzerland as "denied" (no cookies) until an answer says otherwise.
	 */
	private static function script() {
		return "var w=window,d=document;w.dataLayer=w.dataLayer||[];w.gtag=function(){w.dataLayer.push(arguments)};" .
			"w.gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',wait_for_update:500,region:" . wp_json_encode( self::CONSENT_REGIONS ) . '});' .
			"try{c.choice=localStorage.getItem(c.key)}catch(e){}" .
			"var z='';try{z=Intl.DateTimeFormat().resolvedOptions().timeZone||''}catch(e){}" .
			'c.ask=!c.cmp&&/' . self::CONSENT_ZONES . '/.test(z);' .
			"c.load=function(){if(c.choice==='yes')w.gtag('consent','update',{analytics_storage:'granted'});if(c.on)return;c.on=1;" .
			"w.gtag('js',new Date());w.gtag('config',c.id);" .
			"var s=d.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id='+c.id;d.head.appendChild(s)};" .
			'w.stConsent=c;' .
			"if(c.cmp){c.choice=null;c.load();return}" .
			"if(c.choice==='yes'||(!c.ask&&c.choice!=='no'))c.load();" .
			"if(c.ask||c.choice||/\\/privacy-policy\\//.test(location.pathname)){var j=d.createElement('script');j.async=true;j.src=c.js;d.head.appendChild(j)}";
	}
}
