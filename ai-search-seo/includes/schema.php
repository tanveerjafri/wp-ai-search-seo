<?php
/**
 * Structured data: one JSON-LD graph per page, with @id links between its parts.
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Questions and answers from a post's FAQ field.
 *
 * The field holds lines that start with "Q:" and "A:". An answer can run over several lines.
 *
 * @param int $id Post ID.
 * @return array[] List of array( question, answer ).
 */
function aiss_faq_pairs( $id ) {
	$raw   = (string) get_post_meta( $id, '_aiss_faq', true );
	$pairs = array();
	$q     = '';
	$a     = '';
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );
		if ( preg_match( '/^Q\s*[:.]\s*(.+)$/i', $line, $m ) ) {
			if ( '' !== $q && '' !== $a ) {
				$pairs[] = array( $q, trim( $a ) );
			}
			$q = trim( $m[1] );
			$a = '';
		} elseif ( preg_match( '/^A\s*[:.]\s*(.*)$/i', $line, $m ) ) {
			$a = $m[1];
		} elseif ( '' !== $line && '' !== $q ) {
			$a .= ' ' . $line;
		}
	}
	if ( '' !== $q && '' !== trim( $a ) ) {
		$pairs[] = array( $q, trim( $a ) );
	}
	return $pairs;
}

/**
 * Breadcrumb trail for this view.
 *
 * @return array[] List of array( name, url ).
 */
function aiss_breadcrumbs() {
	$trail = array( array( __( 'Home', 'ai-search-seo' ), home_url( '/' ) ) );
	$blog  = (int) get_option( 'page_for_posts' );
	if ( is_front_page() ) {
		return $trail;
	}
	if ( is_home() && $blog ) {
		$trail[] = array( aiss_plain( get_the_title( $blog ) ), get_permalink( $blog ) );
	} elseif ( is_singular( 'post' ) ) {
		if ( $blog ) {
			$trail[] = array( aiss_plain( get_the_title( $blog ) ), get_permalink( $blog ) );
		}
		$cats = get_the_category( get_queried_object_id() );
		if ( $cats ) {
			$trail[] = array( aiss_plain( $cats[0]->name ), get_category_link( $cats[0] ) );
		}
		$trail[] = array( aiss_plain( get_the_title() ), get_permalink() );
	} elseif ( is_singular() ) {
		$id   = get_queried_object_id();
		$type = get_post_type_object( get_post_type( $id ) );
		if ( $type && $type->has_archive ) {
			$trail[] = array( aiss_plain( $type->labels->name ), get_post_type_archive_link( $type->name ) );
		}
		foreach ( array_reverse( get_post_ancestors( $id ) ) as $parent ) {
			$trail[] = array( aiss_plain( get_the_title( $parent ) ), get_permalink( $parent ) );
		}
		$trail[] = array( aiss_plain( get_the_title( $id ) ), get_permalink( $id ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $blog && ( is_category() || is_tag() ) ) {
			$trail[] = array( aiss_plain( get_the_title( $blog ) ), get_permalink( $blog ) );
		}
		if ( ! empty( $term->parent ) ) {
			foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $parent ) {
				$trail[] = array( aiss_plain( get_term( $parent )->name ), get_term_link( $parent ) );
			}
		}
		$trail[] = array( aiss_plain( $term->name ), get_term_link( $term ) );
	}
	return apply_filters( 'aiss_breadcrumbs', $trail );
}

/**
 * The site's identity: an Organization, Person or LocalBusiness.
 *
 * @param string $home Home URL.
 * @return array
 */
function aiss_identity_node( $home ) {
	$type = aiss_get( 'entity_type' );
	$node = array(
		'@type' => 'person' === $type ? 'Person' : ( 'localbusiness' === $type ? 'LocalBusiness' : 'Organization' ),
		'@id'   => $home . '#identity',
		'name'  => aiss_entity_name(),
		'url'   => $home,
	);
	$desc = trim( (string) aiss_get( 'entity_desc' ) );
	if ( '' !== $desc ) {
		$node['description'] = $desc;
	}
	$logo = (string) aiss_get( 'entity_logo' );
	if ( '' !== $logo ) {
		$node[ 'Person' === $node['@type'] ? 'image' : 'logo' ] = $logo;
		if ( 'LocalBusiness' === $node['@type'] ) {
			$node['image'] = $logo;
		}
	}
	if ( '' !== aiss_get( 'entity_email' ) ) {
		$node['email'] = 'mailto:' . aiss_get( 'entity_email' );
	}
	if ( '' !== aiss_get( 'entity_phone' ) ) {
		$node['telephone'] = aiss_get( 'entity_phone' );
	}
	$same = aiss_lines( 'same_as' );
	if ( $same ) {
		$node['sameAs'] = $same;
	}
	if ( 'Person' === $node['@type'] ) {
		if ( '' !== aiss_get( 'job_title' ) ) {
			$node['jobTitle'] = aiss_get( 'job_title' );
		}
		$knows = aiss_lines( 'knows_about' );
		if ( $knows ) {
			$node['knowsAbout'] = $knows;
		}
	}
	$address = array_filter( array(
		'streetAddress'   => aiss_get( 'street' ),
		'addressLocality' => aiss_get( 'city' ),
		'addressRegion'   => aiss_get( 'region' ),
		'postalCode'      => aiss_get( 'postal_code' ),
		'addressCountry'  => aiss_get( 'country' ),
	) );
	if ( $address ) {
		$address = array( '@type' => 'PostalAddress' ) + $address;
		$node[ 'Person' === $node['@type'] ? 'homeLocation' : 'address' ] = 'Person' === $node['@type']
			? array( '@type' => 'Place', 'address' => $address )
			: $address;
	}
	if ( 'LocalBusiness' === $node['@type'] && '' !== aiss_get( 'price_range' ) ) {
		$node['priceRange'] = aiss_get( 'price_range' );
	}
	if ( 'Person' !== $node['@type'] && '' !== aiss_get( 'area_served' ) ) {
		$node['areaServed'] = aiss_get( 'area_served' );
	}
	return $node;
}

