<?php
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
wp_set_current_user( 1 );
kses_remove_filters();

$dir = '/wordpress/wp-content/nf/';

update_option( 'blogname', 'Northfield Roasters' );
update_option( 'blogdescription', 'Small-batch specialty coffee' );
update_option( 'permalink_structure', '/%postname%/' );

// Clear WordPress's sample content.
wp_delete_post( 1, true );
wp_delete_post( 2, true );

/* ---------- WooCommerce store settings ---------- */
if ( class_exists( 'WC_Install' ) ) {
	WC_Install::create_pages();
}
foreach ( array(
	'woocommerce_coming_soon'            => 'no',
	'woocommerce_store_pages_only'       => 'no',
	'woocommerce_default_country'        => 'US:CA',
	'woocommerce_currency'               => 'USD',
	'woocommerce_calc_taxes'             => 'no',
	'woocommerce_task_list_hidden'       => 'yes',
	'woocommerce_onboarding_profile'     => array( 'skipped' => true ),
	'woocommerce_enable_guest_checkout'  => 'yes',
	'woocommerce_cart_redirect_after_add' => 'no',
	'woocommerce_cod_settings'           => array(
		'enabled'            => 'yes',
		'title'              => 'Demo payment (nothing is charged)',
		'description'        => 'This is a demo store. No payment is taken and nothing ships.',
		'instructions'       => 'Thanks for testing the demo store.',
		'enable_for_methods' => array(),
		'enable_for_virtual' => 'yes',
	),
) as $k => $v ) {
	update_option( $k, $v );
}

// Shipping: free over $40, otherwise a flat $6.
$zone = new WC_Shipping_Zone( 0 );
$free = $zone->add_shipping_method( 'free_shipping' );
update_option( 'woocommerce_free_shipping_' . $free . '_settings', array( 'title' => 'Free shipping', 'requires' => 'min_amount', 'min_amount' => '40', 'ignore_discounts' => 'no' ) );
$flat = $zone->add_shipping_method( 'flat_rate' );
update_option( 'woocommerce_flat_rate_' . $flat . '_settings', array( 'title' => 'Standard shipping', 'tax_status' => 'none', 'cost' => '6' ) );

/* ---------- categories ---------- */
$cats = array();
foreach ( array( 'Single origin' => 'single-origin', 'Blends' => 'blends', 'Decaf' => 'decaf' ) as $name => $slug ) {
	$t             = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
	$cats[ $name ] = is_wp_error( $t ) ? (int) $t->get_error_data() : $t['term_id'];
}

