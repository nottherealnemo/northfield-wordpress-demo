<?php
/**
 * Plugin Name: Northfield Store
 * Description: ACF coffee fields on WooCommerce products, native Gutenberg blocks for every homepage section
 *              (the WordPress counterpart of the Shopify theme's sections), and the shared motion layer.
 */

/* ---------------------------------------------------------------
 * 1. ACF: the fields staff fill in on every coffee (free ACF).
 * ------------------------------------------------------------- */
add_action( 'acf/init', function () {
	acf_add_local_field_group( array(
		'key'      => 'group_nf_coffee',
		'title'    => 'Coffee details (ACF)',
		'fields'   => array(
			array( 'key' => 'field_nf_origin', 'label' => 'Origin', 'name' => 'origin', 'type' => 'text', 'placeholder' => 'Huila, Colombia' ),
			array( 'key' => 'field_nf_process', 'label' => 'Process', 'name' => 'process', 'type' => 'text', 'placeholder' => 'Washed, Natural, Honey…' ),
			array( 'key' => 'field_nf_altitude', 'label' => 'Altitude', 'name' => 'altitude', 'type' => 'text', 'placeholder' => '1,750 m' ),
			array( 'key' => 'field_nf_roast', 'label' => 'Roast level', 'name' => 'roast_level', 'type' => 'select',
				'choices' => array( '1' => 'Light', '2' => 'Medium', '3' => 'Dark' ), 'default_value' => '2' ),
			array( 'key' => 'field_nf_notes', 'label' => 'Tasting notes', 'name' => 'tasting_notes', 'type' => 'text', 'instructions' => 'Separate notes with commas.' ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'product' ) ) ),
		'position' => 'normal',
	) );
} );

/* Tasting notes: a custom post type with ACF fields, linked from each coffee by an ACF relationship
   field. The WordPress counterpart of the Shopify "Tasting note" metaobject. */
add_action( 'init', function () {
	register_post_type( 'tasting_note', array(
		'label'        => 'Tasting notes',
		'labels'       => array( 'singular_name' => 'Tasting note', 'add_new_item' => 'Add tasting note' ),
		'public'       => false,
		'show_ui'      => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-carrot',
		'supports'     => array( 'title', 'thumbnail' ),
	) );
} );
add_action( 'acf/init', function () {
	acf_add_local_field_group( array(
		'key'      => 'group_nf_note',
		'title'    => 'Tasting note card (ACF)',
		'fields'   => array(
			array( 'key' => 'field_nf_note_tagline', 'label' => 'Tagline', 'name' => 'tagline', 'type' => 'text' ),
			array( 'key' => 'field_nf_note_line', 'label' => 'One-line description', 'name' => 'line', 'type' => 'textarea', 'rows' => 2 ),
			array( 'key' => 'field_nf_note_image', 'label' => 'Ingredient photo', 'name' => 'image', 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'medium' ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'tasting_note' ) ) ),
	) );
	acf_add_local_field_group( array(
		'key'      => 'group_nf_note_refs',
		'title'    => 'Tasting note cards (ACF relationship)',
		'fields'   => array(
			array( 'key' => 'field_nf_note_refs', 'label' => 'Tasting notes to show', 'name' => 'tasting_note_refs', 'type' => 'relationship',
				'post_type' => array( 'tasting_note' ), 'return_format' => 'id', 'max' => 4 ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'product' ) ) ),
		'position' => 'side',
	) );
} );

function northfield_note_cards( $product_id ) {
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}
	$ids = (array) get_field( 'tasting_note_refs', $product_id );
	if ( ! $ids ) {
		return '';
	}
	$color = get_post_meta( $product_id, '_nf_color', true ) ?: '#2b2622';
	$title = get_the_title( $product_id );
	$cards = '';
	foreach ( $ids as $nid ) {
		$img    = get_field( 'image', $nid );
		$cards .= '<article class="note-card"><div class="note-card__top"><span>Northfield Roasters</span><span class="note-card__seal" aria-hidden="true">'
			. '<svg viewBox="0 0 32 32"><ellipse cx="16" cy="16" rx="8" ry="11" transform="rotate(30 16 16)" fill="currentColor"/><path d="M12.5 23 C 15.5 18 13.5 13 19.5 9" stroke="var(--bag)" stroke-width="2" fill="none" stroke-linecap="round"/></svg></span></div>'
			. '<h3>' . esc_html( get_the_title( $nid ) ) . '</h3>'
			. '<p class="note-card__tagline">' . esc_html( get_field( 'tagline', $nid ) ) . '</p>'
			. '<div class="note-card__line"><p>' . esc_html( get_field( 'line', $nid ) ) . '</p>' . nf_icon( 'leaf' ) . '</div>'
			. '<div class="note-card__photo">' . ( $img ? wp_get_attachment_image( $img, 'large', false, array( 'loading' => 'lazy' ) ) : '' )
			. '<span class="note-card__overlay">' . esc_html( $title ) . '<br>Roasted on Tuesday · In your cup by Friday</span></div></article>';
	}
	return '<div class="notes-board" style="--bag:' . esc_attr( $color ) . ';--seal-ink:' . nf_ink( $color ) . '">'
		. '<div class="notes-board__head"><h2>What you&#8217;ll taste</h2><p>Tasting notes are flavours the coffee reminds us of. There&#8217;s nothing added, just the bean, the farm and the roast.</p></div>'
		. '<div class="notes-board__grid">' . $cards . '</div></div>';
}


/* Images live on the Shopify CDN (public, CORS-enabled) so the Playground link stays small. */
function nf_img( $key, $width = 1600 ) {
	static $map = null;
	if ( null === $map ) {
		$map = json_decode( (string) @file_get_contents( WP_CONTENT_DIR . '/nf/cdn-images.json' ), true ) ?: array();
	}
	return isset( $map[ $key ] ) ? $map[ $key ] . '&width=' . (int) $width : '';
}

