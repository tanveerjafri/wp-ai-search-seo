<?php
/**
 * Settings > AI Search SEO.
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabs and the settings each one saves.
 *
 * @return array
 */
function aiss_tabs() {
	$tabs = array(
		'general'  => array( __( 'General', 'ai-search-seo' ), array( 'title_sep', 'home_title', 'home_desc', 'og_image', 'twitter_site', 'noindex_author', 'noindex_date', 'hide_users_sitemap', 'coexist' ) ),
		'identity' => array( __( 'Identity', 'ai-search-seo' ), array( 'entity_type', 'entity_name', 'entity_desc', 'entity_logo', 'entity_email', 'entity_phone', 'job_title', 'knows_about', 'street', 'city', 'region', 'postal_code', 'country', 'price_range', 'area_served', 'same_as' ) ),
		'crawlers' => array( __( 'AI crawlers', 'ai-search-seo' ), array( 'manage_robots', 'bots', 'extra_block' ) ),
		'llms'     => array( 'llms.txt', array( 'llms', 'llms_full', 'llms_intro', 'llms_custom', 'llms_types', 'llms_max' ) ),
		'check'    => array( __( 'Site check', 'ai-search-seo' ), array() ),
	);
	// With another SEO plugin active, it owns titles, meta tags, schema and who runs the site,
	// so those tabs would only repeat its settings. The on/off choice moves to the AI crawlers tab.
	if ( ! aiss_full_mode() ) {
		unset( $tabs['general'], $tabs['identity'] );
		$tabs['crawlers'][1][] = 'coexist';
	}
	return $tabs;
}

add_action( 'admin_init', function () {
	register_setting( 'aiss', 'aiss_settings', array(
		'type'              => 'array',
		'sanitize_callback' => 'aiss_sanitize',
		'default'           => aiss_defaults(),
	) );
} );

/**
 * Keep the other tabs' values and clean the posted tab's values.
 *
 * @param mixed $input Posted values.
 * @return array
 */
function aiss_sanitize( $input ) {
	$current  = aiss_get();
	$input    = is_array( $input ) ? $input : array();
	$tabs     = aiss_tabs();
	$tab      = isset( $input['_tab'], $tabs[ $input['_tab'] ] ) ? $input['_tab'] : '';
	$checkbox = array( 'noindex_author', 'noindex_date', 'hide_users_sitemap', 'manage_robots', 'llms', 'llms_full' );
	$textarea = array( 'entity_desc', 'knows_about', 'same_as', 'extra_block', 'llms_intro', 'llms_custom', 'home_desc' );
	$urls     = array( 'og_image', 'entity_logo' );
	if ( '' === $tab ) {
		// Saved from code rather than the settings page: keep known keys only.
		return array_intersect_key( wp_parse_args( $input, $current ), aiss_defaults() );
	}
	foreach ( $tabs[ $tab ][1] as $key ) {
		$value = isset( $input[ $key ] ) ? $input[ $key ] : null;
		if ( in_array( $key, $checkbox, true ) ) {
			$current[ $key ] = empty( $value ) ? 0 : 1;
		} elseif ( in_array( $key, $urls, true ) ) {
			$current[ $key ] = esc_url_raw( (string) $value );
		} elseif ( 'same_as' === $key ) {
			$lines           = preg_split( '/\r\n|\r|\n/', (string) $value );
			$current[ $key ] = implode( "\n", array_filter( array_map( 'esc_url_raw', array_map( 'trim', $lines ) ) ) );
		} elseif ( 'llms_custom' === $key ) {
			$current[ $key ] = sanitize_textarea_field( (string) $value );
		} elseif ( in_array( $key, $textarea, true ) ) {
			$current[ $key ] = sanitize_textarea_field( (string) $value );
		} elseif ( 'entity_email' === $key ) {
			$current[ $key ] = sanitize_email( (string) $value );
		} elseif ( 'entity_type' === $key ) {
			$current[ $key ] = in_array( $value, array( 'organization', 'person', 'localbusiness' ), true ) ? $value : 'organization';
		} elseif ( 'coexist' === $key ) {
			$current[ $key ] = 'off' === $value ? 'off' : 'ai_only';
		} elseif ( 'bots' === $key ) {
			$rules = array();
			foreach ( array_keys( aiss_bots() ) as $agent ) {
				$rules[ $agent ] = ( isset( $value[ $agent ] ) && 'block' === $value[ $agent ] ) ? 'block' : 'allow';
			}
			$current[ $key ] = $rules;
		} elseif ( 'llms_types' === $key ) {
			$public          = get_post_types( array( 'public' => true ) );
			$current[ $key ] = array_values( array_intersect( (array) $value, $public ) );
		} elseif ( 'llms_max' === $key ) {
			$current[ $key ] = max( 1, min( 500, absint( $value ) ) );
		} elseif ( 'twitter_site' === $key ) {
			$current[ $key ] = preg_replace( '/[^A-Za-z0-9_]/', '', (string) $value );
		} else {
			$current[ $key ] = sanitize_text_field( (string) $value );
		}
	}
	unset( $current['_tab'] );
	return $current;
}

