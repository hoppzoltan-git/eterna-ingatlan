<?php
/**
 * Az „Ingatlan” bejegyzéstípus, mentés és az admin lista oszlopai.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'eterna_register_post_types' );
function eterna_register_post_types() {
	register_post_type(
		ETERNA_PT,
		array(
			'labels'          => array(
				'name'                  => 'Ingatlanok',
				'singular_name'         => 'Ingatlan',
				'menu_name'             => 'Ingatlanok',
				'all_items'             => 'Összes ingatlan',
				'add_new'               => 'Új ingatlan',
				'add_new_item'          => 'Új ingatlan feltöltése',
				'edit_item'             => 'Ingatlan szerkesztése',
				'new_item'              => 'Új ingatlan',
				'view_item'             => 'Megtekintés a weboldalon',
				'view_items'            => 'Ingatlanok a weboldalon',
				'search_items'          => 'Keresés az ingatlanok között',
				'not_found'             => 'Még nincs ingatlan. Kattints az „Új ingatlan” gombra!',
				'not_found_in_trash'    => 'A lomtár üres.',
				'featured_image'        => 'Borítókép',
				'set_featured_image'    => 'Borítókép beállítása',
				'remove_featured_image' => 'Borítókép eltávolítása',
				'item_published'        => 'Az ingatlan megjelent a weboldalon.',
				'item_updated'          => 'Az ingatlan adatai frissültek.',
			),
			'public'          => true,
			'has_archive'     => 'ingatlanok',
			'rewrite'         => array( 'slug' => 'ingatlan', 'with_front' => false ),
			'menu_position'   => 3,
			'menu_icon'       => 'dashicons-admin-home',
			'supports'        => array( 'title', 'editor', 'author', 'thumbnail' ),
			'capability_type' => array( 'ingatlan', 'ingatlanok' ),
			'map_meta_cap'    => true,
			'show_in_rest'    => true,
		)
	);
}

/* Az ingatlanok egyszerű, klasszikus űrlapon szerkeszthetők (nem blokkszerkesztővel). */
add_filter( 'use_block_editor_for_post_type', function ( $use, $type ) {
	return ETERNA_PT === $type ? false : $use;
}, 10, 2 );

/* Mentés. */
add_action( 'save_post_' . ETERNA_PT, 'eterna_save_property', 10, 2 );
function eterna_save_property( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['eterna_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['eterna_nonce'] ), 'eterna_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$data    = isset( $_POST['et'] ) && is_array( $_POST['et'] ) ? wp_unslash( $_POST['et'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$missing = array();

	foreach ( eterna_fields() as $key => $f ) {
		$raw = isset( $data[ $key ] ) ? $data[ $key ] : '';
		switch ( $f['type'] ) {
			case 'checkbox':
				$val = $raw ? '1' : '';
				break;
			case 'number':
				$raw = str_replace( array( ' ', "\xc2\xa0", 'Ft', 'ft', 'm²', 'm2' ), '', (string) $raw );
				$raw = str_replace( ',', '.', $raw );
				$val = ( '' === $raw || ! is_numeric( $raw ) ) ? '' : (string) ( 0 + $raw );
				break;
			case 'select':
				$opts = eterna_options( $key );
				$val  = isset( $opts[ $raw ] ) ? $raw : '';
				break;
			case 'textarea':
				$val = wp_kses_post( $raw );
				break;
			case 'hidden':
				$val = is_numeric( $raw ) ? (string) round( (float) $raw, 7 ) : '';
				break;
			default:
				$val = sanitize_text_field( $raw );
		}
		if ( 'telepules' === $key && $val ) {
			$val = mb_convert_case( mb_substr( $val, 0, 1 ), MB_CASE_UPPER ) . mb_substr( $val, 1 );
		}
		if ( 'kerulet' === $key && isset( $data['megye'] ) && 'budapest' !== $data['megye'] ) {
			$val = '';
		}
		if ( ! empty( $f['required'] ) && '' === $val ) {
			$missing[] = $f['label'];
		}
		update_post_meta( $post_id, '_et_' . $key, $val );
	}

	// Budapestnél a település automatikusan Budapest.
	if ( isset( $data['megye'] ) && 'budapest' === $data['megye'] && ! eterna_get( $post_id, 'telepules' ) ) {
		update_post_meta( $post_id, '_et_telepules', 'Budapest' );
		$missing = array_diff( $missing, array( 'Település' ) );
	}

	// Galéria + borítókép (az első kép).
	$gallery = isset( $_POST['et_galeria'] ) ? sanitize_text_field( wp_unslash( $_POST['et_galeria'] ) ) : '';
	$ids     = array_values( array_filter( array_map( 'absint', explode( ',', $gallery ) ) ) );
	update_post_meta( $post_id, '_et_galeria', implode( ',', $ids ) );
	if ( $ids ) {
		set_post_thumbnail( $post_id, $ids[0] );
	} else {
		delete_post_thumbnail( $post_id );
	}
	if ( ! $ids ) {
		$missing[] = 'Legalább egy fénykép';
	}

	// Ha valami kötelező hiányzik, piszkozat marad, és szólunk.
	if ( $missing ) {
		set_transient( 'eterna_missing_' . get_current_user_id(), array_values( array_unique( $missing ) ), 60 );
		if ( 'publish' === $post->post_status ) {
			remove_action( 'save_post_' . ETERNA_PT, 'eterna_save_property', 10 );
			wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
			add_action( 'save_post_' . ETERNA_PT, 'eterna_save_property', 10, 2 );
			set_transient( 'eterna_unpublished_' . get_current_user_id(), 1, 60 );
		}
	}
	wp_cache_delete( 'eterna_towns' );
}

/* Figyelmeztetés a hiányzó adatokról. */
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || ETERNA_PT !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}
	$uid     = get_current_user_id();
	$missing = get_transient( 'eterna_missing_' . $uid );
	if ( ! $missing ) {
		return;
	}
	delete_transient( 'eterna_missing_' . $uid );
	$unpub = get_transient( 'eterna_unpublished_' . $uid );
	delete_transient( 'eterna_unpublished_' . $uid );
	echo '<div class="notice notice-warning et-notice"><p><strong>';
	echo $unpub ? 'Az ingatlant elmentettük, de még NEM jelent meg a weboldalon, mert hiányzik:' : 'Elmentve. Mielőtt közzéteszed, még töltsd ki:';
	echo '</strong></p><ul style="list-style:disc;margin-left:20px">';
	foreach ( $missing as $m ) {
		echo '<li>' . esc_html( $m ) . '</li>';
	}
	echo '</ul><p>Pótold ezeket, majd kattints újra a <strong>Közzététel</strong> gombra.</p></div>';
} );

