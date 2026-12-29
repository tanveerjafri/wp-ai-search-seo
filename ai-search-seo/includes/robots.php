<?php
/**
 * robots.txt: AI crawler rules added to the rules WordPress already serves.
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The AI section of robots.txt.
 *
 * A crawler that finds a group with its own name ignores the "User-agent: *" group,
 * so every allowed crawler gets the same admin rules again.
 *
 * @return string
 */
function aiss_robots_rules() {
	$allowed = array();
	$blocked = array();
	foreach ( aiss_bots() as $agent => $info ) {
		if ( aiss_bot_allowed( $agent ) ) {
			$allowed[] = $agent;
		} else {
			$blocked[] = $agent;
		}
	}
	foreach ( aiss_lines( 'extra_block' ) as $agent ) {
		$agent = preg_replace( '/[^A-Za-z0-9._\-\/ ]/', '', $agent );
		if ( '' !== $agent && ! in_array( $agent, $blocked, true ) ) {
			$blocked[] = $agent;
			$allowed   = array_values( array_diff( $allowed, array( $agent ) ) );
		}
	}
	$admin = wp_parse_url( admin_url(), PHP_URL_PATH );
	$out   = "\n# AI Search SEO: AI crawlers\n";
	if ( $allowed ) {
		$out .= '# Allowed: AI search, assistants and the training crawlers you chose to allow.' . "\n";
		foreach ( $allowed as $agent ) {
			$out .= "User-agent: $agent\n";
		}
		$out .= "Allow: /\nDisallow: $admin\nAllow: {$admin}admin-ajax.php\n";
	}
	if ( $blocked ) {
		$out .= "\n# Blocked\n";
		foreach ( $blocked as $agent ) {
			$out .= "User-agent: $agent\n";
		}
		$out .= "Disallow: /\n";
	}
	return (string) apply_filters( 'aiss_robots_rules', $out, $allowed, $blocked );
}

// Runs after WordPress (priority 0 adds the sitemap) so the core rules stay first.
add_filter( 'robots_txt', function ( $output, $public ) {
	if ( ! $public || ! aiss_ai_mode() || ! aiss_get( 'manage_robots' ) ) {
		return $output;
	}
	$output = rtrim( $output ) . "\n" . aiss_robots_rules();
	if ( aiss_get( 'llms' ) ) {
		$output .= "\n# A guide for AI assistants: " . aiss_llms_url() . "\n";
	}
	return $output;
}, 20, 2 );