function nf_pairs( $str ) {
	$out = array();
	foreach ( array_filter( array_map( 'trim', explode( ';;', (string) $str ) ) ) as $row ) {
		$out[] = array_map( 'trim', explode( '|', $row ) );
	}
	return $out;
}

function northfield_roast_meter( $roast ) {
	$labels = array( 1 => 'Light', 2 => 'Medium', 3 => 'Dark' );
	if ( $roast < 1 ) {
		return '<span></span>';
	}
	$out = '<span class="roast" title="' . esc_attr( $labels[ $roast ] . ' roast' ) . '">';
	for ( $i = 1; $i <= 3; $i++ ) {
		$out .= '<i class="' . ( $i <= $roast ? 'on' : '' ) . '"></i>';
	}
	return $out . '<b>' . esc_html( $labels[ $roast ] ) . '</b></span>';
}

function northfield_notes( $id ) {
	$notes = array_filter( array_map( 'trim', explode( ',', (string) get_field( 'tasting_notes', $id ) ) ) );
	$out   = '';
	foreach ( $notes as $n ) {
		$out .= '<li>' . esc_html( $n ) . '</li>';
	}
	return $out ? '<ul class="notes">' . $out . '</ul>' : '<div></div>';
}

function nf_icon( $name ) {
	static $paths = array(
		'roast' => '<ellipse cx="16" cy="16" rx="8" ry="11" transform="rotate(30 16 16)"/><path d="M12 24c3-5 1-10 8-15"/>',
		'farm' => '<path d="M4 27h24M7 27V15l9-7 9 7v12"/><path d="M13 27v-7h6v7"/><path d="M16 4v4"/>',
		'truck' => '<path d="M3 9h15v13H3zM18 13h6l4 5v4h-10z"/><circle cx="9" cy="23" r="2.5"/><circle cx="23" cy="23" r="2.5"/>',
		'leaf' => '<path d="M6 26C6 13 13 6 26 6c0 13-7 20-20 20z"/><path d="M6 26 18 14"/>',
		'cup' => '<path d="M6 13h16v6a8 8 0 0 1-16 0z"/><path d="M22 15h2a3 3 0 0 1 0 6h-2.5"/><path d="M11 4c-1.5 2 1.5 3 0 5M16 4c-1.5 2 1.5 3 0 5"/><path d="M5 28h18"/>',
		'calendar' => '<rect x="5" y="7" width="22" height="20" rx="1"/><path d="M5 13h22M11 4v6M21 4v6"/><path d="M11 19l3 3 6-6"/>',
		'recycle' => '<path d="M11 9l5-5 5 5M16 4v11"/><path d="M26 18a10 10 0 0 1-18 6M6 16a10 10 0 0 1 3-7"/><path d="M4 21l4 3 3-4"/>',
		'heart' => '<path d="M16 26S5 19.5 5 12a5.5 5.5 0 0 1 11-1 5.5 5.5 0 0 1 11 1c0 7.5-11 14-11 14z"/>',
	);
	$d = $paths[ $name ] ?? '<circle cx="16" cy="16" r="10"/>';
	return '<svg class="icon" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function nf_ink( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( strlen( $hex ) !== 6 ) {
		return '#2b2622';
	}
	list( $r, $g, $b ) = array_map( 'hexdec', str_split( $hex, 2 ) );
	return ( $r * 299 + $g * 587 + $b * 114 ) / 1000 < 150 ? '#ffffff' : '#2b2622';
}

function northfield_product_card( $p ) {
	$id    = $p->get_id();
	$link  = get_permalink( $id );
	$color = get_post_meta( $id, '_nf_color', true ) ?: '#2b2622';
	$notes = array_filter( array_map( 'trim', explode( ',', (string) get_field( 'tasting_notes', $id ) ) ) );
	return '<article class="product-card" style="--bag:' . esc_attr( $color ) . ';--bag-ink:' . nf_ink( $color ) . '">'
		. '<a class="product-card__media" href="' . esc_url( $link ) . '" aria-label="' . esc_attr( $p->get_name() ) . '">' . $p->get_image( 'woocommerce_single' )
		. '<span class="product-card__reveal"><span class="product-card__reveal-label">Tasting notes</span>'
		. '<span class="product-card__reveal-notes">' . esc_html( implode( ' · ', $notes ) ) . '</span>'
		. '<span class="product-card__reveal-meta">' . esc_html( get_field( 'origin', $id ) . ' · ' . get_field( 'altitude', $id ) ) . '</span>'
		. northfield_roast_meter( (int) get_field( 'roast_level', $id ) ) . '</span></a>'
		. '<div class="product-card__body">'
		. '<p class="product-card__meta">' . esc_html( get_field( 'process', $id ) ) . '</p>'
		. '<h3 class="product-card__title"><a href="' . esc_url( $link ) . '">' . esc_html( $p->get_name() ) . '</a></h3>'
		. '<div class="product-card__foot"><span class="product-card__price">' . $p->get_price_html() . '</span>'
		. '<a class="button button--solid button--sm" rel="nofollow" href="' . esc_url( $p->add_to_cart_url() ) . '">Add to bag</a></div>'
		. '</div></article>';
}

/* ---------------------------------------------------------------
 * 2. Native Gutenberg blocks. Each one mirrors a Shopify section,
 *    renders on the server and is edited in the block sidebar.
 * ------------------------------------------------------------- */
