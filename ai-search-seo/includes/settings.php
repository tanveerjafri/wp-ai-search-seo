<?php
/**
 * Settings: defaults, reading, and which parts of the plugin are switched on.
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default settings. Everything lives in one option, aiss_settings.
 *
 * @return array
 */
function aiss_defaults() {
	return array(
		// General.
		'title_sep'          => '|',
		'home_title'         => '',
		'home_desc'          => '',
		'og_image'           => '',
		'twitter_site'       => '',
		'noindex_author'     => 1,
		'noindex_date'       => 1,
		'hide_users_sitemap' => 1,
		'coexist'            => 'ai_only', // ai_only | off.
		// Identity.
		'entity_type'        => 'organization', // organization | person | localbusiness.
		'entity_name'        => '',
		'entity_desc'        => '',
		'entity_logo'        => '',
		'entity_email'       => '',
		'entity_phone'       => '',
		'job_title'          => '',
		'knows_about'        => '',
		'street'             => '',
		'city'               => '',
		'region'             => '',
		'postal_code'        => '',
		'country'            => '',
		'price_range'        => '',
		'area_served'        => '',
		'same_as'            => '',
		// AI crawlers.
		'manage_robots'      => 1,
		'bots'               => array(), // bot => allow|block. Missing bots are allowed.
		'extra_block'        => '',      // More user agents to block, one per line.
		// llms.txt.
		'llms'               => 1,
		'llms_full'          => 0,
		'llms_intro'         => '',
		'llms_custom'        => '',
		'llms_types'         => array( 'page', 'post' ),
		'llms_max'           => 100,
	);
}

/**
 * Read one setting, or all of them.
 *
 * @param string|null $key Setting name.
 * @return mixed
 */
function aiss_get( $key = null ) {
	static $cache = null;
	if ( null === $cache || doing_action( 'update_option_aiss_settings' ) ) {
		$saved = get_option( 'aiss_settings', array() );
		$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), aiss_defaults() );
	}
	if ( null === $key ) {
		return $cache;
	}
	return isset( $cache[ $key ] ) ? $cache[ $key ] : null;
}

add_action( 'update_option_aiss_settings', function () {
	aiss_get(); // Refresh the static cache.
	delete_transient( 'aiss_llms' );
	delete_transient( 'aiss_llms_full' );
} );

/**
 * The name of an active SEO plugin, or an empty string.
 *
 * @return string
 */
function aiss_other_seo_plugin() {
	$checks = array(
		'Yoast SEO'         => defined( 'WPSEO_VERSION' ) || defined( 'WPSEO_FILE' ),
		'Rank Math'         => defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ),
		'All in One SEO'    => defined( 'AIOSEO_VERSION' ) || defined( 'AIOSEO_FILE' ) || function_exists( 'aioseo' ),
		'SEOPress'          => defined( 'SEOPRESS_VERSION' ) || class_exists( 'SEOPress' ),
		'The SEO Framework' => defined( 'THE_SEO_FRAMEWORK_VERSION' ),
		'Slim SEO'          => defined( 'SLIM_SEO_VER' ),
		'SmartCrawl'        => defined( 'SMARTCRAWL_VERSION' ),
		'Squirrly SEO'      => defined( 'SQ_VERSION' ),
	);
	$found = '';
	foreach ( $checks as $name => $active ) {
		if ( $active ) {
			$found = $name;
			break;
		}
	}
	return (string) apply_filters( 'aiss_other_seo_plugin', $found );
}

/**
 * Whether this plugin prints titles, meta tags and structured data.
 * With another SEO plugin active, it only handles robots.txt and llms.txt.
 *
 * @return bool
 */
function aiss_full_mode() {
	return (bool) apply_filters( 'aiss_full_mode', '' === aiss_other_seo_plugin() );
}

/**
 * Whether the AI parts (robots.txt rules and llms.txt) run.
 *
 * @return bool
 */
function aiss_ai_mode() {
	return aiss_full_mode() || 'ai_only' === aiss_get( 'coexist' );
}

/**
 * Who runs the site, as the other active SEO plugin has it (Rank Math, Yoast SEO, All in One SEO, SEOPress
 * or The SEO Framework). Other SEO plugins give nothing here, so the site name and tagline are used.
 *
 * Used for llms.txt when that plugin owns the identity settings, so nothing is typed twice.
 *
 * @return array name, desc, email, phone (empty strings when unknown).
 */
