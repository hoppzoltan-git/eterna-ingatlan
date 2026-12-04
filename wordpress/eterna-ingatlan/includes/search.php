<?php
/**
 * Kereső: a /ingatlanok/ oldal szűrői (GET paraméterek alapján).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A keresőben használt paraméterek, tisztítva. */
function eterna_search_params() {
	$g = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification
	$p = array();
	foreach ( array( 'ugylet', 'tipus', 'megye', 'kerulet', 'rendezes', 'nezet' ) as $k ) {
		$p[ $k ] = isset( $g[ $k ] ) && is_string( $g[ $k ] ) ? sanitize_text_field( $g[ $k ] ) : '';
	}
	$p['telepules'] = isset( $g['telepules'] ) && is_string( $g['telepules'] ) ? sanitize_text_field( $g['telepules'] ) : '';
	$p['q']         = isset( $g['q'] ) && is_string( $g['q'] ) ? sanitize_text_field( $g['q'] ) : '';
	foreach ( array( 'ar_min', 'ar_max', 'ter_min', 'ter_max', 'szoba_min' ) as $k ) {
		$v       = isset( $g[ $k ] ) && is_string( $g[ $k ] ) ? preg_replace( '/[^0-9]/', '', $g[ $k ] ) : '';
		$p[ $k ] = '' === $v ? '' : (int) $v;
	}
	$p['cimke'] = array();
	if ( isset( $g['cimke'] ) ) {
		$p['cimke'] = array_values( array_filter( array_map( 'sanitize_title', (array) $g['cimke'] ) ) );
	}
	return $p;
}