/* ---------- products, with images (from the Shopify CDN) and ACF fields ---------- */
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$cdn = json_decode( (string) file_get_contents( $dir . 'cdn-images.json' ), true ) ?: array();
function nf_sideload( $url, $title ) {
	if ( ! $url ) {
		return 0;
	}
	$tmp = download_url( $url . '&width=1200', 60 );
	if ( is_wp_error( $tmp ) ) {
		error_log( 'Northfield image download failed: ' . $tmp->get_error_message() );
		return 0;
	}
	$id = media_handle_sideload( array( 'name' => sanitize_title( $title ) . '.jpg', 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp );
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $id;
}
/* ---------- tasting notes (custom post type + ACF), photos from the Shopify CDN ---------- */
$note_ids = array();
foreach ( json_decode( file_get_contents( $dir . 'tasting-notes.json' ), true ) as $slug => $n ) {
	$nid = wp_insert_post( array( 'post_type' => 'tasting_note', 'post_status' => 'publish', 'post_title' => $n['name'], 'post_name' => $slug ) );
	update_field( 'field_nf_note_tagline', $n['tagline'], $nid );
	update_field( 'field_nf_note_line', $n['line'], $nid );
	$img = nf_sideload( $cdn[ 'northfield-note-' . $slug ] ?? '', $n['name'] . ' close-up' );
	if ( $img ) {
		update_field( 'field_nf_note_image', $img, $nid );
		set_post_thumbnail( $nid, $img );
	}
	$note_ids[ $slug ] = $nid;
}

$products = json_decode( file_get_contents( $dir . 'products.json' ), true );
foreach ( $products as $i => $p ) {
	$handle  = sanitize_title( remove_accents( $p['name'] ) );
	$img_id  = nf_sideload( $cdn[ $handle ] ?? '', $p['name'] . ' coffee bag' );
	$gallery = array();
	foreach ( (array) ( $cdn[ $handle . '-gallery' ] ?? array() ) as $k => $g ) {
		$gid = nf_sideload( $g, $p['name'] . ' photo ' . ( $k + 2 ) );
		if ( $gid ) {
			$gallery[] = $gid;
		}
	}

	$product = new WC_Product_Simple();
	$product->set_name( $p['name'] );
	$product->set_sku( $p['sku'] );
	$product->set_regular_price( $p['price'] );
	$product->set_short_description( $p['short'] );
	$product->set_description( $p['description'] );
	if ( $img_id ) {
		$product->set_image_id( $img_id );
	}
	if ( $gallery ) {
		$product->set_gallery_image_ids( $gallery );
	}
	$product->set_category_ids( array( $cats[ $p['category'] ] ) );
	$product->set_menu_order( $i );
	$product->set_featured( ! empty( $p['featured'] ) );
	$product->set_weight( '0.25' );
	$product->set_status( 'publish' );
	$id = $product->save();

	update_post_meta( $id, '_nf_color', $p['color'] );
	update_field( 'field_nf_origin', $p['origin'], $id );
	update_field( 'field_nf_process', $p['process'], $id );
	update_field( 'field_nf_altitude', $p['altitude'], $id );
	update_field( 'field_nf_roast', (string) $p['roast'], $id );
	update_field( 'field_nf_notes', $p['notes'], $id );
	$refs = array();
	foreach ( explode( ',', $p['notes'] ) as $note ) {
		$key = sanitize_title( trim( $note ) );
		if ( isset( $note_ids[ $key ] ) ) {
			$refs[] = $note_ids[ $key ];
		}
	}
	update_field( 'field_nf_note_refs', $refs, $id );
}

/* ---------- home page ---------- */
$home = wp_insert_post( array(
	'post_type'    => 'page',
	'post_status'  => 'publish',
	'post_title'   => 'Home',
	'post_content' => file_get_contents( $dir . 'page.html' ),
) );
update_post_meta( $home, '_wp_page_template', 'page-no-title' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );

/* ---------- content pages (custom blocks + core blocks) ---------- */
foreach ( array( 'our-story' => 'Our story', 'cafes' => 'Cafés', 'subscriptions' => 'Subscriptions' ) as $slug => $title ) {
	$pid = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => file_get_contents( $dir . 'pages/' . $slug . '.html' ),
	) );
	update_post_meta( $pid, '_wp_page_template', 'page-no-title' );
}

/* ---------- header and footer (template part overrides) ---------- */
foreach ( array( 'header', 'footer' ) as $part ) {
	$pid = wp_insert_post( array(
		'post_type'    => 'wp_template_part',
		'post_status'  => 'publish',
		'post_name'    => $part,
		'post_title'   => ucfirst( $part ),
		'post_content' => file_get_contents( $dir . $part . '.html' ),
	) );
	wp_set_object_terms( $pid, get_stylesheet(), 'wp_theme' );
	wp_set_object_terms( $pid, $part, 'wp_template_part_area' );
}

/* ---------- WooCommerce page templates built from the Northfield blocks ---------- */
$wrap = function ( $block ) {
	return '<!-- wp:template-part {"slug":"header","area":"header","tagName":"header"} /-->' . "

"
		. '<!-- wp:group {"tagName":"main","className":"nf-main"} -->' . "
" . '<main class="wp-block-group nf-main"><!-- wp:northfield/' . $block . ' /--></main>' . "
" . '<!-- /wp:group -->' . "

"
		. '<!-- wp:template-part {"slug":"footer","area":"footer","tagName":"footer"} /-->';
};
foreach ( array( 'single-product' => 'product-page', 'archive-product' => 'product-archive', 'taxonomy-product_cat' => 'product-archive' ) as $slug => $block ) {
	$tid = wp_insert_post( array(
		'post_type'    => 'wp_template',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => ucwords( str_replace( '-', ' ', $slug ) ),
		'post_content' => $wrap( $block ),
	) );
	wp_set_object_terms( $tid, get_stylesheet(), 'wp_theme' );
}

flush_rewrite_rules();
