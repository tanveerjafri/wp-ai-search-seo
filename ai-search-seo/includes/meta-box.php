<?php
/**
 * The "AI Search SEO" box on the post and page editor.
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page types offered in the box.
 *
 * @return array
 */
function aiss_page_types() {
	return array(
		''               => __( 'Default', 'ai-search-seo' ),
		'AboutPage'      => __( 'About page', 'ai-search-seo' ),
		'ContactPage'    => __( 'Contact page', 'ai-search-seo' ),
		'FAQPage'        => __( 'FAQ page', 'ai-search-seo' ),
		'CollectionPage' => __( 'Collection or listing page', 'ai-search-seo' ),
		'ProfilePage'    => __( 'Profile page', 'ai-search-seo' ),
		'ItemPage'       => __( 'Single item page', 'ai-search-seo' ),
	);
}

add_action( 'init', function () {
	$fields = array(
		'_aiss_title'     => 'string',
		'_aiss_desc'      => 'string',
		'_aiss_faq'       => 'string',
		'_aiss_page_type' => 'string',
		'_aiss_noindex'   => 'boolean',
	);
	foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
		foreach ( $fields as $key => $kind ) {
			register_post_meta( $type, $key, array(
				'type'          => $kind,
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			) );
		}
	}
}, 20 );

add_action( 'add_meta_boxes', function () {
	if ( ! aiss_full_mode() ) {
		return;
	}
	$types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
	add_meta_box( 'aiss-box', __( 'AI Search SEO', 'ai-search-seo' ), 'aiss_render_box', $types, 'normal', 'low' );
} );

/**
 * Print the box.
 *
 * @param WP_Post $post Post.
 */
function aiss_render_box( $post ) {
	wp_nonce_field( 'aiss_box', 'aiss_box_nonce' );
	$title = (string) get_post_meta( $post->ID, '_aiss_title', true );
	$desc  = (string) get_post_meta( $post->ID, '_aiss_desc', true );
	$faq   = (string) get_post_meta( $post->ID, '_aiss_faq', true );
	$ptype = (string) get_post_meta( $post->ID, '_aiss_page_type', true );
	$noidx = (bool) get_post_meta( $post->ID, '_aiss_noindex', true );
	?>
	<p>
		<label for="aiss_title"><strong><?php esc_html_e( 'SEO title', 'ai-search-seo' ); ?></strong></label><br>
		<input type="text" class="widefat aiss-count" data-max="60" id="aiss_title" name="aiss_title" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php echo esc_attr( aiss_plain( $post->post_title ) ); ?>">
		<span class="description aiss-counter"></span>
	</p>
	<p>
		<label for="aiss_desc"><strong><?php esc_html_e( 'Meta description', 'ai-search-seo' ); ?></strong></label><br>
		<textarea class="widefat aiss-count" data-max="160" rows="2" id="aiss_desc" name="aiss_desc" placeholder="<?php esc_attr_e( 'Leave empty to use the excerpt or the opening words.', 'ai-search-seo' ); ?>"><?php echo esc_textarea( $desc ); ?></textarea>
		<span class="description aiss-counter"></span>
	</p>
	<p>
		<label for="aiss_faq"><strong><?php esc_html_e( 'Questions and answers', 'ai-search-seo' ); ?></strong></label><br>
		<textarea class="widefat code" rows="5" id="aiss_faq" name="aiss_faq" placeholder="<?php echo esc_attr( "Q: How long does a project take?\nA: Most projects take one to two weeks." ); ?>"><?php echo esc_textarea( $faq ); ?></textarea>
		<span class="description"><?php esc_html_e( 'Start each question with Q: and each answer with A:. They are added as FAQ structured data, which AI assistants read. Use the same questions and answers that show on the page.', 'ai-search-seo' ); ?></span>
	</p>
	<p>
		<label for="aiss_page_type"><strong><?php esc_html_e( 'Page type', 'ai-search-seo' ); ?></strong></label>
		<select id="aiss_page_type" name="aiss_page_type">
			<?php foreach ( aiss_page_types() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $ptype, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		&nbsp;
		<label><input type="checkbox" name="aiss_noindex" value="1" <?php checked( $noidx ); ?>> <?php esc_html_e( 'Hide from search engines and llms.txt', 'ai-search-seo' ); ?></label>
	</p>
	<?php
}

add_action( 'save_post', function ( $post_id ) {
	if ( ! isset( $_POST['aiss_box_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aiss_box_nonce'] ) ), 'aiss_box' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$values = array(
		'_aiss_title' => sanitize_text_field( wp_unslash( $_POST['aiss_title'] ?? '' ) ),
		'_aiss_desc'  => sanitize_textarea_field( wp_unslash( $_POST['aiss_desc'] ?? '' ) ),
		'_aiss_faq'   => sanitize_textarea_field( wp_unslash( $_POST['aiss_faq'] ?? '' ) ),
	);
	$ptype = sanitize_text_field( wp_unslash( $_POST['aiss_page_type'] ?? '' ) );
	$values['_aiss_page_type'] = array_key_exists( $ptype, aiss_page_types() ) ? $ptype : '';
	foreach ( $values as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
	if ( empty( $_POST['aiss_noindex'] ) ) {
		delete_post_meta( $post_id, '_aiss_noindex' );
	} else {
		update_post_meta( $post_id, '_aiss_noindex', 1 );
	}
} );
