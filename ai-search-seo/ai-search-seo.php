<?php
/**
 * Plugin Name:       AI Search SEO
 * Plugin URI:        https://github.com/tanveerjafri/wp-ai-search-seo
 * Description:       Lightweight SEO for search engines and AI assistants: titles, descriptions, canonical and social tags, one connected JSON-LD graph, AI crawler rules in robots.txt, /llms.txt and /llms-full.txt, and a site check. Works next to Yoast, Rank Math, AIOSEO or SEOPress by handling only the AI parts.
 * Version:           1.0.3
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Tanveer Jafri
 * Author URI:        https://tanveerjafri.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-search-seo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AISS_VERSION', '1.0.3' );
define( 'AISS_FILE', __FILE__ );
define( 'AISS_DIR', plugin_dir_path( __FILE__ ) );
define( 'AISS_URL', plugin_dir_url( __FILE__ ) );

require_once AISS_DIR . 'includes/settings.php';
require_once AISS_DIR . 'includes/bots.php';
require_once AISS_DIR . 'includes/head.php';
require_once AISS_DIR . 'includes/schema.php';
require_once AISS_DIR . 'includes/robots.php';
require_once AISS_DIR . 'includes/llms.php';
require_once AISS_DIR . 'includes/meta-box.php';
require_once AISS_DIR . 'includes/site-check.php';
require_once AISS_DIR . 'includes/admin.php';

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=ai-search-seo' ) ) . '">' . esc_html__( 'Settings', 'ai-search-seo' ) . '</a>' );
	return $links;
} );