add_action( 'admin_menu', function () {
	$hook = add_options_page( __( 'AI Search SEO', 'ai-search-seo' ), __( 'AI Search SEO', 'ai-search-seo' ), 'manage_options', 'ai-search-seo', 'aiss_render_page' );
	add_action( 'admin_print_scripts-' . $hook, function () {
		wp_enqueue_media();
	} );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( 'settings_page_ai-search-seo' === $hook || ( $screen && 'post' === $screen->base ) ) {
		wp_enqueue_script( 'aiss-admin', AISS_URL . 'assets/admin.js', array( 'jquery' ), AISS_VERSION, true );
		wp_enqueue_style( 'aiss-admin', AISS_URL . 'assets/admin.css', array(), AISS_VERSION );
	}
} );

/**
 * Field name inside the settings array.
 *
 * @param string $key Setting.
 * @return string
 */
function aiss_name( $key ) {
	return 'aiss_settings[' . $key . ']';
}

/**
 * Text input row.
 *
 * @param string $key   Setting.
 * @param string $label Label.
 * @param string $help  Help text.
 * @param string $type  Input type.
 */
function aiss_text_row( $key, $label, $help = '', $type = 'text' ) {
	?>
	<tr>
		<th scope="row"><label for="aiss-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input type="<?php echo esc_attr( $type ); ?>" class="regular-text" id="aiss-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( aiss_name( $key ) ); ?>" value="<?php echo esc_attr( (string) aiss_get( $key ) ); ?>">
			<?php if ( $help ) : ?><p class="description"><?php echo esc_html( $help ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * Textarea row.
 *
 * @param string $key   Setting.
 * @param string $label Label.
 * @param string $help  Help text.
 * @param int    $rows  Rows.
 */
function aiss_textarea_row( $key, $label, $help = '', $rows = 3 ) {
	?>
	<tr>
		<th scope="row"><label for="aiss-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<textarea class="large-text" rows="<?php echo (int) $rows; ?>" id="aiss-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( aiss_name( $key ) ); ?>"><?php echo esc_textarea( (string) aiss_get( $key ) ); ?></textarea>
			<?php if ( $help ) : ?><p class="description"><?php echo esc_html( $help ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * Checkbox row.
 *
 * @param string $key   Setting.
 * @param string $label Row label.
 * @param string $text  Checkbox text.
 */
function aiss_checkbox_row( $key, $label, $text ) {
	?>
	<tr>
		<th scope="row"><?php echo esc_html( $label ); ?></th>
		<td><label><input type="checkbox" name="<?php echo esc_attr( aiss_name( $key ) ); ?>" value="1" <?php checked( (bool) aiss_get( $key ) ); ?>> <?php echo esc_html( $text ); ?></label></td>
	</tr>
	<?php
}

/**
 * Image picker row.
 *
 * @param string $key   Setting.
 * @param string $label Label.
 * @param string $help  Help text.
 */
function aiss_image_row( $key, $label, $help = '' ) {
	$value = (string) aiss_get( $key );
	?>
	<tr>
		<th scope="row"><label for="aiss-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td class="aiss-image">
			<input type="url" class="regular-text" id="aiss-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( aiss_name( $key ) ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<button type="button" class="button aiss-pick"><?php esc_html_e( 'Choose image', 'ai-search-seo' ); ?></button>
			<div class="aiss-preview"><?php if ( $value ) : ?><img src="<?php echo esc_url( $value ); ?>" alt=""><?php endif; ?></div>
			<?php if ( $help ) : ?><p class="description"><?php echo esc_html( $help ); ?></p><?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * Print the settings page.
 */
function aiss_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs = aiss_tabs();
	$first = (string) key( $tabs );
	$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $first; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$tab   = isset( $tabs[ $tab ] ) ? $tab : $first;
	$other = aiss_other_seo_plugin();
	?>
	<div class="wrap aiss-wrap">
		<h1><?php esc_html_e( 'AI Search SEO', 'ai-search-seo' ); ?></h1>
		<?php if ( '' !== $other ) : ?>
			<div class="notice notice-info inline"><p>
				<?php
				/* translators: %s: other SEO plugin. */
				echo esc_html( sprintf( __( '%s is active, so it keeps handling titles, meta tags and schema. Its own settings are used for who runs the site, so this plugin shows only the AI crawler rules and llms.txt.', 'ai-search-seo' ), $other ) );
				?>
			</p></div>
		<?php endif; ?>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $tabs as $slug => $info ) : ?>
				<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'ai-search-seo', 'tab' => $slug ), admin_url( 'options-general.php' ) ) ); ?>" class="nav-tab <?php echo $slug === $tab ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $info[0] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php if ( 'check' === $tab ) : ?>
			<?php aiss_render_check(); ?>
		<?php else : ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'aiss' ); ?>
				<input type="hidden" name="<?php echo esc_attr( aiss_name( '_tab' ) ); ?>" value="<?php echo esc_attr( $tab ); ?>">
				<table class="form-table" role="presentation">
					<?php call_user_func( 'aiss_tab_' . $tab ); ?>
				</table>
				<?php submit_button(); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/** General tab. */