/** meta_query a szűrőkből. */
function eterna_build_meta_query( $p, $hide_closed = true ) {
	$mq = array( 'relation' => 'AND' );
	foreach ( array( 'ugylet', 'tipus', 'megye', 'kerulet' ) as $k ) {
		if ( $p[ $k ] && isset( eterna_options( $k )[ $p[ $k ] ] ) ) {
			$mq[] = array( 'key' => '_et_' . $k, 'value' => $p[ $k ] );
		}
	}
	if ( $p['telepules'] ) {
		$mq[] = array( 'key' => '_et_telepules', 'value' => $p['telepules'] );
	}
	$ranges = array(
		'ar'          => array( 'ar_min', 'ar_max' ),
		'alapterulet' => array( 'ter_min', 'ter_max' ),
	);
	foreach ( $ranges as $field => $mm ) {
		if ( '' !== $p[ $mm[0] ] && $p[ $mm[0] ] > 0 ) {
			$mq[] = array( 'key' => '_et_' . $field, 'value' => $p[ $mm[0] ], 'compare' => '>=', 'type' => 'NUMERIC' );
		}
		if ( '' !== $p[ $mm[1] ] && $p[ $mm[1] ] > 0 ) {
			$mq[] = array( 'key' => '_et_' . $field, 'value' => $p[ $mm[1] ], 'compare' => '<=', 'type' => 'NUMERIC' );
		}
	}
	if ( '' !== $p['szoba_min'] && $p['szoba_min'] > 0 ) {
		$mq[] = array( 'key' => '_et_szobak', 'value' => $p['szoba_min'], 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	if ( $hide_closed ) {
		$mq[] = array(
			'relation' => 'OR',
			array( 'key' => '_et_statusz', 'value' => array( 'eladva', 'kiadva' ), 'compare' => 'NOT IN' ),
			array( 'key' => '_et_statusz', 'compare' => 'NOT EXISTS' ),
		);
	}
	return $mq;
}

/** tax_query a címke-szűrőkből (mindegyik kiválasztott címkének teljesülnie kell). */
function eterna_build_tax_query( $p ) {
	if ( empty( $p['cimke'] ) || ! is_array( $p['cimke'] ) ) {
		return array();
	}
	$tq = array( 'relation' => 'AND' );
	foreach ( $p['cimke'] as $slug ) {
		$tq[] = array( 'taxonomy' => ETERNA_TAX, 'field' => 'slug', 'terms' => $slug );
	}
	return $tq;
}

/** Rendezés beállítása egy lekérdezésen. */
function eterna_apply_order( $q, $rendezes ) {
	switch ( $rendezes ) {
		case 'ar_fel':
		case 'ar_le':
			$q->set( 'meta_key', '_et_ar' );
			$q->set( 'orderby', 'meta_value_num' );
			$q->set( 'order', 'ar_fel' === $rendezes ? 'ASC' : 'DESC' );
			break;
		case 'terulet':
			$q->set( 'meta_key', '_et_alapterulet' );
			$q->set( 'orderby', 'meta_value_num' );
			$q->set( 'order', 'DESC' );
			break;
		default:
			$q->set( 'orderby', 'date' );
			$q->set( 'order', 'DESC' );
	}
}

/* A főlekérdezés módosítása az ingatlanlistán és a munkatárs oldalán. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_post_type_archive( ETERNA_PT ) ) {
		$p = eterna_search_params();
		$q->set( 'meta_query', eterna_build_meta_query( $p ) );
		$q->set( 'tax_query', eterna_build_tax_query( $p ) );
		$q->set( 'posts_per_page', 12 );
		if ( $p['q'] ) {
			$q->set( 's', $p['q'] );
		}
		eterna_apply_order( $q, $p['rendezes'] );
	} elseif ( $q->is_author() ) {
		$q->set( 'post_type', ETERNA_PT );
		$q->set( 'posts_per_page', 12 );
		$q->set( 'meta_query', eterna_build_meta_query( eterna_search_params() ) );
	}
} );

/** Térképes pontok egy lekérdezés összes találatához (lapozás nélkül). */
function eterna_map_points_for_current_search() {
	$p    = eterna_search_params();
	$args = array(
		'post_type'      => ETERNA_PT,
		'post_status'    => 'publish',
		'posts_per_page' => 500,
		'fields'         => 'ids',
		'meta_query'     => eterna_build_meta_query( $p ), // phpcs:ignore
		'tax_query'      => eterna_build_tax_query( $p ), // phpcs:ignore
		'no_found_rows'  => true,
	);
	if ( $p['q'] ) {
		$args['s'] = $p['q'];
	}
	if ( is_author() ) {
		$args['author'] = get_queried_object_id();
	}
	return eterna_map_points( get_posts( $args ) );
}

/** Térképes pontok azonosítók alapján. */
function eterna_map_points( $ids ) {
	$out = array();
	foreach ( $ids as $id ) {
		$lat = eterna_get( $id, 'lat' );
		$lng = eterna_get( $id, 'lng' );
		if ( '' === $lat || '' === $lng ) {
			continue;
		}
		$img   = eterna_gallery_ids( $id );
		$out[] = array(
			'lat'   => (float) $lat,
			'lng'   => (float) $lng,
			'title' => eterna_title( $id ),
			'price' => eterna_format_price( $id ),
			'loc'   => eterna_location( $id ),
			'url'   => get_permalink( $id ),
			'img'   => $img ? wp_get_attachment_image_url( $img[0], 'medium' ) : '',
		);
	}
	return $out;
}

/** Kiemelt (vagy legújabb) ingatlanok. */
function eterna_featured_ids( $count = 6, $only_featured = true, $ugylet = '' ) {
	$p          = eterna_search_params();
	$p          = array_map( function () {
		return '';
	}, $p );
	$p['cimke'] = array();
	$p['ugylet'] = $ugylet;
	$mq          = eterna_build_meta_query( $p );
	if ( $only_featured ) {
		$mq[] = array( 'key' => '_et_kiemelt', 'value' => '1' );
	}
	$ids = get_posts(
		array(
			'post_type'      => ETERNA_PT,
			'post_status'    => 'publish',
			'posts_per_page' => $count,
			'fields'         => 'ids',
			'meta_query'     => $mq, // phpcs:ignore
		)
	);
	if ( $only_featured && count( $ids ) < $count ) {
		$more = get_posts(
			array(
				'post_type'      => ETERNA_PT,
				'post_status'    => 'publish',
				'posts_per_page' => $count - count( $ids ),
				'fields'         => 'ids',
				'post__not_in'   => $ids ? $ids : array( 0 ),
				'meta_query'     => eterna_build_meta_query( $p ), // phpcs:ignore
			)
		);
		$ids = array_merge( $ids, $more );
	}
	return $ids;
}