/* Saját üzenetek a mentés után. */
add_filter( 'post_updated_messages', function ( $m ) {
	$m[ ETERNA_PT ] = array(
		1  => 'Az ingatlan adatai frissültek.',
		4  => 'Az ingatlan adatai frissültek.',
		6  => 'Az ingatlan megjelent a weboldalon.',
		7  => 'Elmentve.',
		8  => 'Elküldve jóváhagyásra.',
		10 => 'Piszkozat elmentve – még nem látszik a weboldalon.',
	);
	return $m;
} );

/* Admin lista oszlopai. */
add_filter( 'manage_' . ETERNA_PT . '_posts_columns', function () {
	return array(
		'cb'         => '<input type="checkbox" />',
		'et_kep'     => 'Kép',
		'title'      => 'Hirdetés címe',
		'et_ar'      => 'Ár',
		'et_tipus'   => 'Típus',
		'et_hely'    => 'Település',
		'et_statusz' => 'Állapot',
		'author'     => 'Feltöltötte',
		'date'       => 'Dátum',
	);
} );

add_action( 'manage_' . ETERNA_PT . '_posts_custom_column', function ( $col, $id ) {
	switch ( $col ) {
		case 'et_kep':
			$ids = eterna_gallery_ids( $id );
			if ( $ids ) {
				echo wp_get_attachment_image( $ids[0], array( 72, 54 ), false, array( 'style' => 'width:72px;height:54px;object-fit:cover;border-radius:4px' ) );
			} else {
				echo '<span class="dashicons dashicons-format-image" style="color:#c3c4c7;font-size:32px;width:32px;height:32px" title="Nincs kép"></span>';
			}
			break;
		case 'et_ar':
			echo esc_html( eterna_format_price( $id ) );
			break;
		case 'et_tipus':
			echo esc_html( trim( eterna_option_label( 'ugylet', eterna_get( $id, 'ugylet' ) ) . ' ' . mb_strtolower( eterna_option_label( 'tipus', eterna_get( $id, 'tipus' ) ) ) ) );
			break;
		case 'et_hely':
			echo esc_html( eterna_location( $id ) );
			break;
		case 'et_statusz':
			$s = eterna_get( $id, 'statusz' ) ? eterna_get( $id, 'statusz' ) : 'aktiv';
			echo '<span class="et-badge et-badge-' . esc_attr( $s ) . '">' . esc_html( eterna_option_label( 'statusz', $s ) ) . '</span>';
			if ( eterna_get( $id, 'kiemelt' ) ) {
				echo ' <span class="et-badge et-badge-kiemelt">Kiemelt</span>';
			}
			break;
	}
}, 10, 2 );

/* Szűrők a lista fölött. */
add_action( 'restrict_manage_posts', function ( $type ) {
	if ( ETERNA_PT !== $type ) {
		return;
	}
	foreach ( array( 'ugylet' => 'Eladó és kiadó', 'tipus' => 'Minden típus', 'statusz' => 'Minden állapot' ) as $key => $all ) {
		$cur = isset( $_GET[ 'et_' . $key ] ) ? sanitize_key( $_GET[ 'et_' . $key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<select name="et_' . esc_attr( $key ) . '"><option value="">' . esc_html( $all ) . '</option>';
		foreach ( eterna_options( $key ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l[0] ) . '</option>';
		}
		echo '</select>';
	}
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || ETERNA_PT !== $q->get( 'post_type' ) ) {
		return;
	}
	$mq = array();
	foreach ( array( 'ugylet', 'tipus', 'statusz' ) as $key ) {
		if ( ! empty( $_GET[ 'et_' . $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$mq[] = array( 'key' => '_et_' . $key, 'value' => sanitize_key( $_GET[ 'et_' . $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
	if ( $mq ) {
		$q->set( 'meta_query', $mq );
	}
} );

/* „Gyors szerkesztés” helyett csak a teljes űrlap (kevesebb hibalehetőség). */
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( ETERNA_PT === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'] );
		if ( isset( $actions['view'] ) ) {
			$actions['view'] = str_replace( '>Megtekintés<', '>Megnézem a weboldalon<', $actions['view'] );
		}
	}
	return $actions;
}, 10, 2 );