function aiss_tab_general() {
	aiss_text_row( 'home_title', __( 'Homepage title', 'ai-search-seo' ), __( 'Leave empty to use the site title and tagline.', 'ai-search-seo' ) );
	aiss_textarea_row( 'home_desc', __( 'Homepage description', 'ai-search-seo' ), __( 'One or two sentences on what the site offers and who it is for. Leave empty to use the tagline.', 'ai-search-seo' ), 2 );
	aiss_text_row( 'title_sep', __( 'Title separator', 'ai-search-seo' ), __( 'Shown between the page title and the site name, for example | or –.', 'ai-search-seo' ) );
	aiss_image_row( 'og_image', __( 'Default share image', 'ai-search-seo' ), __( 'Used when a page has no featured image. 1200 × 630 pixels works best.', 'ai-search-seo' ) );
	aiss_text_row( 'twitter_site', __( 'X (Twitter) username', 'ai-search-seo' ), __( 'Without the @.', 'ai-search-seo' ) );
	aiss_checkbox_row( 'noindex_author', __( 'Author archives', 'ai-search-seo' ), __( 'Hide author archives from search engines', 'ai-search-seo' ) );
	aiss_checkbox_row( 'noindex_date', __( 'Date archives', 'ai-search-seo' ), __( 'Hide date archives from search engines', 'ai-search-seo' ) );
	aiss_checkbox_row( 'hide_users_sitemap', __( 'Sitemap', 'ai-search-seo' ), __( 'Leave user pages out of the sitemap', 'ai-search-seo' ) );
	aiss_coexist_row();
}

/** The choice of what to do next to another SEO plugin. */
function aiss_coexist_row() {
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'With another SEO plugin', 'ai-search-seo' ); ?></th>
		<td>
			<label><input type="radio" name="<?php echo esc_attr( aiss_name( 'coexist' ) ); ?>" value="ai_only" <?php checked( aiss_get( 'coexist' ), 'ai_only' ); ?>> <?php esc_html_e( 'Keep adding the AI crawler rules and llms.txt', 'ai-search-seo' ); ?></label><br>
			<label><input type="radio" name="<?php echo esc_attr( aiss_name( 'coexist' ) ); ?>" value="off" <?php checked( aiss_get( 'coexist' ), 'off' ); ?>> <?php esc_html_e( 'Switch this plugin off completely', 'ai-search-seo' ); ?></label>
			<p class="description"><?php esc_html_e( 'With Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, Slim SEO, SmartCrawl or Squirrly SEO active, titles, meta tags and schema always stay with that plugin.', 'ai-search-seo' ); ?></p>
		</td>
	</tr>
	<?php
}

