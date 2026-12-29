<?php
/**
 * Site check: is this site ready for search engines and AI assistants?
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Run the checks.
 *
 * @return array[] Each: array( status: pass|warn|fail, label, detail ).
 */
function aiss_site_check() {
	$checks = array();
	$add    = function ( $status, $label, $detail ) use ( &$checks ) {
		$checks[] = array( 'status' => $status, 'label' => $label, 'detail' => $detail );
	};

	$public = (bool) get_option( 'blog_public' );
	$add(
		$public ? 'pass' : 'fail',
		__( 'Search engines can see the site', 'ai-search-seo' ),
		$public ? __( 'Settings > Reading allows search engines.', 'ai-search-seo' ) : __( 'Settings > Reading asks search engines not to index this site, so robots.txt blocks everyone and llms.txt is off.', 'ai-search-seo' )
	);

	$https = 0 === strpos( home_url(), 'https://' );
	$add( $https ? 'pass' : 'warn', __( 'HTTPS', 'ai-search-seo' ), $https ? __( 'The site address uses HTTPS.', 'ai-search-seo' ) : __( 'The site address does not use HTTPS.', 'ai-search-seo' ) );

	$other = aiss_other_seo_plugin();
	if ( '' !== $other ) {
		$add(
			'pass',
			__( 'Works with your SEO plugin', 'ai-search-seo' ),
			/* translators: %s: name of the other SEO plugin. */
			sprintf( aiss_ai_mode() ? __( '%s handles titles, meta tags and schema. This plugin adds only the AI crawler rules and llms.txt.', 'ai-search-seo' ) : __( '%s is active and this plugin is switched off.', 'ai-search-seo' ), $other )
		);
	}

	$file = ABSPATH . 'robots.txt';
	if ( file_exists( $file ) ) {
		$add( 'fail', __( 'robots.txt', 'ai-search-seo' ), __( 'A robots.txt file sits in the site folder, so WordPress and this plugin cannot add rules to it. Delete or rename it to use the AI crawler rules.', 'ai-search-seo' ) );
	} elseif ( aiss_get( 'manage_robots' ) ) {
		$add( 'pass', __( 'robots.txt', 'ai-search-seo' ), __( 'WordPress serves robots.txt and this plugin adds the AI crawler rules.', 'ai-search-seo' ) );
	} else {
		$add( 'warn', __( 'robots.txt', 'ai-search-seo' ), __( 'AI crawler rules are switched off.', 'ai-search-seo' ) );
	}

	$search_blocked = array();
	foreach ( aiss_bots() as $agent => $info ) {
		if ( 'training' !== $info[1] && ! aiss_bot_allowed( $agent ) ) {
			$search_blocked[] = $agent;
		}
	}
	$add(
		$search_blocked ? 'warn' : 'pass',
		__( 'AI search crawlers', 'ai-search-seo' ),
		$search_blocked
			/* translators: %s: list of crawler names. */
			? sprintf( __( 'These are blocked, so the site cannot appear in their answers: %s.', 'ai-search-seo' ), implode( ', ', $search_blocked ) )
			: __( 'ChatGPT, Claude, Perplexity and other AI search crawlers can read the site.', 'ai-search-seo' )
	);

	$pretty = '' !== (string) get_option( 'permalink_structure' );
	$add( $pretty ? 'pass' : 'warn', __( 'Readable links', 'ai-search-seo' ), $pretty ? __( 'Posts use readable links.', 'ai-search-seo' ) : __( 'Posts use ?p= links. Choose a structure in Settings > Permalinks.', 'ai-search-seo' ) );

	if ( aiss_get( 'llms' ) ) {
		/* translators: %s: llms.txt address. */
		$add( 'pass', 'llms.txt', sprintf( __( 'Served at %s.', 'ai-search-seo' ), aiss_llms_url() ) );
	} else {
		$add( 'warn', 'llms.txt', __( 'llms.txt is switched off.', 'ai-search-seo' ) );
	}

	if ( aiss_full_mode() ) {
		$named = '' !== trim( (string) aiss_get( 'entity_name' ) );
		$logo  = '' !== (string) aiss_get( 'entity_logo' );
		$add(
			$named && $logo ? 'pass' : 'warn',
			__( 'Who runs the site', 'ai-search-seo' ),
			$named && $logo ? __( 'Name and logo are set, so AI assistants can tell who is behind the site.', 'ai-search-seo' ) : __( 'Add a name and a logo or photo on the Identity tab, so AI assistants can tell who is behind the site.', 'ai-search-seo' )
		);
		$same = count( aiss_lines( 'same_as' ) );
		$add(
			$same ? 'pass' : 'warn',
			__( 'Profiles elsewhere', 'ai-search-seo' ),
			/* translators: %d: number of profile links. */
			$same ? sprintf( _n( '%d profile link connects the site to you elsewhere.', '%d profile links connect the site to you elsewhere.', $same, 'ai-search-seo' ), $same ) : __( 'Add links to your profiles (LinkedIn, social, directories) on the Identity tab. AI assistants use them to confirm who you are.', 'ai-search-seo' )
		);
		$share = '' !== (string) aiss_get( 'og_image' ) || $logo;
		$add( $share ? 'pass' : 'warn', __( 'Share image', 'ai-search-seo' ), $share ? __( 'Pages without a featured image still have a share image.', 'ai-search-seo' ) : __( 'Set a default share image on the General tab.', 'ai-search-seo' ) );

		$missing = aiss_count_missing_descriptions();
		$add(
			$missing ? 'warn' : 'pass',
			__( 'Descriptions', 'ai-search-seo' ),
			/* translators: %d: number of pages and posts. */
			$missing ? sprintf( _n( '%d published page or post has no description or excerpt, so its opening words are used.', '%d published pages and posts have no description or excerpt, so their opening words are used.', $missing, 'ai-search-seo' ), $missing ) : __( 'Every published page and post has a description or an excerpt.', 'ai-search-seo' )
		);
	}

	return apply_filters( 'aiss_site_check', $checks );
}

/**
 * Count published pages and posts with neither a description nor an excerpt.
 *
 * @return int
 */
function aiss_count_missing_descriptions() {
	$query = new WP_Query( array(
		'post_type'      => array( 'page', 'post' ),
		'post_status'    => 'publish',
		'posts_per_page' => 500,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array( 'key' => '_aiss_desc', 'compare' => 'NOT EXISTS' ),
		),
	) );
	$count = 0;
	foreach ( $query->posts as $id ) {
		if ( ! has_excerpt( $id ) ) {
			++$count;
		}
	}
	return $count;
}
