<?php
/**
 * /llms.txt and /llms-full.txt: plain-text guides that point AI assistants to the pages that matter.
 *
 * Format: https://llmstxt.org/
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public URL of llms.txt.
 *
 * @param bool $full The full version.
 * @return string
 */
function aiss_llms_url( $full = false ) {
	return home_url( $full ? '/llms-full.txt' : '/llms.txt' );
}

/**
 * Posts to list, newest first per post type, without noindex ones or password-protected ones.
 *
 * @param string $type Post type.
 * @return WP_Post[]
 */
function aiss_llms_posts( $type ) {
	$posts = get_posts( array(
		'post_type'        => $type,
		'post_status'      => 'publish',
		'has_password'     => false,
		'numberposts'      => max( 1, min( 500, (int) aiss_get( 'llms_max' ) ) ),
		'orderby'          => 'page' === $type ? 'menu_order title' : 'date',
		'order'            => 'page' === $type ? 'ASC' : 'DESC',
		'suppress_filters' => false,
		'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'relation' => 'OR',
			array( 'key' => '_aiss_noindex', 'compare' => 'NOT EXISTS' ),
			array( 'key' => '_aiss_noindex', 'value' => '1', 'compare' => '!=' ),
		),
	) );
	return apply_filters( 'aiss_llms_posts', $posts, $type );
}

/**
 * Text of a link line, safe inside Markdown brackets.
 *
 * @param string $text Text.
 * @return string
 */
function aiss_md( $text ) {
	return str_replace( array( '[', ']' ), array( '(', ')' ), aiss_plain( $text ) );
}

/**
 * Build llms.txt, or llms-full.txt with each page's text.
 *
 * @param bool $full The full version.
 * @return string
 */
function aiss_llms_build( $full = false ) {
	$custom = trim( (string) aiss_get( 'llms_custom' ) );
	if ( ! $full && '' !== $custom ) {
		return $custom . "\n";
	}
	$name  = aiss_md( aiss_plain( get_bloginfo( 'name' ) ) );
	$intro = trim( (string) aiss_get( 'llms_intro' ) );
	if ( '' === $intro ) {
		$intro = aiss_identity( 'desc' );
	}
	if ( '' === $intro ) {
		$intro = aiss_plain( get_bloginfo( 'description' ) );
	}

	$out = '# ' . $name . "\n\n";
	if ( '' !== $intro ) {
		$out .= '> ' . preg_replace( '/\s+/', ' ', $intro ) . "\n\n";
	}
	$contact = array_filter( array( aiss_identity( 'email' ), aiss_identity( 'phone' ) ) );
	if ( $contact ) {
		/* translators: %s: email address and phone number. */
		$out .= sprintf( __( 'Contact: %s', 'ai-search-seo' ), implode( ' · ', $contact ) ) . "\n\n";
	}

	$front = (int) get_option( 'page_on_front' );
	foreach ( (array) aiss_get( 'llms_types' ) as $type ) {
		$object = get_post_type_object( $type );
		if ( ! $object || ! $object->public ) {
			continue;
		}
		$posts = aiss_llms_posts( $type );
		if ( ! $posts ) {
			continue;
		}
		$out .= '## ' . aiss_md( $object->labels->name ) . "\n\n";
		foreach ( $posts as $post ) {
			$title = aiss_md( get_the_title( $post ) );
			if ( $post->ID === $front ) {
				$home  = __( 'Home', 'ai-search-seo' );
				$title = ( '' === $title || 0 === strcasecmp( $title, $home ) ) ? $home : $home . ': ' . $title;
			}
			if ( $full ) {
				$text = aiss_plain( strip_shortcodes( do_blocks( $post->post_content ) ) );
				$out .= '### ' . $title . "\n\nURL: " . get_permalink( $post ) . "\n\n" . wp_trim_words( $text, 2000, '…' ) . "\n\n";
			} else {
				$summary = aiss_post_summary( $post->ID, 24 );
				$out    .= '- [' . $title . '](' . get_permalink( $post ) . ')' . ( '' !== $summary ? ': ' . $summary : '' ) . "\n";
			}
		}
		$out .= "\n";
	}

	if ( ! $full ) {
		$out .= '## ' . __( 'Optional', 'ai-search-seo' ) . "\n\n";
		if ( aiss_get( 'llms_full' ) ) {
			$out .= '- [' . __( 'Full text of these pages', 'ai-search-seo' ) . '](' . aiss_llms_url( true ) . ")\n";
		}
		$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( $privacy && 'publish' === get_post_status( $privacy ) ) {
			$out .= '- [' . aiss_md( get_the_title( $privacy ) ) . '](' . get_permalink( $privacy ) . ")\n";
		}
		$out .= '- [' . __( 'Sitemap', 'ai-search-seo' ) . '](' . home_url( '/wp-sitemap.xml' ) . ")\n";
	}

	return (string) apply_filters( 'aiss_llms_txt', $out, $full );
}

/**
 * Cached llms.txt text.
 *
 * @param bool $full The full version.
 * @return string
 */
function aiss_llms_text( $full = false ) {
	$key  = $full ? 'aiss_llms_full' : 'aiss_llms';
	$text = get_transient( $key );
	if ( false === $text ) {
		$text = aiss_llms_build( $full );
		set_transient( $key, $text, DAY_IN_SECONDS );
	}
	return $text;
}

/**
 * Which file this request asks for: '', 'llms' or 'llms_full'.
 *
 * @return string
 */
function aiss_llms_request() {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return '';
	}
	$path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
	$base = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $base . '/llms.txt' === $path ) {
		return 'llms';
	}
	if ( $base . '/llms-full.txt' === $path ) {
		return 'llms_full';
	}
	return '';
}

// Served before WordPress parses the request, so it works with any permalink setting and needs no rewrite rules.
add_filter( 'do_parse_request', function ( $do, $wp ) {
	$file = aiss_llms_request();
	if ( '' === $file || ! aiss_ai_mode() || ! aiss_get( $file ) || ! get_option( 'blog_public' ) ) {
		return $do;
	}
	header( 'Cache-Control: public, max-age=3600' );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	header( 'X-AI-Search-SEO: llms' );
	echo aiss_llms_text( 'llms_full' === $file ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text file.
	exit;
}, 10, 2 );

// Rebuild the files when content changes.
foreach ( array( 'save_post', 'deleted_post', 'trashed_post', 'edited_term' ) as $aiss_hook ) {
	add_action( $aiss_hook, function () {
		delete_transient( 'aiss_llms' );
		delete_transient( 'aiss_llms_full' );
	} );
}
unset( $aiss_hook );

// Rebuild them too when the other SEO plugin's identity settings change, since llms.txt uses them.
foreach ( array( 'rank-math-options-titles', 'wpseo_titles', 'aioseo_options', 'seopress_social_option_name', 'seopress_titles_option_name', 'autodescription-site-settings' ) as $aiss_option ) {
	add_action( 'update_option_' . $aiss_option, function () {
		delete_transient( 'aiss_llms' );
		delete_transient( 'aiss_llms_full' );
	} );
}
unset( $aiss_option );

add_action( 'wp_head', function () {
	if ( aiss_ai_mode() && aiss_get( 'llms' ) && get_option( 'blog_public' ) ) {
		echo '<link rel="alternate" type="text/plain" title="llms.txt" href="' . esc_url( aiss_llms_url() ) . '">' . "\n";
	}
}, 3 );
