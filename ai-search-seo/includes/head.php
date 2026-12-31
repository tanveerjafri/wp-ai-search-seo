<?php
/**
 * Titles, descriptions, canonical links, robots meta and social tags.
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The post that holds this view's SEO fields: the post itself, the front page or the posts page.
 *
 * @return int
 */
function aiss_current_post_id() {
	if ( is_front_page() && 'page' === get_option( 'show_on_front' ) ) {
		return (int) get_option( 'page_on_front' );
	}
	if ( is_home() && ! is_front_page() ) {
		return (int) get_option( 'page_for_posts' );
	}
	if ( is_singular() ) {
		return (int) get_queried_object_id();
	}
	return 0;
}

/**
 * Custom title for this view, or an empty string to keep the WordPress title.
 *
 * @return string
 */
function aiss_custom_title() {
	$id = aiss_current_post_id();
	if ( $id ) {
		$title = trim( (string) get_post_meta( $id, '_aiss_title', true ) );
		if ( '' !== $title ) {
			return $title;
		}
	}
	if ( is_front_page() && '' !== trim( (string) aiss_get( 'home_title' ) ) ) {
		return trim( (string) aiss_get( 'home_title' ) );
	}
	return '';
}

/**
 * Meta description for this view.
 *
 * @return string
 */
function aiss_description() {
	$desc = '';
	$id   = aiss_current_post_id();
	if ( $id ) {
		$desc = (string) get_post_meta( $id, '_aiss_desc', true );
	}
	if ( '' === trim( $desc ) && is_front_page() ) {
		$desc = (string) aiss_get( 'home_desc' );
	}
	if ( '' === trim( $desc ) && $id ) {
		$desc = aiss_post_summary( $id );
	}
	if ( '' === trim( $desc ) && ( is_category() || is_tag() || is_tax() ) ) {
		$desc = term_description();
	}
	if ( '' === trim( $desc ) && ( is_front_page() || is_home() ) ) {
		$desc = get_bloginfo( 'description' );
	}
	return (string) apply_filters( 'aiss_description', aiss_plain( $desc ) );
}

/**
 * Short summary of a post: its SEO description, excerpt or opening words.
 *
 * @param int $id    Post ID.
 * @param int $words Word limit for the fallback.
 * @return string
 */
function aiss_post_summary( $id, $words = 28 ) {
	$post = get_post( $id );
	if ( ! $post ) {
		return '';
	}
	// Next to another SEO plugin this plugin's own box is hidden, so that plugin's description is used.
	$desc = aiss_full_mode() ? (string) get_post_meta( $id, '_aiss_desc', true ) : aiss_other_post_description( $id );
	if ( '' === trim( $desc ) && has_excerpt( $post ) ) {
		$desc = $post->post_excerpt;
	}
	if ( '' === trim( $desc ) ) {
		$desc = wp_trim_words( aiss_plain( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) ), $words, '…' );
	}
	return aiss_plain( $desc );
}

/**
 * A post's meta description as the other active SEO plugin has it.
 *
 * @param int $id Post ID.
 * @return string Empty when unknown or when it still holds that plugin's variables.
 */