/** Identity tab. */
function aiss_tab_identity() {
	$type = aiss_get( 'entity_type' );
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'The site belongs to', 'ai-search-seo' ); ?></th>
		<td class="aiss-entity">
			<label><input type="radio" name="<?php echo esc_attr( aiss_name( 'entity_type' ) ); ?>" value="organization" <?php checked( $type, 'organization' ); ?>> <?php esc_html_e( 'A company or organization', 'ai-search-seo' ); ?></label><br>
			<label><input type="radio" name="<?php echo esc_attr( aiss_name( 'entity_type' ) ); ?>" value="localbusiness" <?php checked( $type, 'localbusiness' ); ?>> <?php esc_html_e( 'A local business with a place customers visit or an area it serves', 'ai-search-seo' ); ?></label><br>
			<label><input type="radio" name="<?php echo esc_attr( aiss_name( 'entity_type' ) ); ?>" value="person" <?php checked( $type, 'person' ); ?>> <?php esc_html_e( 'A person, such as a freelancer, author or creator', 'ai-search-seo' ); ?></label>
		</td>
	</tr>
	<?php
	aiss_text_row( 'entity_name', __( 'Name', 'ai-search-seo' ), __( 'Leave empty to use the site title.', 'ai-search-seo' ) );
	aiss_textarea_row( 'entity_desc', __( 'Short description', 'ai-search-seo' ), __( 'Who you are and what you do, in plain words. AI assistants often quote this.', 'ai-search-seo' ), 3 );
	aiss_image_row( 'entity_logo', __( 'Logo or photo', 'ai-search-seo' ), __( 'A square logo, or a photo for a person.', 'ai-search-seo' ) );
	aiss_text_row( 'entity_email', __( 'Email', 'ai-search-seo' ), '', 'email' );
	aiss_text_row( 'entity_phone', __( 'Phone', 'ai-search-seo' ), __( 'With the country code, for example +44 20 7946 0000.', 'ai-search-seo' ) );
	aiss_text_row( 'job_title', __( 'Job title (person)', 'ai-search-seo' ) );
	aiss_textarea_row( 'knows_about', __( 'Skills and topics (person)', 'ai-search-seo' ), __( 'One per line.', 'ai-search-seo' ), 4 );
	aiss_text_row( 'street', __( 'Street address', 'ai-search-seo' ) );
	aiss_text_row( 'city', __( 'City', 'ai-search-seo' ) );
	aiss_text_row( 'region', __( 'State or region', 'ai-search-seo' ) );
	aiss_text_row( 'postal_code', __( 'Postal code', 'ai-search-seo' ) );
	aiss_text_row( 'country', __( 'Country', 'ai-search-seo' ), __( 'Two-letter code, for example US, GB or PK.', 'ai-search-seo' ) );
	aiss_text_row( 'area_served', __( 'Area served', 'ai-search-seo' ), __( 'For example Worldwide, or Greater Manchester.', 'ai-search-seo' ) );
	aiss_text_row( 'price_range', __( 'Price range (local business)', 'ai-search-seo' ), __( 'For example $$ or From $99.', 'ai-search-seo' ) );
	aiss_textarea_row( 'same_as', __( 'Profiles elsewhere', 'ai-search-seo' ), __( 'One link per line: LinkedIn, Facebook, Instagram, Google Business Profile, directories and marketplaces.', 'ai-search-seo' ), 5 );
}

