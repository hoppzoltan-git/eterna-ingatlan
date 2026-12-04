<?php
/**
 * Kétnyelvűség (magyar / angol) egyszerűen: az angol oldalak címe ?lang=en.
 * Az oldalaknak (Bemutatkozás, Kapcsolat…) meg lehet adni az angol párját.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Az aktuális nyelv: 'hu' vagy 'en'. */
function eterna_lang() {
	static $lang = null;
	if ( null !== $lang ) {
		return $lang;
	}
	$lang = ( ! is_admin() && isset( $_GET['lang'] ) && 'en' === $_GET['lang'] ) ? 'en' : 'hu'; // phpcs:ignore WordPress.Security.NonceVerification
	if ( wp_doing_ajax() && isset( $_REQUEST['lang'] ) && 'en' === $_REQUEST['lang'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		$lang = 'en';
	}
	return $lang;
}

/** Szöveg az aktuális nyelven. */
function eterna_t( $hu, $en ) {
	return 'en' === eterna_lang() ? $en : $hu;
}

/** echo + escape változat. */
function eterna_e( $hu, $en ) {
	echo esc_html( eterna_t( $hu, $en ) );
}

/** Belső link kiegészítése a nyelvvel. */
function eterna_url( $url ) {
	if ( 'en' === eterna_lang() && false === strpos( $url, 'lang=en' ) ) {
		return add_query_arg( 'lang', 'en', $url );
	}
	return $url;
}

/** Ugyanez az oldal a másik nyelven (nyelvváltóhoz). */
function eterna_switch_url( $to ) {
	$scheme = is_ssl() ? 'https://' : 'http://';
	$host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$uri    = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$url    = remove_query_arg( 'lang', $scheme . $host . $uri );
	return 'en' === $to ? add_query_arg( 'lang', 'en', $url ) : $url;
}

/* A WordPress által generált belső linkek is kapják meg a nyelvet. */
add_action( 'init', function () {
	if ( is_admin() || 'en' !== eterna_lang() ) {
		return;
	}
	foreach ( array( 'post_link', 'page_link', 'post_type_link', 'author_link', 'post_type_archive_link', 'term_link', 'day_link', 'month_link', 'year_link' ) as $hook ) {
		add_filter( $hook, 'eterna_url', 99 );
	}
	add_filter( 'nav_menu_link_attributes', function ( $atts ) {
		if ( ! empty( $atts['href'] ) && 0 === strpos( $atts['href'], home_url() ) ) {
			$atts['href'] = eterna_url( $atts['href'] );
		}
		return $atts;
	}, 99 );
	add_filter( 'paginate_links', 'eterna_url', 99 );
	add_filter( 'language_attributes', function ( $out ) {
		return preg_replace( '/lang="[^"]*"/', 'lang="en"', $out );
	} );
	add_filter( 'locale', function () {
		return 'en_US';
	} );
} );

/** Az oldal azonosítója, amelynek a tartalmát mutatni kell (angolul az angol pár). */
function eterna_lang_page_id( $page_id ) {
	if ( 'en' === eterna_lang() ) {
		$en = (int) get_post_meta( $page_id, '_eterna_en_page', true );
		if ( $en && 'publish' === get_post_status( $en ) ) {
			return $en;
		}
	}
	return $page_id;
}

/* Oldalszerkesztőben: „Angol változat” kiválasztása. */
add_action( 'add_meta_boxes_page', function () {
	add_meta_box( 'eterna_en_page', 'Angol nyelvű változat', 'eterna_en_page_box', 'page', 'side', 'default' );
} );

function eterna_en_page_box( $post ) {
	wp_nonce_field( 'eterna_en_page', 'eterna_en_page_nonce' );
	$current = (int) get_post_meta( $post->ID, '_eterna_en_page', true );
	echo '<p style="margin-top:0">Ha ennek az oldalnak van angol párja, válaszd ki. Az angol weboldalon („EN”) helyette az jelenik meg.</p>';
	wp_dropdown_pages(
		array(
			'name'              => 'eterna_en_page',
			'selected'          => $current,
			'show_option_none'  => '— nincs angol változat —',
			'option_none_value' => 0,
			'exclude'           => array( $post->ID ),
		)
	);
}

add_action( 'save_post_page', function ( $post_id ) {
	if ( ! isset( $_POST['eterna_en_page_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['eterna_en_page_nonce'] ), 'eterna_en_page' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_eterna_en_page', isset( $_POST['eterna_en_page'] ) ? absint( $_POST['eterna_en_page'] ) : 0 );
} );