/**
 * The whole graph for this view.
 *
 * @return array
 */
function aiss_graph() {
	$home  = home_url( '/' );
	$graph = array( aiss_identity_node( $home ) );

	$graph[] = array(
		'@type'           => 'WebSite',
		'@id'             => $home . '#website',
		'url'             => $home,
		'name'            => aiss_plain( get_bloginfo( 'name' ) ),
		'publisher'       => array( '@id' => $home . '#identity' ),
		'inLanguage'      => get_bloginfo( 'language' ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array( '@type' => 'EntryPoint', 'urlTemplate' => $home . '?s={search_term_string}' ),
			'query-input' => 'required name=search_term_string',
		),
	);

	$url = aiss_canonical();
	$id  = aiss_current_post_id();
	if ( '' !== $url ) {
		$type = 'WebPage';
		if ( $id && '' !== (string) get_post_meta( $id, '_aiss_page_type', true ) ) {
			$type = (string) get_post_meta( $id, '_aiss_page_type', true );
		} elseif ( is_home() || is_archive() ) {
			$type = 'CollectionPage';
		}
		$page = array(
			'@type'      => $type,
			'@id'        => $url . '#webpage',
			'url'        => $url,
			'name'       => aiss_social_title(),
			'isPartOf'   => array( '@id' => $home . '#website' ),
			'inLanguage' => get_bloginfo( 'language' ),
		);
		$desc = aiss_description();
		if ( '' !== $desc ) {
			$page['description'] = $desc;
		}
		if ( is_front_page() ) {
			$page['about'] = array( '@id' => $home . '#identity' );
		}
		if ( $id && has_post_thumbnail( $id ) ) {
			$page['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => get_the_post_thumbnail_url( $id, 'full' ) );
		}
		if ( $id ) {
			$page['datePublished'] = get_the_date( 'c', $id );
			$page['dateModified']  = get_the_modified_date( 'c', $id );
		}
		$crumbs = aiss_breadcrumbs();
		if ( count( $crumbs ) > 1 ) {
			$items = array();
			foreach ( array_values( $crumbs ) as $i => $crumb ) {
				$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb[0], 'item' => $crumb[1] );
			}
			$graph[]            = array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items );
			$page['breadcrumb'] = array( '@id' => $url . '#breadcrumb' );
		}
		$graph[] = $page;
	}

	if ( is_singular() && $id ) {
		if ( is_singular( 'post' ) ) {
			$author  = (int) get_post_field( 'post_author', $id );
			$cats    = get_the_category( $id );
			$article = array(
				'@type'            => 'BlogPosting',
				'@id'              => $url . '#article',
				'headline'         => aiss_plain( get_the_title( $id ) ),
				'description'      => aiss_description(),
				'datePublished'    => get_the_date( 'c', $id ),
				'dateModified'     => get_the_modified_date( 'c', $id ),
				'author'           => $author && get_userdata( $author )
					? array(
						'@type' => 'Person',
						'name'  => aiss_plain( get_the_author_meta( 'display_name', $author ) ),
						'url'   => get_author_posts_url( $author ),
					)
					: array( '@id' => $home . '#identity' ),
				'publisher'        => array( '@id' => $home . '#identity' ),
				'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
				'wordCount'        => str_word_count( aiss_plain( get_post_field( 'post_content', $id ) ) ),
				'inLanguage'       => get_bloginfo( 'language' ),
			);
			if ( has_post_thumbnail( $id ) ) {
				$article['image'] = get_the_post_thumbnail_url( $id, 'full' );
			}
			if ( $cats ) {
				$article['articleSection'] = aiss_plain( $cats[0]->name );
			}
			$graph[] = $article;
		}
		$faq = aiss_faq_pairs( $id );
		if ( $faq ) {
			$questions = array();
			foreach ( $faq as $pair ) {
				$questions[] = array(
					'@type'          => 'Question',
					'name'           => $pair[0],
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $pair[1] ),
				);
			}
			$merged = false;
			foreach ( $graph as $i => $node ) {
				if ( 'FAQPage' === $node['@type'] && $url . '#webpage' === $node['@id'] ) {
					$graph[ $i ]['mainEntity'] = $questions; // The page itself is an FAQPage.
					$merged                    = true;
				}
			}
			if ( ! $merged ) {
				$graph[] = array( '@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $questions );
			}
		}
	}

	return array(
		'@context' => 'https://schema.org',
		'@graph'   => apply_filters( 'aiss_schema_graph', $graph ),
	);
}

add_action( 'wp_head', function () {
	if ( ! aiss_full_mode() || is_404() || is_search() ) {
		return;
	}
	$json = wp_json_encode( aiss_graph(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
	if ( $json ) {
		echo '<script type="application/ld+json">' . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with < and > escaped.
	}
}, 2 );