/** AI crawlers tab. */
function aiss_tab_crawlers() {
	if ( '' !== aiss_other_seo_plugin() ) {
		aiss_coexist_row();
	}
	aiss_checkbox_row( 'manage_robots', __( 'robots.txt', 'ai-search-seo' ), __( 'Add AI crawler rules to robots.txt', 'ai-search-seo' ) );
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Crawlers', 'ai-search-seo' ); ?></th>
		<td>
			<p class="aiss-presets">
				<button type="button" class="button" data-preset="all"><?php esc_html_e( 'Allow all', 'ai-search-seo' ); ?></button>
				<button type="button" class="button" data-preset="no-training"><?php esc_html_e( 'Allow AI search, block training', 'ai-search-seo' ); ?></button>
				<button type="button" class="button" data-preset="none"><?php esc_html_e( 'Block all', 'ai-search-seo' ); ?></button>
			</p>
			<table class="widefat striped aiss-bots">
				<thead><tr><th><?php esc_html_e( 'Crawler', 'ai-search-seo' ); ?></th><th><?php esc_html_e( 'Company', 'ai-search-seo' ); ?></th><th><?php esc_html_e( 'Used for', 'ai-search-seo' ); ?></th><th><?php esc_html_e( 'Access', 'ai-search-seo' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( aiss_bots() as $agent => $info ) : ?>
					<tr data-purpose="<?php echo esc_attr( $info[1] ); ?>">
						<td><code><?php echo esc_html( $agent ); ?></code></td>
						<td><?php echo esc_html( $info[0] ); ?></td>
						<td><strong><?php echo esc_html( aiss_purpose_label( $info[1] ) ); ?></strong><br><span class="description"><?php echo esc_html( $info[2] ); ?></span></td>
						<td>
							<select name="<?php echo esc_attr( aiss_name( 'bots' ) . '[' . $agent . ']' ); ?>">
								<option value="allow" <?php selected( aiss_bot_allowed( $agent ) ); ?>><?php esc_html_e( 'Allow', 'ai-search-seo' ); ?></option>
								<option value="block" <?php selected( ! aiss_bot_allowed( $agent ) ); ?>><?php esc_html_e( 'Block', 'ai-search-seo' ); ?></option>
							</select>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'Blocking a search or user-request crawler keeps the site out of that assistant\'s answers. Blocking a training crawler does not. robots.txt is a request that well-behaved crawlers follow; it does not stop crawlers that ignore it.', 'ai-search-seo' ); ?></p>
		</td>
	</tr>
	<?php
	aiss_textarea_row( 'extra_block', __( 'Also block', 'ai-search-seo' ), __( 'More crawler names to block, one per line.', 'ai-search-seo' ), 3 );
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Preview', 'ai-search-seo' ); ?></th>
		<td><a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( home_url( '/robots.txt' ) ); ?></a></td>
	</tr>
	<?php
}

/** llms.txt tab. */
function aiss_tab_llms() {
	aiss_checkbox_row( 'llms', 'llms.txt', __( 'Serve /llms.txt, a short guide to the site for AI assistants', 'ai-search-seo' ) );
	aiss_checkbox_row( 'llms_full', 'llms-full.txt', __( 'Also serve /llms-full.txt with the text of each page', 'ai-search-seo' ) );
	aiss_textarea_row( 'llms_intro', __( 'Summary', 'ai-search-seo' ), ( aiss_full_mode() ? __( 'The opening lines of llms.txt. Leave empty to use the description from the Identity tab.', 'ai-search-seo' ) : sprintf( /* translators: %s: other SEO plugin. */ __( 'The opening lines of llms.txt. Leave empty to use the description set in %s, or the tagline.', 'ai-search-seo' ), aiss_other_seo_plugin() ) ), 3 );
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Include', 'ai-search-seo' ); ?></th>
		<td>
			<?php foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) : ?>
				<?php
				if ( 'attachment' === $type->name ) {
					continue;
				}
				?>
				<label><input type="checkbox" name="<?php echo esc_attr( aiss_name( 'llms_types' ) ); ?>[]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) aiss_get( 'llms_types' ), true ) ); ?>> <?php echo esc_html( $type->labels->name ); ?></label><br>
			<?php endforeach; ?>
			<p class="description"><?php esc_html_e( 'Pages marked "Hide from search engines and llms.txt" are left out.', 'ai-search-seo' ); ?></p>
		</td>
	</tr>
	<?php
	aiss_text_row( 'llms_max', __( 'Most items per type', 'ai-search-seo' ), '', 'number' );
	aiss_textarea_row( 'llms_custom', __( 'Write your own', 'ai-search-seo' ), __( 'Replaces the automatic llms.txt. Leave empty to build it from your content.', 'ai-search-seo' ), 10 );
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Preview', 'ai-search-seo' ); ?></th>
		<td>
			<?php if ( get_option( 'blog_public' ) ) : ?>
				<a href="<?php echo esc_url( aiss_llms_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( aiss_llms_url() ); ?></a>
			<?php else : ?>
				<?php esc_html_e( 'llms.txt is off while Settings > Reading asks search engines not to index the site.', 'ai-search-seo' ); ?>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/** Site check tab. */
function aiss_render_check() {
	$icons = array( 'pass' => 'yes-alt', 'warn' => 'warning', 'fail' => 'dismiss' );
	echo '<table class="widefat striped aiss-check"><tbody>';
	foreach ( aiss_site_check() as $row ) {
		printf(
			'<tr class="aiss-%1$s"><td><span class="dashicons dashicons-%2$s"></span></td><th>%3$s</th><td>%4$s</td></tr>',
			esc_attr( $row['status'] ),
			esc_attr( $icons[ $row['status'] ] ),
			esc_html( $row['label'] ),
			esc_html( $row['detail'] )
		);
	}
	echo '</tbody></table>';
}
