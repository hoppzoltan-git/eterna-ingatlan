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
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	$min = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && file_exists( $dir . '/assets/dist/eterna.min.css' );
	if ( $min ) {
		wp_enqueue_style( 'eterna', $uri . '/assets/dist/eterna.min.css', array(), ETERNA_THEME_VERSION . '-' . filemtime( $dir . '/assets/dist/eterna.min.css' ) );
		wp_enqueue_script( 'eterna', $uri . '/assets/dist/theme.min.js', array(), ETERNA_THEME_VERSION . '-' . filemtime( $dir . '/assets/dist/theme.min.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	} else {
		wp_enqueue_style( 'eterna-fonts', $uri . '/assets/fonts.css', array(), ETERNA_THEME_VERSION );
		wp_enqueue_style( 'eterna', get_stylesheet_uri(), array( 'eterna-fonts' ), ETERNA_THEME_VERSION );
		wp_enqueue_script( 'eterna', $uri . '/assets/theme.js', array(), ETERNA_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
	$css = eterna_theme_color_css();
	if ( $css ) {
		wp_add_inline_style( 'eterna', $css );
	}
} );

/* A leggyakoribb betűk előtöltése (gyorsabb első megjelenés). */
add_action( 'wp_head', function () {
	$u = get_template_directory_uri() . '/assets/fonts/';
	foreach ( array( 'montserrat-latin-400-normal.woff2', 'montserrat-latin-ext-400-normal.woff2', 'montserrat-latin-700-normal.woff2' ) as $f ) {
		echo '<link rel="preload" href="' . esc_url( $u . $f ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
}, 1 );

/* Emoji-szkript kikapcsolása (felesleges letöltés). */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
} );

/** Ha a beállításokban más színeket választanak. */
function eterna_theme_color_css() {
	$out = '';
	$c   = sanitize_hex_color( eterna_opt( 'eterna_color' ) );
	if ( $c && '#01b1d7' !== strtolower( $c ) ) {
		$out .= '--et-c:' . $c . ';--et-c-dark:' . eterna_shade( $c, -0.18 ) . ';';
	}
	$d = sanitize_hex_color( eterna_opt( 'eterna_color_dark' ) );
	if ( $d && '#0b2a3a' !== strtolower( $d ) ) {
		$out .= '--et-d:' . $d . ';';
	}
	return $out ? ':root{' . $out . '}' : '';
}

/** Szín sötétítése / világosítása (-1…1). */
function eterna_shade( $hex, $p ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$rgb = array_map( 'hexdec', str_split( $hex, 2 ) );
	foreach ( $rgb as &$v ) {
		$v = (int) round( $p < 0 ? $v * ( 1 + $p ) : $v + ( 255 - $v ) * $p );
	}
	return sprintf( '#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] );
}

/** Kis „Szerkesztés” gomb a weboldalon, csak bejelentkezett, jogosult felhasználóknak. */
function eterna_edit_pill( $url, $label, $class = '' ) {
	if ( ! $url || ! is_user_logged_in() ) {
		return;
	}
	echo '<a class="et-edit-pill ' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M3 17.3V21h3.7L17.8 9.9l-3.7-3.7L3 17.3zM20.7 7a1 1 0 0 0 0-1.4l-2.3-2.3a1 1 0 0 0-1.4 0l-1.8 1.8 3.7 3.7L20.7 7z"/></svg>' . esc_html( $label ) . '</a>';
}

/** A beállítások oldal egy szakasza (ha a felhasználó módosíthatja). */
function eterna_settings_url( $section ) {
	return current_user_can( 'edit_theme_options' ) ? admin_url( 'admin.php?page=eterna-beallitasok#et-' . $section ) : '';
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
	if ( ! eterna_has_plugin() || ! is_singular( 'ingatlan' ) || defined( 'WPSEO_VERSION' ) ) {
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

/* Leírás a keresőknek, ha nincs SEO-bővítmény (a Yoast saját leírást ad). */
add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) || is_singular( 'ingatlan' ) ) {
		return;
	}
	$desc = '';
	if ( is_front_page() ) {
		$desc = eterna_txt( 'eterna_about' );
	} elseif ( is_post_type_archive( 'ingatlan' ) ) {
		$desc = eterna_t( 'Eladó és kiadó ingatlanok', 'Properties for sale and rent' ) . ' – ' . get_bloginfo( 'name' ) . '. ' . eterna_txt( 'eterna_about' );
	} elseif ( is_author() && function_exists( 'eterna_agent_data' ) ) {
		$a    = eterna_agent_data( get_queried_object_id() );
		$desc = $a ? $a['name'] . ( $a['title'] ? ', ' . $a['title'] : '' ) . ' – ' . get_bloginfo( 'name' ) : '';
	} elseif ( is_singular() ) {
		$src  = function_exists( 'eterna_lang_page_id' ) && is_page() ? eterna_lang_page_id( get_queried_object_id() ) : get_queried_object_id();
		$desc = has_excerpt( $src ) ? get_the_excerpt( $src ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $src ) ) ), 26, '…' );
	}
	$desc = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $desc ) ) );
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
}, 5 );

/* Alap böngészőfül-ikon, amíg nincs saját feltöltve (Testreszabás → Webhely ikon). */
add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_url( get_template_directory_uri() . '/assets/favicon.svg' ) . '" type="image/svg+xml">' . "\n";
	}
}, 2 );

/* Kevesebb a blogosdi a menüben, ha nincs blog. */
add_filter( 'excerpt_more', function () {
	return '…';
} );