function aiss_other_post_description( $id ) {
	$keys = array(
		'Rank Math'         => 'rank_math_description',
		'Yoast SEO'         => '_yoast_wpseo_metadesc',
		'SEOPress'          => '_seopress_titles_desc',
		'The SEO Framework' => '_genesis_description',
	);
	$other = aiss_other_seo_plugin();
	$desc  = '';
	if ( isset( $keys[ $other ] ) ) {
		$desc = (string) get_post_meta( $id, $keys[ $other ], true );
	} elseif ( 'All in One SEO' === $other ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aioseo_posts';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$desc = (string) $wpdb->get_var( $wpdb->prepare( "SELECT description FROM {$table} WHERE post_id = %d", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}
	$desc = aiss_plain( $desc );
	// Leave out text that still holds the plugin's variables, such as %excerpt% or #post_title.
	if ( preg_match( '/%%?[a-z_]+%%?|#[a-z_]+/i', $desc ) ) {
		$desc = '';
	}
	return (string) apply_filters( 'aiss_other_post_description', $desc, $id, $other );
}

/**
 * Canonical URL for this view, or an empty string.
 *
 * @return string
 */
function aiss_canonical() {
	$url   = '';
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	if ( is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( is_singular() ) {
		$url = wp_get_canonical_url();
	} elseif ( is_home() ) {
		$url = get_permalink( (int) get_option( 'page_for_posts' ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		$url  = is_wp_error( $link ) ? '' : $link;
	} elseif ( is_post_type_archive() ) {
		$url = get_post_type_archive_link( get_query_var( 'post_type' ) );
	} elseif ( is_author() ) {
		$url = get_author_posts_url( (int) get_queried_object_id() );
	}
	if ( $url && $paged > 1 && ! is_singular() ) {
		$url = get_pagenum_link( $paged, false );
	}
	return (string) apply_filters( 'aiss_canonical', $url ? $url : '' );
}

/**
 * Title for social tags and schema.
 *
 * @return string
 */
function aiss_social_title() {
	$custom = aiss_custom_title();
	if ( '' !== $custom ) {
		return aiss_plain( $custom );
	}
	if ( is_singular() ) {
		return aiss_plain( get_the_title( get_queried_object_id() ) );
	}
	return aiss_plain( wp_get_document_title() );
}

/**
 * Share image for this view.
 *
 * @return string
 */
function aiss_share_image() {
	$id = aiss_current_post_id();
	if ( $id && has_post_thumbnail( $id ) ) {
		return (string) get_the_post_thumbnail_url( $id, 'large' );
	}
	$img = (string) aiss_get( 'og_image' );
	return '' !== $img ? $img : (string) aiss_get( 'entity_logo' );
}

add_filter( 'pre_get_document_title', function ( $title ) {
	if ( ! aiss_full_mode() ) {
		return $title;
	}
	$custom = aiss_custom_title();
	return '' !== $custom ? $custom : $title;
}, 20 );

add_filter( 'document_title_separator', function ( $sep ) {
	if ( ! aiss_full_mode() ) {
		return $sep;
	}
	$own = trim( (string) aiss_get( 'title_sep' ) );
	return '' !== $own ? $own : $sep;
} );

add_filter( 'wp_robots', function ( $robots ) {
	if ( ! aiss_full_mode() ) {
		return $robots;
	}
	$id = aiss_current_post_id();
	$no = ( $id && get_post_meta( $id, '_aiss_noindex', true ) )
		|| ( is_author() && aiss_get( 'noindex_author' ) )
		|| ( is_date() && aiss_get( 'noindex_date' ) )
		|| is_404();
	if ( $no ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	} elseif ( empty( $robots['noindex'] ) ) {
		$robots['max-image-preview'] = 'large';
		$robots['max-snippet']       = '-1';
	}
	return $robots;
} );

// This plugin prints the canonical link on every view, so WordPress's own singular one goes.
add_action( 'wp', function () {
	if ( aiss_full_mode() ) {
		remove_action( 'wp_head', 'rel_canonical' );
	}
} );

add_action( 'wp_head', function () {
	if ( ! aiss_full_mode() ) {
		return;
	}
	$title = aiss_social_title();
	$desc  = aiss_description();
	$url   = aiss_canonical();
	$image = aiss_share_image();
	$tags  = array();

	if ( '' !== $desc ) {
		$tags[] = '<meta name="description" content="' . esc_attr( $desc ) . '">';
	}
	if ( '' !== $url ) {
		$tags[] = '<link rel="canonical" href="' . esc_url( $url ) . '">';
	}
	$tags[] = '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">';
	$tags[] = '<meta property="og:site_name" content="' . esc_attr( aiss_plain( get_bloginfo( 'name' ) ) ) . '">';
	$tags[] = '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">';
	$tags[] = '<meta property="og:title" content="' . esc_attr( $title ) . '">';
	if ( '' !== $desc ) {
		$tags[] = '<meta property="og:description" content="' . esc_attr( $desc ) . '">';
	}
	if ( '' !== $url ) {
		$tags[] = '<meta property="og:url" content="' . esc_url( $url ) . '">';
	}
	if ( '' !== $image ) {
		$tags[] = '<meta property="og:image" content="' . esc_url( $image ) . '">';
	}
	$tags[] = '<meta name="twitter:card" content="' . ( '' !== $image ? 'summary_large_image' : 'summary' ) . '">';
	$handle = ltrim( trim( (string) aiss_get( 'twitter_site' ) ), '@' );
	if ( '' !== $handle ) {
		$tags[] = '<meta name="twitter:site" content="@' . esc_attr( $handle ) . '">';
	}
	if ( is_singular( 'post' ) ) {
		$id     = get_queried_object_id();
		$tags[] = '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $id ) ) . '">';
		$tags[] = '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c', $id ) ) . '">';
	}

	echo "\n<!-- AI Search SEO -->\n" . implode( "\n", $tags ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each tag is escaped above.
}, 1 );

// Sitemaps: leave out user archives, which rarely help and expose user names.
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return ( 'users' === $name && aiss_full_mode() && aiss_get( 'hide_users_sitemap' ) ) ? false : $provider;
}, 10, 2 );

// Sitemaps: leave out posts marked noindex.
add_filter( 'wp_sitemaps_posts_query_args', function ( $args ) {
	if ( ! aiss_full_mode() ) {
		return $args;
	}
	$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		'relation' => 'OR',
		array( 'key' => '_aiss_noindex', 'compare' => 'NOT EXISTS' ),
		array( 'key' => '_aiss_noindex', 'value' => '1', 'compare' => '!=' ),
	);
	return $args;
} );
