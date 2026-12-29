<?php
/**
 * Remove the plugin's settings. Per-page fields stay, so nothing is lost if it is installed again.
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'aiss_settings' );
delete_transient( 'aiss_llms' );
delete_transient( 'aiss_llms_full' );