function nf_blocks() {
	$cafes_default = wp_json_encode( array(
		array( 'image' => 'northfield-cafe-patio', 'name' => 'Market Square', 'address' => 'Ground floor of the old corn exchange, Market Square', 'weekday' => '7:00–18:00', 'weekend' => '8:00–17:00', 'note' => 'Our busiest café, with pavement tables in summer.', 'badge' => 'Flagship' ),
		array( 'image' => 'northfield-cafe-window', 'name' => 'Riverside', 'address' => 'Mill Lane, by the footbridge', 'weekday' => '7:30–17:00', 'weekend' => '9:00–16:00', 'note' => 'A quiet room upstairs for working and reading.', 'badge' => '' ),
		array( 'image' => 'northfield-cafe', 'name' => 'The Roastery', 'address' => 'The old dairy barn, Northfield Farm', 'weekday' => 'Thu–Fri 8:00–15:00', 'weekend' => '8:00–15:00', 'note' => 'Roastery tours on the first Saturday of the month.', 'badge' => 'Roastery' ),
	), JSON_UNESCAPED_UNICODE );

	return array(
		'site-header'  => array( 'Site header', array(
			'announcement' => "Free shipping on orders over $40 · This week's roast ships Friday",
			'links'        => 'Shop coffee|/shop/;;Single origins|/product-category/single-origin/;;Subscriptions|/subscriptions/;;Cafés|/cafes/;;Our story|/our-story/',
		) ),
		'site-footer'  => array( 'Site footer', array(
			'blurb' => 'Small-batch specialty coffee, roasted every Tuesday in an old dairy barn and shipped the same week. Three cafés, one roastery.',
			'shop'  => 'All coffee|/shop/;;Single origins|/product-category/single-origin/;;Blends and decaf|/product-category/blends/;;Subscriptions|/subscriptions/',
			'about' => 'Our story|/our-story/;;Cafés and hours|/cafes/',
			'help'  => 'Your bag|/cart/;;Your account|/my-account/;;Checkout|/checkout/',
			'legal' => 'A demo store built with WordPress, WooCommerce and ACF. No orders are real.',
		) ),
		'hero'         => array( 'Hero', array(
			'image' => 'northfield-hero', 'eyebrow' => 'Small-batch specialty coffee', 'heading' => 'Roasted on Tuesday.',
			'highlight' => 'In your cup by Friday.', 'text' => 'Single origins from farms we buy from directly, roasted in small batches and shipped the same week.',
			'button' => 'Shop coffee', 'buttonUrl' => '/shop/', 'button2' => 'Find a café', 'button2Url' => '/cafes/', 'stamp' => 'New harvest', 'stampCenter' => '2026',
		) ),
		'marquee'      => array( 'Marquee', array( 'items' => 'Huila Natural;;Yirgacheffe Washed;;Tarrazú Honey;;Sumatra Night;;Roasted every Tuesday', 'style' => 'accent', 'speed' => '40' ) ),
		'values'       => array( 'Icon strip', array(
			'heading' => '', 'text' => '',
			'items'   => 'calendar|Roasted weekly|Every bag shows its roast date.;;farm|Direct from farms|We publish what we paid.;;roast|Small batches|15 kg at a time, by hand.;;recycle|Compostable bags|Paper outside, plant film inside.;;truck|Free over $40|Any three bags ship free.',
		) ),
		'coffee-shelf' => array( 'Coffee shelf', array( 'eyebrow' => 'This month', 'heading' => 'Single origins', 'text' => '', 'category' => 'single-origin', 'count' => '4', 'layout' => 'row', 'linkLabel' => 'See all single origins', 'linkUrl' => '/product-category/single-origin/' ) ),
		'image-text'   => array( 'Image with text', array(
			'image' => 'northfield-roastery', 'position' => 'left', 'background' => 'tint', 'eyebrow' => 'Our story', 'heading' => 'A 15-kilo roaster in an old dairy barn',
			'text' => 'We started in 2019 with one roaster and three coffees. We still roast every batch by hand, taste every lot before it goes on sale, and visit the farms we buy from each harvest.',
			'stats' => '14|partner farms;;$4.80|avg. paid per lb, green;;6 days|roast to doorstep', 'button' => 'Read our story', 'buttonUrl' => '/our-story/', 'anchor' => 'story',
		) ),
		'cafes'        => array( 'Cafés', array( 'eyebrow' => 'Visit us', 'heading' => 'Find a Northfield café', 'text' => "Every café pours this week's roast, with pastries from bakers down the road.", 'linkLabel' => 'All cafés and hours', 'linkUrl' => '/cafes/', 'cafes' => $cafes_default ) ),
		'newsletter'   => array( 'Newsletter', array( 'heading' => 'First pick of every new harvest', 'text' => 'One email when a new coffee lands, with tasting notes and brew tips. No spam.', 'button' => 'Sign up' ) ),
		'product-page'    => array( 'Product page', array(
			'secondary' => 'Subscribe & save 10%',
			'brew'      => 'Filter: 15 g of coffee to 250 ml of water at 94 °C, about 3 minutes. Espresso: 18 g in, 38 g out, 28 to 32 seconds.',
			'shipping'  => "Roasted on Tuesday and shipped by Friday. Free shipping on orders over $40. If a bag isn't right, tell us within 30 days and we'll replace it.",
		) ),
		'product-archive' => array( 'Product grid (shop)', array( 'eyebrow' => 'Shop' ) ),
		'ad-banner'    => array( 'HTML5 banner', array( 'eyebrow' => 'New harvest', 'caption' => 'Our launch ad for Huila Natural: an HTML5 banner animated on a GSAP timeline.' ) ),
	);
}

