<?php
/**
 * Kezdő tartalom: a téma első bekapcsolásakor létrehozza az alapoldalakat
 * (magyar + angol), a menüket és beállítja a főoldalt. Meglévő oldalt nem ír felül.
 * Mintákat (blokkmintákat) is regisztrál a szerkesztőhöz.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Blokk-sablonok szövegei. */
function eterna_starter_blocks( $key, $en = false ) {
	$t   = function ( $hu, $e ) use ( $en ) {
		return esc_html( $en ? $e : $hu );
	};
	$contact_url = $en ? '/kapcsolat/?lang=en' : '/kapcsolat/';
	switch ( $key ) {
		case 'hero':
			return '<!-- wp:group {"align":"full","className":"et-hero et-hero-search","style":{"spacing":{"padding":{"top":"90px","bottom":"90px"}}},"gradient":"et-hero","textColor":"white","layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group alignfull et-hero et-hero-search has-white-color has-et-hero-gradient-background has-text-color has-background" style="padding-top:90px;padding-bottom:90px"><!-- wp:heading {"textAlign":"center","level":1,"fontSize":"huge"} -->
<h1 class="wp-block-heading has-text-align-center has-huge-font-size">' . $t( 'Eladnád az ingatlanodat? Bízd profikra!', 'Selling your property? Leave it to the professionals!' ) . '</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","fontSize":"large"} -->
<p class="has-text-align-center has-large-font-size">' . $t( 'Gyors eladás • Jó ár • Biztonságos ügyintézés', 'Fast sale • Good price • Secure administration' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:eterna/kereso /--></div>
<!-- /wp:group -->';

		case 'featured':
			return '<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"60px","bottom":"20px"}}},"layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignwide" style="padding-top:60px;padding-bottom:20px"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">' . $t( 'Kiemelt ingatlanjaink', 'Featured properties' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:eterna/ingatlanok /--></div>
<!-- /wp:group -->';

		case 'cta':
			return '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"60px","bottom":"60px"}}},"backgroundColor":"et-blue-strong","textColor":"white","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-white-color has-et-blue-strong-background-color has-text-color has-background" style="padding-top:60px;padding-bottom:60px"><!-- wp:heading {"textAlign":"center","textColor":"white"} -->
<h2 class="wp-block-heading has-text-align-center has-white-color has-text-color">' . $t( 'Szeretnéd gyorsan és biztonságosan eladni az ingatlanodat?', 'Would you like to sell your property quickly and safely?' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">' . $t( 'Ingyenes értékbecslés és személyes tanácsadás – keress minket bizalommal!', 'Free valuation and personal advice – get in touch with us!' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"white","textColor":"et-dark"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-et-dark-color has-white-background-color has-text-color has-background wp-element-button" href="' . esc_url( home_url( $contact_url ) ) . '">' . $t( 'Kapcsolatfelvétel', 'Contact us' ) . '</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->';

		case 'features':
			$col = function ( $ico, $h, $p ) {
				return '<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"et-ico"} -->
<p class="et-ico">' . $ico . '</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . $h . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . $p . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->';
			};
			return '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"60px","bottom":"60px"}}},"backgroundColor":"et-light","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull has-et-light-background-color has-background" style="padding-top:60px;padding-bottom:60px"><!-- wp:columns {"className":"et-features"} -->
<div class="wp-block-columns et-features">' .
				$col( '⚡', $t( 'Gyors eladás', 'Fast sale' ), $t( 'Profi fotók, hirdetés a legnagyobb portálokon és aktív vevőkör – hogy minél előbb célba érj.', 'Professional photos, listings on the largest portals and an active buyer base.' ) ) . "\n\n" .
				$col( '💰', $t( 'Legjobb ár', 'Best price' ), $t( 'Piaci adatokon alapuló értékbecslés, hogy se alá, se túl ne áradd az ingatlanod.', 'Market-based valuation so your property is priced right.' ) ) . "\n\n" .
				$col( '📋', $t( 'Teljes ügyintézés', 'Full administration' ), $t( 'Hitelügyintézés, ügyvéd, energetikai tanúsítvány – mindenben segítünk az átadásig.', 'Mortgage, lawyer, energy certificate – we help with everything until handover.' ) ) .
				'</div>
<!-- /wp:columns --></div>
<!-- /wp:group -->';

		case 'team':
			return '<!-- wp:paragraph -->
<p>' . $t( 'Ismerd meg csapatunkat! Hívj minket bizalommal, szívesen segítünk.', 'Meet our team! Feel free to call us, we are happy to help.' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:eterna/munkatarsak {"align":"wide"} /-->';

		case 'services':
			$items = $en
				? array( array( 'Mortgage arrangement', 'We find the best loan offer for you, free of charge.' ), array( 'Property valuation', 'Market-based valuation of your home or plot.' ), array( 'Property sales', 'Complete sales process from photos to the signing of the contract.' ), array( 'Home insurance', 'Help choosing the right home insurance.' ) )
				: array( array( 'Hitelügyintézés', 'Díjmentesen megkeressük a számodra legkedvezőbb hitelajánlatot.' ), array( 'Ingatlan értékbecslés', 'Piaci adatokon alapuló értékbecslés lakásra, házra, telekre.' ), array( 'Ingatlan értékesítés', 'Teljes körű értékesítés a fotózástól a szerződéskötésig.' ), array( 'Lakásbiztosítás', 'Segítünk kiválasztani a megfelelő lakásbiztosítást.' ) );
			$out = '';
			foreach ( $items as $it ) {
				$out .= '<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html( $it[0] ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html( $it[1] ) . '</p>
<!-- /wp:paragraph -->

';
			}
			return $out . eterna_starter_blocks( 'cta', $en );

		case 'about':
			return '<!-- wp:paragraph -->
<p>' . $t( 'Ide írd az iroda bemutatkozását: mióta működtök, milyen területen, mi a különlegességetek. Ezt a szöveget bármikor átírhatod: kattints bele, és gépelj.', 'Write the introduction of your agency here. You can change this text at any time.' ) . '</p>
<!-- /wp:paragraph -->';

		case 'contact':
			$phone = get_theme_mod( 'eterna_phone', '+36 (30) 734 6747' );
			$email = get_theme_mod( 'eterna_email', 'eternaingatlan@gmail.com' );
			$addr  = get_theme_mod( 'eterna_address', '7630 Pécs, Mohácsi út 16.' );
			return '<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . $t( 'Elérhetőségeink', 'Contact details' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html( $addr ) . '<br>' . esc_html( $phone ) . '<br>' . esc_html( $email ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . $t( 'Írj nekünk', 'Write to us' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:eterna/kapcsolat /--></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->';

		case 'favs':
			return '<!-- wp:eterna/kedvencek {"align":"wide"} /-->';
	}
	return '';
}

/* Blokkminták: a szerkesztőben a „+” → Minták → „Eterna” alatt. */
add_action( 'init', function () {
	register_block_pattern_category( 'eterna', array( 'label' => 'Eterna Ingatlan' ) );
	$patterns = array(
		'hero'     => 'Nyitókép keresővel',
		'featured' => 'Kiemelt ingatlanok',
		'cta'      => 'Felhívás (kék sáv gombbal)',
		'features' => 'Három előny ikonokkal',
		'contact'  => 'Elérhetőség + űrlap',
	);
	foreach ( $patterns as $k => $title ) {
		register_block_pattern( 'eterna/' . $k, array( 'title' => $title, 'categories' => array( 'eterna' ), 'content' => eterna_starter_blocks( $k ) ) );
	}
} );

/** Kezdő oldalak és menük létrehozása. */
function eterna_create_starter_content() {
	if ( get_option( 'eterna_starter_done' ) ) {
		return;
	}
	update_option( 'eterna_starter_done', 1 );

	$pages = array(
		'fooldal'      => array( 'Főoldal', 'Home', array( 'hero', 'featured', 'cta', 'features' ) ),
		'munkatarsaink' => array( 'Munkatársaink', 'Our team', array( 'team' ) ),
		'szolgaltatasaink' => array( 'Szolgáltatásaink', 'Services', array( 'services' ) ),
		'bemutatkozas' => array( 'Bemutatkozás', 'About us', array( 'about' ) ),
		'kapcsolat'    => array( 'Kapcsolat', 'Contact', array( 'contact' ) ),
		'kedvencek'    => array( 'Kedvenceim', 'My favourites', array( 'favs' ) ),
	);
	$ids = array();
	foreach ( $pages as $slug => $pg ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$ids[ $slug ] = $existing->ID;
			continue;
		}
		$content = implode( "\n\n", array_map( function ( $b ) {
			return eterna_starter_blocks( $b, false );
		}, $pg[2] ) );
		$ids[ $slug ] = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $pg[0], 'post_name' => $slug, 'post_content' => $content ) );

		$content_en = implode( "\n\n", array_map( function ( $b ) {
			return eterna_starter_blocks( $b, true );
		}, $pg[2] ) );
		$en_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $pg[1], 'post_name' => $slug . '-en', 'post_content' => $content_en ) );
		if ( $en_id && ! is_wp_error( $en_id ) ) {
			update_post_meta( $ids[ $slug ], '_eterna_en_page', $en_id );
			update_post_meta( $en_id, '_eterna_is_en', 1 );
		}
	}

	if ( ! empty( $ids['fooldal'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['fooldal'] );
	}
	if ( ! empty( $ids['kedvencek'] ) ) {
		update_option( 'eterna_fav_page', $ids['kedvencek'] );
	}

	// Menük.
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	$archive   = function_exists( 'eterna_card' ) ? get_post_type_archive_link( 'ingatlan' ) : home_url( '/ingatlanok/' );
	$menus     = array(
		'fomenu'    => array( 'Főmenü', array( 'Főoldal' => 'fooldal', 'Ingatlanok' => $archive, 'Munkatársaink' => 'munkatarsaink', 'Szolgáltatásaink' => 'szolgaltatasaink', 'Bemutatkozás' => 'bemutatkozas', 'Kapcsolat' => 'kapcsolat' ) ),
		'fomenu_en' => array( 'Main menu (EN)', array( 'Home' => 'fooldal', 'Properties' => $archive, 'Our team' => 'munkatarsaink', 'Services' => 'szolgaltatasaink', 'About us' => 'bemutatkozas', 'Contact' => 'kapcsolat' ) ),
	);
	foreach ( $menus as $loc => $m ) {
		if ( ! empty( $locations[ $loc ] ) || wp_get_nav_menu_object( $m[0] ) ) {
			continue;
		}
		$menu_id = wp_create_nav_menu( $m[0] );
		if ( is_wp_error( $menu_id ) ) {
			continue;
		}
		foreach ( $m[1] as $title => $target ) {
			if ( isset( $ids[ $target ] ) ) {
				wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => $title, 'menu-item-object' => 'page', 'menu-item-object-id' => $ids[ $target ], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			} else {
				wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => $title, 'menu-item-url' => $target, 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' ) );
			}
		}
		$locations[ $loc ] = $menu_id;
	}
	set_theme_mod( 'nav_menu_locations', $locations );
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'eterna_create_starter_content' );

/* Az angol párként létrehozott oldalak jelölése az oldallistában. */
add_filter( 'display_post_states', function ( $states, $post ) {
	if ( 'page' === $post->post_type && get_post_meta( $post->ID, '_eterna_is_en', true ) ) {
		$states['eterna_en'] = 'Angol változat';
	}
	return $states;
}, 10, 2 );

/* Az angol oldalak ne kerüljenek a magyar automatikus menübe. */
add_filter( 'wp_list_pages_excludes', function ( $ex ) {
	$en = get_posts( array( 'post_type' => 'page', 'meta_key' => '_eterna_is_en', 'fields' => 'ids', 'posts_per_page' => -1 ) ); // phpcs:ignore
	return array_merge( $ex, $en );
} );
