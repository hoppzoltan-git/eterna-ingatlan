<?php
/**
 * Eterna téma – alapbeállítások.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ETERNA_THEME_VERSION', '1.0.0' );

require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/starter-content.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 260, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/fonts.css', 'style.css' ) );
	register_nav_menus(
		array(
			'fomenu'    => 'Főmenü (magyar)',
			'fomenu_en' => 'Főmenü (angol)',
			'lablec'    => 'Lábléc menü',
		)
	);
	add_image_size( 'eterna-hero', 1920, 900, true );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'eterna-fonts', get_template_directory_uri() . '/assets/fonts.css', array(), ETERNA_THEME_VERSION );
	wp_enqueue_style( 'eterna', get_stylesheet_uri(), array( 'eterna-fonts' ), ETERNA_THEME_VERSION );
	wp_enqueue_script( 'eterna', get_template_directory_uri() . '/assets/theme.js', array(), ETERNA_THEME_VERSION, true );
	$css = eterna_theme_color_css();
	if ( $css ) {
		wp_add_inline_style( 'eterna', $css );
	}
} );

/** Ha a Testreszabásban más fő színt választanak. */
function eterna_theme_color_css() {
	$c = get_theme_mod( 'eterna_color', '#01b1d7' );
	if ( ! $c || '#01b1d7' === strtolower( $c ) ) {
		return '';
	}
	return ':root{--et-c:' . sanitize_hex_color( $c ) . ';}';
}

/* Ha a bővítmény nincs bekapcsolva, szóljunk. */
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'eterna_card' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p><strong>Eterna téma:</strong> kapcsold be az <em>Eterna Ingatlan – ingatlankezelő</em> bővítményt (Bővítmények menü), különben az ingatlanok nem jelennek meg.</p></div>';
	}
} );

/** Biztonságos hívás: ha a bővítmény nincs bekapcsolva, a téma ne álljon le. */
function eterna_has_plugin() {
	return function_exists( 'eterna_card' );
}
if ( ! function_exists( 'eterna_t' ) ) {
	function eterna_t( $hu, $en ) {
		return $hu;
	}
	function eterna_e( $hu, $en ) {
		echo esc_html( $hu );
	}
	function eterna_lang() {
		return 'hu';
	}
	function eterna_url( $u ) {
		return $u;
	}
}

/** Telefonszám link formára. */
function eterna_tel_href( $phone ) {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $phone );
}

/** Menü a nyelvnek megfelelően (ha nincs angol menü, a magyart mutatja). */
function eterna_nav_menu( $class = 'et-menu' ) {
	$loc = ( 'en' === eterna_lang() && has_nav_menu( 'fomenu_en' ) ) ? 'fomenu_en' : 'fomenu';
	if ( has_nav_menu( $loc ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $loc,
				'container'      => false,
				'menu_class'     => $class,
				'depth'          => 2,
			)
		);
	} else {
		echo '<ul class="' . esc_attr( $class ) . '">';
		echo '<li><a href="' . esc_url( eterna_url( home_url( '/' ) ) ) . '">' . esc_html( eterna_t( 'Főoldal', 'Home' ) ) . '</a></li>';
		if ( eterna_has_plugin() ) {
			echo '<li><a href="' . esc_url( eterna_url( get_post_type_archive_link( 'ingatlan' ) ) ) . '">' . esc_html( eterna_t( 'Ingatlanok', 'Properties' ) ) . '</a></li>';
		}
		wp_list_pages( array( 'title_li' => '', 'depth' => 1 ) );
		echo '</ul>';
	}
}

/** A kedvencek oldal URL-je (az az oldal, amelyikben a Kedvenceim blokk van). */
function eterna_favorites_url() {
	$id = (int) get_option( 'eterna_fav_page' );
	if ( ! $id ) {
		$pages = get_posts( array( 'post_type' => 'page', 'posts_per_page' => 1, 's' => 'eterna/kedvencek', 'fields' => 'ids' ) );
		$id    = $pages ? $pages[0] : 0;
		if ( $id ) {
			update_option( 'eterna_fav_page', $id );
		}
	}
	return $id ? eterna_url( get_permalink( $id ) ) : '';
}

/* Szerkesztőben a blokk-előnézetek kapják meg a weboldal stílusát. */
add_action( 'enqueue_block_editor_assets', function () {
	wp_add_inline_style( 'wp-edit-blocks', '.et-editor-note{font-size:12px;color:#646970;background:#f0f6fc;padding:6px 10px;border-radius:4px;margin-bottom:8px}' );
} );

/* A lap címe angolul. */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( function_exists( 'eterna_title' ) && is_singular( 'ingatlan' ) ) {
		$parts['title'] = eterna_title( get_queried_object_id() );
	}
	if ( is_post_type_archive( 'ingatlan' ) ) {
		$parts['title'] = eterna_t( 'Ingatlanok', 'Properties' );
	}
	return $parts;
} );

/* Ingatlan meta leírás + megosztási kép (Facebook, Messenger). */
add_action( 'wp_head', function () {
	if ( ! eterna_has_plugin() || ! is_singular( 'ingatlan' ) ) {
		return;
	}
	$id   = get_queried_object_id();
	$desc = wp_strip_all_tags( eterna_format_price( $id ) . ' – ' . eterna_location( $id ) . '. ' . wp_trim_words( get_post_field( 'post_content', $id ), 25, '…' ) );
	$imgs = eterna_gallery_ids( $id );
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( eterna_title( $id ) ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( get_permalink( $id ) ) . '">' . "\n";
	if ( $imgs ) {
		echo '<meta property="og:image" content="' . esc_url( wp_get_attachment_image_url( $imgs[0], 'large' ) ) . '">' . "\n";
	}
}, 5 );

/* Kevesebb a blogosdi a menüben, ha nincs blog. */
add_filter( 'excerpt_more', function () {
	return '…';
} );