add_action( 'init', function () {
	wp_register_script( 'northfield-blocks', false, array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components' ), '3.0', true );
	$meta = array();
	foreach ( nf_blocks() as $slug => list( $title, $defaults ) ) {
		$attrs = array();
		foreach ( $defaults as $k => $d ) {
			$attrs[ $k ] = array( 'type' => 'string', 'default' => $d );
		}
		$meta[ $slug ] = array( 'title' => $title, 'attributes' => array_keys( $defaults ) );
		register_block_type( 'northfield/' . $slug, array(
			'api_version'     => 3,
			'title'           => $title,
			'category'        => 'design',
			'icon'            => 'coffee',
			'attributes'      => $attrs,
			'supports'        => array( 'align' => false, 'html' => false ),
			'editor_script'   => 'northfield-blocks',
			'render_callback' => function ( $a ) use ( $slug ) {
				return call_user_func( 'nf_render_' . str_replace( '-', '_', $slug ), $a );
			},
		) );
	}
	wp_add_inline_script( 'northfield-blocks', 'window.NF_BLOCKS = ' . wp_json_encode( $meta ) . ';' . northfield_editor_js(), 'after' );
} );

/* Pages built from these blocks drop the theme's side padding so the ruled cells run edge to edge. */
add_filter( 'body_class', function ( $classes ) {
	$is_wc = function_exists( 'is_product' ) && ( is_product() || is_shop() || is_product_category() );
	if ( $is_wc || ( is_singular() && preg_match( '/wp:northfield\//', (string) get_post_field( 'post_content', get_queried_object_id() ) ) ) ) {
		$classes[] = 'nf-wide';
	}
	return $classes;
} );

function nf_links( $str ) {
	$out = '';
	foreach ( nf_pairs( $str ) as $l ) {
		$out .= '<a href="' . esc_url( $l[1] ?? '#' ) . '">' . esc_html( $l[0] ) . '</a>';
	}
	return $out;
}

/* ---------- block renderers (same markup as the Shopify sections) ---------- */
function nf_render_site_header( $a ) {
	$links = nf_pairs( $a['links'] );
	$half  = (int) ceil( count( $links ) / 2 );
	$count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$nav   = function ( $set ) {
		$o = '';
		foreach ( $set as $l ) {
			$o .= '<a href="' . esc_url( $l[1] ?? '#' ) . '">' . esc_html( $l[0] ) . '</a>';
		}
		return $o;
	};
	return '<div class="announce"><p>' . esc_html( $a['announcement'] ) . '</p></div>'
		. '<div class="site-header">'
		. '<nav class="site-header__nav site-header__nav--left" aria-label="Main">' . $nav( array_slice( $links, 0, $half ) ) . '</nav>'
		. '<a class="site-header__logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="Northfield Roasters, home"><svg viewBox="0 0 32 32" aria-hidden="true"><ellipse cx="16" cy="16" rx="10" ry="14" transform="rotate(30 16 16)" fill="currentColor"/><path d="M11 25 C 15 18 13 12 21 7" stroke="var(--color-background)" stroke-width="2.4" fill="none" stroke-linecap="round"/></svg><span>Northfield</span></a>'
		. '<nav class="site-header__nav site-header__nav--right" aria-label="More">' . $nav( array_slice( $links, $half ) )
		. '<a class="site-header__icon" href="' . esc_url( home_url( '/my-account/' ) ) . '" aria-label="Account"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg></a>'
		. '<a class="site-header__icon site-header__cart" href="' . esc_url( home_url( '/cart/' ) ) . '" aria-label="Bag, ' . $count . ' items"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 8h14l-1 13H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>'
		. ( $count ? '<span class="site-header__count">' . $count . '</span>' : '' ) . '</a></nav>'
		. '<details class="site-header__mobile"><summary aria-label="Menu"><span></span><span></span><span></span></summary><nav aria-label="Main">' . $nav( $links ) . '</nav></details>'
		. '</div>';
}

function nf_render_site_footer( $a ) {
	$col = function ( $title, $str ) {
		$o = '<div><h4>' . esc_html( $title ) . '</h4><ul>';
		foreach ( nf_pairs( $str ) as $l ) {
			$o .= '<li><a href="' . esc_url( $l[1] ?? '#' ) . '">' . esc_html( $l[0] ) . '</a></li>';
		}
		return $o . '</ul></div>';
	};
	return '<div class="site-footer"><div class="site-footer__inner"><div class="site-footer__cols">'
		. '<div class="site-footer__about"><p class="site-footer__brand">Northfield Roasters</p><p>' . esc_html( $a['blurb'] ) . '</p></div>'
		. $col( 'Shop', $a['shop'] ) . $col( 'Northfield', $a['about'] ) . $col( 'Help', $a['help'] )
		. '</div><div class="site-footer__legal"><p>&copy; ' . gmdate( 'Y' ) . ' Northfield Roasters. ' . esc_html( $a['legal'] ) . '</p></div></div></div>';
}

function nf_render_hero( $a ) {
	$img = nf_img( $a['image'], 2000 );
	$out = '<div class="nf-block hero"><div class="hero__copy">'
		. ( $a['eyebrow'] ? '<p class="eyebrow">' . esc_html( $a['eyebrow'] ) . '</p>' : '' )
		. '<h1>' . esc_html( $a['heading'] ) . ( $a['highlight'] ? ' <em>' . esc_html( $a['highlight'] ) . '</em>' : '' ) . '</h1>'
		. ( $a['text'] ? '<p class="hero__text">' . esc_html( $a['text'] ) . '</p>' : '' )
		. '<div class="hero__buttons">'
		. ( $a['button'] ? '<a class="button button--solid" href="' . esc_url( $a['buttonUrl'] ) . '">' . esc_html( $a['button'] ) . '</a>' : '' )
		. ( $a['button2'] ? '<a class="button" href="' . esc_url( $a['button2Url'] ) . '">' . esc_html( $a['button2'] ) . '</a>' : '' )
		. '</div></div><div class="hero__media">'
		. ( $img ? '<div class="hero__bg"><img src="' . esc_url( $img ) . '" alt="" fetchpriority="high"></div>' : '' );
	if ( $a['stamp'] ) {
		$out .= '<div class="nf-stamp" aria-hidden="true"><svg viewBox="0 0 120 120">'
			. '<polygon class="nf-stamp__burst" points="60,2 66.9,8.4 75.4,4.4 79.9,12.6 89.2,11.4 90.9,20.6 100.2,22.3 98.9,31.6 107.2,36.1 103.1,44.6 109.6,51.4 103.1,58.3 107.2,66.8 98.9,71.3 100.2,80.6 90.9,82.3 89.2,91.5 79.9,90.3 75.4,98.5 66.9,94.5 60,100.9 53.1,94.5 44.6,98.5 40.1,90.3 30.8,91.5 29.1,82.3 19.8,80.6 21.1,71.3 12.8,66.8 16.9,58.3 10.4,51.4 16.9,44.6 12.8,36.1 21.1,31.6 19.8,22.3 29.1,20.6 30.8,11.4 40.1,12.6 44.6,4.4 53.1,8.4" transform="translate(0 8.6)"/>'
			. '</svg><b><small>' . esc_html( $a['stamp'] ) . '</small>' . esc_html( $a['stampCenter'] ) . '</b></div>';
	}
	return $out . '</div></div>';
}

function nf_render_marquee( $a ) {
	$items = '';
	foreach ( array_filter( array_map( 'trim', explode( ';;', $a['items'] ) ) ) as $t ) {
		$items .= '<span class="marquee__item">' . esc_html( $t ) . '</span><span class="marquee__dot" aria-hidden="true">✺</span>';
	}
	return '<div class="nf-block marquee marquee--' . esc_attr( $a['style'] ) . '" style="--speed:' . (int) $a['speed'] . 's" role="marquee" aria-label="' . esc_attr( str_replace( ';;', ', ', $a['items'] ) ) . '">'
		. '<div class="marquee__track" aria-hidden="true"><div class="marquee__group">' . $items . $items . '</div><div class="marquee__group">' . $items . $items . '</div></div></div>';
}

function nf_render_values( $a ) {
	$out = '';
	foreach ( nf_pairs( $a['items'] ) as $p ) {
		$out .= '<div class="values__item">' . nf_icon( $p[0] ) . '<h3>' . esc_html( $p[1] ?? '' ) . '</h3>' . ( ! empty( $p[2] ) ? '<p>' . esc_html( $p[2] ) . '</p>' : '' ) . '</div>';
	}
	$head = $a['heading'] ? '<div class="values__head"><h2>' . esc_html( $a['heading'] ) . '</h2>' . ( $a['text'] ? '<p>' . esc_html( $a['text'] ) . '</p>' : '' ) . '</div>' : '';
	return '<div class="nf-block values">' . $head . '<div class="values__row">' . $out . '</div></div>';
}

function nf_render_coffee_shelf( $a ) {
	if ( ! function_exists( 'wc_get_products' ) || ! function_exists( 'get_field' ) ) {
		return '';
	}
	$args = array( 'status' => 'publish', 'limit' => max( 1, (int) $a['count'] ), 'orderby' => 'menu_order', 'order' => 'ASC' );
	if ( $a['category'] ) {
		$args['category'] = array_map( 'trim', explode( ',', $a['category'] ) );
	}
	$cards = '';
	foreach ( wc_get_products( $args ) as $p ) {
		$cards .= northfield_product_card( $p );
	}
	return '<div class="nf-block shelf' . ( 'side' === $a['layout'] ? ' shelf--side' : '' ) . '"><div class="shelf__head"><div>'
		. ( $a['eyebrow'] ? '<p class="eyebrow">' . esc_html( $a['eyebrow'] ) . '</p>' : '' )
		. '<h2>' . esc_html( $a['heading'] ) . '</h2>'
		. ( $a['text'] ? '<p class="lede">' . esc_html( $a['text'] ) . '</p>' : '' )
		. '</div>' . ( $a['linkLabel'] ? '<a class="button" href="' . esc_url( $a['linkUrl'] ) . '">' . esc_html( $a['linkLabel'] ) . '</a>' : '' ) . '</div>'
		. '<div class="product-grid">' . ( $cards ?: '<p class="lede">No coffees in this category yet.</p>' ) . '</div></div>';
}

function nf_render_image_text( $a ) {
	$stats = '';
	foreach ( nf_pairs( $a['stats'] ) as $s ) {
		$stats .= '<div><b>' . esc_html( $s[0] ) . '</b><span>' . esc_html( $s[1] ?? '' ) . '</span></div>';
	}
	$paras = '';
	foreach ( array_filter( array_map( 'trim', explode( "\n\n", $a['text'] ) ) ) as $p ) {
		$paras .= '<p>' . esc_html( $p ) . '</p>';
	}
	return '<div class="nf-block iwt iwt--' . esc_attr( $a['background'] ) . '"' . ( $a['anchor'] ? ' id="' . esc_attr( $a['anchor'] ) . '"' : '' ) . '>'
		. '<div class="iwt__inner section-pad' . ( 'right' === $a['position'] ? ' iwt__inner--flip' : '' ) . '">'
		. '<div class="iwt__media"><img src="' . esc_url( nf_img( $a['image'], 1600 ) ) . '" alt="" loading="lazy"></div>'
		. '<div class="iwt__copy">' . ( $a['eyebrow'] ? '<p class="eyebrow">' . esc_html( $a['eyebrow'] ) . '</p>' : '' )
		. '<h2>' . esc_html( $a['heading'] ) . '</h2><div class="iwt__text">' . $paras . '</div>'
		. ( $stats ? '<div class="iwt__stats">' . $stats . '</div>' : '' )
		. ( $a['button'] ? '<p><a class="button" href="' . esc_url( $a['buttonUrl'] ) . '">' . esc_html( $a['button'] ) . '</a></p>' : '' )
		. '</div></div></div>';
}

function nf_render_cafes( $a ) {
	$cards = '';
	foreach ( (array) json_decode( $a['cafes'], true ) as $c ) {
		$cards .= '<article class="cafe"><div class="cafe__media"><img src="' . esc_url( nf_img( $c['image'] ?? '', 900 ) ) . '" alt="" loading="lazy">'
			. ( ! empty( $c['badge'] ) ? '<span class="cafe__badge">' . esc_html( $c['badge'] ) . '</span>' : '' ) . '</div>'
			. '<div class="cafe__body"><h3>' . esc_html( $c['name'] ?? '' ) . '</h3><p class="cafe__where">' . esc_html( $c['address'] ?? '' ) . '</p>'
			. '<dl class="cafe__hours"><div><dt>Mon–Fri</dt><dd>' . esc_html( $c['weekday'] ?? '' ) . '</dd></div><div><dt>Sat–Sun</dt><dd>' . esc_html( $c['weekend'] ?? '' ) . '</dd></div></dl>'
			. ( ! empty( $c['note'] ) ? '<p class="cafe__note">' . esc_html( $c['note'] ) . '</p>' : '' ) . '</div></article>';
	}
	return '<div class="nf-block cafes section-pad"><div class="head-row"><div>'
		. ( $a['eyebrow'] ? '<p class="eyebrow">' . esc_html( $a['eyebrow'] ) . '</p>' : '' ) . '<h2>' . esc_html( $a['heading'] ) . '</h2>'
		. ( $a['text'] ? '<p class="lede">' . esc_html( $a['text'] ) . '</p>' : '' ) . '</div>'
		. ( $a['linkLabel'] ? '<a class="button" href="' . esc_url( $a['linkUrl'] ) . '">' . esc_html( $a['linkLabel'] ) . '</a>' : '' ) . '</div>'
		. '<div class="cafes__grid">' . $cards . '</div></div>';
}

function nf_render_newsletter( $a ) {
	return '<div class="nf-block newsletter"><div class="newsletter__copy"><h2>' . esc_html( $a['heading'] ) . '</h2><p class="newsletter__text">' . esc_html( $a['text'] ) . '</p></div>'
		. '<form class="newsletter__form" onsubmit="event.preventDefault();this.innerHTML=\'<p class=newsletter__ok role=status>Thanks, you are on the list. (Demo: no email is stored.)</p>\'">'
		. '<label class="visually-hidden" for="nl-email">Email address</label><input id="nl-email" type="email" placeholder="Your email" autocomplete="email" required>'
		. '<button class="button button--solid" type="submit">' . esc_html( $a['button'] ) . '</button></form></div>';
}

function nf_render_ad_banner( $a ) {
	$base = content_url( '/nf/banners/' );
	return '<div class="nf-block ad-strip">'
		. '<p class="eyebrow">' . esc_html( $a['eyebrow'] ) . '</p>'
		. '<iframe class="ad-strip__wide" title="Animated banner: new harvest Huila Natural" src="' . esc_url( $base . '728x90/index.html' ) . '" width="728" height="90" loading="lazy"></iframe>'
		. '<iframe class="ad-strip__narrow" title="Animated banner: new harvest Huila Natural" src="' . esc_url( $base . '320x50/index.html' ) . '" width="320" height="50" loading="lazy"></iframe>'
		. '<p class="ad-strip__caption">' . esc_html( $a['caption'] ) . '</p></div>';
}

/* ---------------------------------------------------------------
 * WooCommerce pages built from the same markup as the Shopify theme.
 * Block templates (single-product, archive-product, taxonomy-product_cat)
 * are created in setup.php and contain these two blocks.
 * ------------------------------------------------------------- */
function nf_current_product() {
	$id = get_queried_object_id();
	return ( $id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $id ) : null;
}

function nf_render_product_page( $a ) {
	$p = nf_current_product();
	if ( ! $p ) {
		return '<p class="lede" style="padding:40px var(--page-margin)">Choose a coffee to see its page.</p>';
	}
	$id     = $p->get_id();
	$color  = get_post_meta( $id, '_nf_color', true ) ?: '#2b2622';
	$images = array_filter( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) );
	$notes  = array_filter( array_map( 'trim', explode( ',', (string) get_field( 'tasting_notes', $id ) ) ) );
	$roast  = (int) get_field( 'roast_level', $id );

	// Photo panel with counter, dots and arrows (same as sections/product.liquid)
	$slides = '';
	$dots   = '';
	foreach ( array_values( $images ) as $i => $img ) {
		$slides .= '<div class="pdp__slide' . ( 0 === $i ? ' is-active' : '' ) . '">' . wp_get_attachment_image( $img, 'large', false, array( 'loading' => 'eager', 'sizes' => '(min-width: 750px) 50vw, 100vw' ) )
			. '</div>';
		$dots   .= '<button type="button" data-goto="' . $i . '" aria-label="Photo ' . ( $i + 1 ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '></button>';
	}
	$ui = count( $images ) > 1
		? '<div class="pdp__gallery-ui"><span class="pdp__count" aria-live="polite"><b data-current>1</b> / ' . count( $images ) . '</span><div class="pdp__dots">' . $dots . '</div>'
			. '<div class="pdp__arrows"><button type="button" data-prev aria-label="Previous photo">‹</button><button type="button" data-next aria-label="Next photo">›</button></div></div>'
		: '';

	$chips = '';
	foreach ( $notes as $n ) {
		$chips .= '<li>' . esc_html( $n ) . '</li>';
	}
	$specs = '<dl class="spec-list"><div><dt>Origin</dt><dd>' . esc_html( get_field( 'origin', $id ) ) . '</dd></div><div><dt>Process</dt><dd>' . esc_html( get_field( 'process', $id ) ) . '</dd></div>'
		. '<div><dt>Altitude</dt><dd>' . esc_html( get_field( 'altitude', $id ) ) . '</dd></div><div><dt>Roast</dt><dd>' . northfield_roast_meter( $roast ) . '</dd></div></dl>';
	$acc = function ( $title, $body ) {
		return '<div class="pdp__row"><h2 class="pdp__label">' . esc_html( $title ) . '</h2><div class="pdp__text">' . $body . '</div></div>';
	};
	$buy = $p->is_in_stock()
		? '<button class="button button--solid" type="submit" name="add-to-cart" value="' . $id . '">Add to bag</button>'
		: '<button class="button button--solid" type="button" disabled>Sold out</button>';

	$out = '<div class="nf-block pdp" style="--bag:' . esc_attr( $color ) . '">'
		. '<div class="pdp__media" data-gallery tabindex="0" aria-label="Product photos, use the arrow keys to browse">' . $slides . $ui . '</div>'
		. '<div class="pdp__info">'
		. '<div class="pdp__row pdp__title"><div><p class="eyebrow">' . esc_html( get_field( 'origin', $id ) ) . '</p><h1>' . esc_html( $p->get_name() ) . '</h1></div><p class="pdp__price">' . $p->get_price_html() . '</p></div>'
		. ( $chips ? '<div class="pdp__row pdp__notes"><ul class="notes">' . $chips . '</ul>' . northfield_roast_meter( $roast ) . '</div>' : '' )
		. '<div class="pdp__row"><h2 class="pdp__label">Description</h2><div class="pdp__text">' . wpautop( esc_html( $p->get_short_description() ) ) . wpautop( esc_html( $p->get_description() ) ) . '</div></div>'
		. '<div class="pdp__row pdp__buy"><form class="pdp__form" method="post" action="' . esc_url( $p->get_permalink() ) . '" enctype="multipart/form-data"><div class="pdp__actions">'
		. '<div class="qty" data-qty><button type="button" data-step="-1" aria-label="One less">−</button><label class="visually-hidden" for="qty-' . $id . '">Quantity</label>'
		. '<input id="qty-' . $id . '" type="number" name="quantity" min="1" value="1" inputmode="numeric"><button type="button" data-step="1" aria-label="One more">+</button></div>'
		. $buy . '<a class="button" href="' . esc_url( home_url( '/subscriptions/' ) ) . '">' . esc_html( $a['secondary'] ) . '</a></div></form></div>'
		. '<div class="pdp__row pdp__small"><span>Free shipping over $40</span><span>Roasted Tuesday, ships Friday</span></div>'
		. $acc( 'Origin and process', $specs )
		. $acc( 'How to brew', '<p>' . esc_html( $a['brew'] ) . '</p>' )
		. $acc( 'Shipping and returns', '<p>' . esc_html( $a['shipping'] ) . '</p>' )
		. '</div></div>';

	// What you'll taste (tasting-note cards from the ACF relationship)
	$out .= str_replace( 'class="notes-board"', 'class="nf-block notes-board"', northfield_note_cards( $id ) );

	// Where it's from | How to brew
	$out .= '<div class="nf-block split"><div class="split__cell"><h2>Where it&#8217;s from</h2><div class="split__text"><p>We buy this coffee directly from the farm or cooperative, visit every harvest, and publish what we paid.</p></div>'
		. str_replace( 'spec-list', 'spec-grid', $specs ) . '</div>'
		. '<div class="split__cell"><h2>How to brew</h2><div class="split__text"><ol><li>Grind 15 g, medium-fine.</li><li>Pour 250 ml of water at 94 °C.</li><li>Steep or drip for about 3 minutes.</li></ol></div>'
		. '<div class="split__image"><img src="' . esc_url( nf_img( 'northfield-cafe-window', 900 ) ) . '" alt="" loading="lazy"></div></div></div>';

	// Icon strip + You may also like
	$out .= nf_render_values( array_merge( nf_blocks()['values'][1], array( 'heading' => 'Good coffee, done properly', 'text' => 'Every Northfield bag is roasted to order and traceable to the farm.' ) ) );
	$cards = '';
	foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 4, 'exclude' => array( $id ), 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $rp ) {
		$cards .= northfield_product_card( $rp );
	}
	$out .= '<div class="nf-block shelf"><div class="shelf__head"><div><p class="eyebrow">Keep exploring</p><h2>You may also like</h2></div><a class="button" href="' . esc_url( home_url( '/shop/' ) ) . '">Shop all coffee</a></div><div class="product-grid">' . $cards . '</div></div>';
	return $out;
}