function aiss_other_identity() {
	$out = array( 'name' => '', 'desc' => '', 'email' => '', 'phone' => '' );
	$pick = function ( $opts, $keys ) {
		foreach ( (array) $keys as $key ) {
			if ( isset( $opts[ $key ] ) && is_scalar( $opts[ $key ] ) && '' !== trim( (string) $opts[ $key ] ) ) {
				return trim( (string) $opts[ $key ] );
			}
		}
		return '';
	};
	$other = aiss_other_seo_plugin();
	if ( 'Rank Math' === $other ) {
		$opts = (array) get_option( 'rank-math-options-titles', array() );
		$out  = array(
			'name'  => $pick( $opts, array( 'knowledgegraph_name', 'website_name' ) ),
			'desc'  => $pick( $opts, array( 'organization_description', 'homepage_description' ) ),
			'email' => $pick( $opts, array( 'email' ) ),
			'phone' => $pick( $opts, array( 'phone' ) ),
		);
	} elseif ( 'Yoast SEO' === $other ) {
		$opts = (array) get_option( 'wpseo_titles', array() );
		$out  = array(
			'name'  => $pick( $opts, array( 'company_name', 'website_name' ) ),
			'desc'  => $pick( $opts, array( 'org-description', 'metadesc-home-wpseo' ) ),
			'email' => $pick( $opts, array( 'org-email' ) ),
			'phone' => $pick( $opts, array( 'org-phone' ) ),
		);
	} elseif ( 'All in One SEO' === $other ) {
		$all    = json_decode( (string) get_option( 'aioseo_options', '' ), true );
		$schema = isset( $all['searchAppearance']['global']['schema'] ) && is_array( $all['searchAppearance']['global']['schema'] ) ? $all['searchAppearance']['global']['schema'] : array();
		$out    = array(
			'name'  => $pick( $schema, array( 'organizationName', 'personName' ) ),
			'desc'  => $pick( $schema, array( 'organizationDescription' ) ),
			'email' => $pick( $schema, array( 'email' ) ),
			'phone' => $pick( $schema, array( 'phone' ) ),
		);
		// All in One SEO allows smart tags such as #tagline in these fields.
		if ( function_exists( 'aioseo' ) && isset( aioseo()->tags ) && is_object( aioseo()->tags ) && method_exists( aioseo()->tags, 'replaceTags' ) ) {
			$out['name'] = (string) aioseo()->tags->replaceTags( $out['name'] );
			$out['desc'] = (string) aioseo()->tags->replaceTags( $out['desc'] );
		}
		if ( false !== strpos( $out['desc'], '#' ) ) {
			$out['desc'] = '';
		}
	} elseif ( 'SEOPress' === $other ) {
		$social = (array) get_option( 'seopress_social_option_name', array() );
		$titles = (array) get_option( 'seopress_titles_option_name', array() );
		$out    = array(
			'name'  => $pick( $social, array( 'seopress_social_knowledge_name' ) ),
			'desc'  => $pick( $titles, array( 'seopress_titles_home_site_desc' ) ),
			'email' => '',
			'phone' => $pick( $social, array( 'seopress_social_knowledge_phone' ) ),
		);
		if ( false !== strpos( $out['desc'], '%%' ) ) {
			$out['desc'] = '';
		}
	} elseif ( 'The SEO Framework' === $other ) {
		$opts = (array) get_option( 'autodescription-site-settings', array() );
		$out  = array(
			'name'  => $pick( $opts, array( 'knowledge_name' ) ),
			'desc'  => $pick( $opts, array( 'homepage_description' ) ),
			'email' => '',
			'phone' => '',
		);
	}
	$out['email'] = is_email( $out['email'] ) ? $out['email'] : '';
	$out['desc']  = aiss_plain( $out['desc'] );
	// Leave out text that still holds the other plugin's variables, such as %sitename%.
	if ( preg_match( '/%%?[a-z_]+%%?/i', $out['desc'] ) ) {
		$out['desc'] = '';
	}
	return (array) apply_filters( 'aiss_other_identity', $out, $other );
}

/**
 * An Identity value: this plugin's own when it runs in full, otherwise the other SEO plugin's.
 *
 * @param string $key name, desc, email or phone.
 * @return string
 */
function aiss_identity( $key ) {
	$map = array( 'name' => 'entity_name', 'desc' => 'entity_desc', 'email' => 'entity_email', 'phone' => 'entity_phone' );
	// The Identity tab is hidden next to another SEO plugin, so its old values are not used either.
	if ( ! aiss_full_mode() ) {
		$other = aiss_other_identity();
		return isset( $other[ $key ] ) ? (string) $other[ $key ] : '';
	}
	return isset( $map[ $key ] ) ? trim( (string) aiss_get( $map[ $key ] ) ) : '';
}

/**
 * Site name used in schema and social tags.
 *
 * @return string
 */
function aiss_entity_name() {
	$name = trim( (string) aiss_get( 'entity_name' ) );
	return '' !== $name ? $name : aiss_plain( get_bloginfo( 'name' ) );
}

/**
 * Plain text from a string that may hold HTML or entities.
 *
 * @param mixed $text Text.
 * @return string
 */
function aiss_plain( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Non-empty lines from a textarea setting.
 *
 * @param string $key Setting name.
 * @return string[]
 */
function aiss_lines( $key ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) aiss_get( $key ) );
	return array_values( array_filter( array_map( 'trim', $lines ) ) );
}
