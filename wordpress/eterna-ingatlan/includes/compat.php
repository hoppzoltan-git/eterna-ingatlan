<?php
/**
 * Együttműködés más bővítményekkel (Yoast SEO, Site Kit) és gyorsítás.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Yoast SEO ---------- */

/** Automatikus leírás egy ingatlanhoz (ha a Yoast-ban nincs megadva). */
function eterna_auto_description( $id ) {
	$parts = array_filter(
		array(
			eterna_option_label( 'ugylet', eterna_get( $id, 'ugylet' ) ) . ' ' . mb_strtolower( eterna_option_label( 'tipus', eterna_get( $id, 'tipus' ) ) ),
			eterna_location( $id ),
			eterna_format_price( $id ),
			eterna_get( $id, 'alapterulet' ) ? eterna_num( eterna_get( $id, 'alapterulet' ) ) . ' m²' : '',
			eterna_get( $id, 'szobak' ) ? eterna_get( $id, 'szobak' ) . ' ' . eterna_t( 'szoba', 'rooms' ) : '',
		)
	);
	$desc = trim( implode( ', ', $parts ) );
	$body = wp_strip_all_tags( get_post_field( 'post_content', $id ) );
	if ( $body ) {
		$desc .= '. ' . wp_trim_words( $body, 18, '…' );
	}
	return $desc;
}

add_filter( 'wpseo_metadesc', function ( $desc ) {
	if ( ! $desc && is_singular( ETERNA_PT ) ) {
		return eterna_auto_description( get_queried_object_id() );
	}
	return $desc;
} );
add_filter( 'wpseo_opengraph_desc', function ( $desc ) {
	if ( ! $desc && is_singular( ETERNA_PT ) ) {
		return eterna_auto_description( get_queried_object_id() );
	}
	return $desc;
} );

/* A Yoast doboz az ingatlan-űrlap legalján legyen, az ingatlanosok elől pedig rejtve. */
add_filter( 'wpseo_metabox_prio', function () {
	return 'low';
} );
add_action( 'add_meta_boxes', function () {
	if ( function_exists( 'eterna_is_agent_only' ) && eterna_is_agent_only() ) {
		remove_meta_box( 'wpseo_meta', ETERNA_PT, 'normal' );
	}
}, 100 );
add_filter( 'manage_edit-' . ETERNA_PT . '_columns', function ( $cols ) {
	if ( function_exists( 'eterna_is_agent_only' ) && eterna_is_agent_only() ) {
		foreach ( array_keys( $cols ) as $k ) {
			if ( 0 === strpos( $k, 'wpseo' ) ) {
				unset( $cols[ $k ] );
			}
		}
	}
	return $cols;
}, 100 );

/* Az angol párként létrehozott oldalak nem kerülnek külön a keresőkbe (a ?lang=en változatuk igen). */
function eterna_en_page_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = get_posts( array( 'post_type' => 'page', 'meta_key' => '_eterna_is_en', 'fields' => 'ids', 'posts_per_page' => -1 ) ); // phpcs:ignore
	}
	return $ids;
}
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	return array_merge( (array) $ids, eterna_en_page_ids() );
} );
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $type ) {
	if ( 'page' === $type ) {
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? $args['post__not_in'] : array(), eterna_en_page_ids() );
	}
	return $args;
}, 10, 2 );

/* Ha valaki közvetlenül egy angol pároldalt nyit meg, a magyar oldal angol nézetére irányítjuk. */
add_action( 'template_redirect', function () {
	if ( ! is_page() || is_preview() ) {
		return;
	}
	$id = get_queried_object_id();
	if ( ! get_post_meta( $id, '_eterna_is_en', true ) ) {
		return;
	}
	$hu = get_posts( array( 'post_type' => 'page', 'meta_key' => '_eterna_en_page', 'meta_value' => $id, 'fields' => 'ids', 'posts_per_page' => 1 ) ); // phpcs:ignore
	if ( $hu ) {
		$target = (int) $hu[0] === (int) get_option( 'page_on_front' ) ? home_url( '/' ) : get_permalink( $hu[0] );
		wp_safe_redirect( add_query_arg( 'lang', 'en', $target ), 301 );
		exit;
	}
} );

/* ---------- Gyorsítás ---------- */

/* Az új feltöltött képekből WebP változat készül (kisebb fájl, gyorsabb oldal), ha a tárhely támogatja. */
add_filter( 'image_editor_output_format', function ( $formats ) {
	if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		$formats['image/jpeg'] = 'image/webp';
	}
	return $formats;
} );

/* Nagy fotók automatikus kicsinyítése feltöltéskor (a WordPress 2560 px-re vágja; mi 2000-re). */
add_filter( 'big_image_size_threshold', function () {
	return 2000;
} );