function nf_render_product_archive( $a ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return '';
	}
	$term  = is_product_category() ? get_queried_object() : null;
	$args  = array( 'status' => 'publish', 'limit' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' );
	if ( $term ) {
		$args['category'] = array( $term->slug );
	}
	$list  = wc_get_products( $args );
	$cards = '';
	foreach ( $list as $p ) {
		$cards .= northfield_product_card( $p );
	}
	$title = $term ? $term->name : 'All coffee';
	$desc  = $term ? $term->description : 'Every coffee we roast.';
	$count = count( $list );
	return '<div class="nf-block collection-wrap"><div class="collection-head"><div><p class="eyebrow">' . esc_html( $a['eyebrow'] ) . '</p><h1>' . esc_html( $title ) . '</h1>'
		. ( $desc ? '<div class="lede">' . esc_html( $desc ) . '</div>' : '' ) . '</div><p class="lede">' . $count . ' ' . _n( 'coffee', 'coffees', $count ) . '</p></div>'
		. '<div class="product-grid">' . ( $cards ?: '<p class="lede">No coffees here yet.</p>' ) . '</div></div>';
}

/* ---------------------------------------------------------------
 * 3. ACF details on the product page, next to "Add to cart".
 * ------------------------------------------------------------- */
function northfield_specs( $id ) {
	if ( ! function_exists( 'get_field' ) || ! get_field( 'origin', $id ) ) {
		return '';
	}
	$rows = array(
		'Origin'   => esc_html( get_field( 'origin', $id ) ),
		'Process'  => esc_html( get_field( 'process', $id ) ),
		'Altitude' => esc_html( get_field( 'altitude', $id ) ),
		'Roast'    => northfield_roast_meter( (int) get_field( 'roast_level', $id ) ),
	);
	$color = get_post_meta( $id, '_nf_color', true ) ?: '#1f3d2b';
	$out   = '<div class="specs" style="--bag:' . esc_attr( $color ) . '">' . northfield_notes( $id ) . '<dl class="spec-list">';
	foreach ( $rows as $k => $v ) {
		$out .= '<div><dt>' . $k . '</dt><dd>' . $v . '</dd></div>';
	}
	return $out . '</dl></div>';
}


/* ---------------------------------------------------------------
 * 4. Styles (front end and editor) and the motion layer.
 * ------------------------------------------------------------- */
add_action( 'enqueue_block_assets', function () {
	wp_enqueue_style( 'northfield-fonts', 'https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600&family=Inter:wght@400;500;600;700&display=swap', array(), null );
	wp_register_style( 'northfield-store', false, array(), '2.0' );
	wp_enqueue_style( 'northfield-store' );
	wp_add_inline_style( 'northfield-store', file_get_contents( __DIR__ . '/northfield-store.css' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script( 'gsap', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js', array(), null, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_enqueue_script( 'gsap-st', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js', array( 'gsap' ), null, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_register_script( 'northfield-motion', false, array( 'gsap', 'gsap-st' ), '2.0', array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_enqueue_script( 'northfield-motion' );
	if ( function_exists( 'is_product' ) && is_product() ) {
		wp_register_script( 'northfield-pdp', false, array(), '3.0', array( 'in_footer' => true ) );
		wp_enqueue_script( 'northfield-pdp' );
		wp_add_inline_script( 'northfield-pdp', file_get_contents( __DIR__ . '/northfield-pdp.js' ) );
	}
	wp_add_inline_script( 'northfield-motion',
		'window.NF_MOTION = {motionTransitions:"true",motionCursor:"true",motionScroll:"true"};' . file_get_contents( __DIR__ . '/northfield-motion.js' ) );
	// Add to bag in the background with a toast (same file as the Shopify theme's assets/cart.js)
	wp_register_script( 'northfield-cart', false, array(), '1.0', array( 'in_footer' => true ) );
	wp_enqueue_script( 'northfield-cart' );
	wp_add_inline_script( 'northfield-cart', file_get_contents( __DIR__ . '/northfield-cart.js' ) );
} );

/* Decide before first paint whether to show the intro loader or finish a page transition. */
add_action( 'wp_head', function () {
	echo "<script>(function(){var h=document.documentElement;if(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)return;try{if(!sessionStorage.getItem('nf-seen')){h.classList.add('nf-intro');sessionStorage.setItem('nf-seen','1');}if(sessionStorage.getItem('nf-transition')==='1'){sessionStorage.removeItem('nf-transition');h.classList.add('nf-arriving');}}catch(e){}})();</script>\n";
}, 1 );

add_action( 'wp_body_open', function () {
	echo '<div class="nf-loader" aria-hidden="true"><div class="nf-loader__inner"><svg viewBox="0 0 32 32"><ellipse class="bean-body" cx="16" cy="16" rx="10" ry="14" transform="rotate(30 16 16)"/><path class="bean-line" d="M11 25 C 15 18 13 12 21 7"/></svg><span class="nf-loader__word">Northfield Roasters</span></div></div><div class="nf-curtain" aria-hidden="true"></div>';
} );

add_action( 'wp_footer', function () {
	echo '<button class="nf-top" type="button" aria-label="Back to top"><svg viewBox="0 0 52 52" aria-hidden="true"><circle class="ring-bg" cx="26" cy="26" r="23"/><circle class="ring" cx="26" cy="26" r="23"/></svg><b aria-hidden="true">↑</b></button><div class="nf-cursor" aria-hidden="true"><span>View</span></div>';
} );

/* ---------------------------------------------------------------
 * 5. Editor UI: a sidebar control for every block attribute,
 *    with a live server-rendered preview.
 * ------------------------------------------------------------- */
function northfield_editor_js() {
	return <<<'JS'
( function ( blocks, el, ServerSideRender, be, c ) {
	var SELECTS = {
		style: [ 'accent', 'highlight', 'plain' ],
		layout: [ 'row', 'side' ],
		position: [ 'left', 'right' ],
		background: [ 'none', 'tint', 'accent' ]
	};
	var LONG = [ 'text', 'items', 'stats', 'cafes', 'caption' ];
	Object.keys( window.NF_BLOCKS || {} ).forEach( function ( slug ) {
		var meta = window.NF_BLOCKS[ slug ];
		blocks.registerBlockType( 'northfield/' + slug, {
			title: meta.title,
			edit: function ( props ) {
				var controls = meta.attributes.map( function ( key ) {
					var common = {
						key: key,
						label: key.replace( /([A-Z])/g, ' $1' ).replace( /^./, function ( s ) { return s.toUpperCase(); } ),
						value: props.attributes[ key ],
						onChange: function ( v ) { var o = {}; o[ key ] = v; props.setAttributes( o ); }
					};
					if ( SELECTS[ key ] ) {
						common.options = SELECTS[ key ].map( function ( v ) { return { label: v, value: v }; } );
						return el.createElement( c.SelectControl, common );
					}
					if ( LONG.indexOf( key ) > -1 ) {
						common.help = key === 'cafes' ? 'JSON list of cafés' : ( key === 'text' || key === 'caption' ? '' : 'Separate items with ;; and label|value with |' );
						return el.createElement( c.TextareaControl, common );
					}
					return el.createElement( c.TextControl, common );
				} );
				return el.createElement( el.Fragment, null,
					el.createElement( be.InspectorControls, null, el.createElement( c.PanelBody, { title: meta.title + ' settings' }, controls ) ),
					el.createElement( 'div', be.useBlockProps(), el.createElement( ServerSideRender, { block: 'northfield/' + slug, attributes: props.attributes } ) )
				);
			},
			save: function () { return null; }
		} );
	} );
} )( wp.blocks, wp.element, wp.serverSideRender, wp.blockEditor, wp.components );
JS;
}
