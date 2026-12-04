<?php
/**
 * Címkék (pl. „CSOK Plusz / Otthon Start”, „Azonnal költözhető”, „Új építésű”).
 * Az adminisztrátor az Ingatlanok → Címkék menüben veszi fel és írja át őket;
 * az ingatlanosok az ingatlan-űrlapon pipálják be. Ami „szűrőként” van megjelölve,
 * az a keresőben is megjelenik.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ETERNA_TAX = 'et_cimke';

add_action( 'init', 'eterna_register_tags', 5 );
function eterna_register_tags() {
	register_taxonomy(
		ETERNA_TAX,
		ETERNA_PT,
		array(
			'labels'            => array(
				'name'          => 'Címkék',
				'singular_name' => 'Címke',
				'menu_name'     => 'Címkék',
				'all_items'     => 'Összes címke',
				'edit_item'     => 'Címke szerkesztése',
				'update_item'   => 'Címke mentése',
				'add_new_item'  => 'Új címke hozzáadása',
				'new_item_name' => 'Új címke neve',
				'search_items'  => 'Címke keresése',
				'not_found'     => 'Még nincs címke.',
				'back_to_items' => '← Vissza a címkékhez',
			),
			'public'            => false,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_admin_column' => false,
			'show_in_quick_edit' => false,
			'meta_box_cb'       => false,
			'hierarchical'      => false,
			'rewrite'           => false,
			'capabilities'      => array(
				'manage_terms' => 'manage_categories',
				'edit_terms'   => 'manage_categories',
				'delete_terms' => 'manage_categories',
				'assign_terms' => 'edit_ingatlanok',
			),
		)
	);
}

/** Választható színek (mind jól olvasható fehér felirattal). */
function eterna_tag_colors() {
	return array(
		'zold'    => array( 'Zöld', '#1e7d4f' ),
		'kek'     => array( 'Kék', '#007893' ),
		'narancs' => array( 'Narancs', '#a85200' ),
		'piros'   => array( 'Piros', '#b3261e' ),
		'lila'    => array( 'Lila', '#6b3fa0' ),
		'sotet'   => array( 'Sötétkék', '#0b2a3a' ),
	);
}

/** Egy címke adatai. */
function eterna_tag_data( $term ) {
	$colors = eterna_tag_colors();
	$c      = get_term_meta( $term->term_id, 'et_szin', true );
	$en     = get_term_meta( $term->term_id, 'et_nev_en', true );
	return array(
		'id'     => $term->term_id,
		'slug'   => $term->slug,
		'name'   => ( 'en' === eterna_lang() && $en ) ? $en : $term->name,
		'color'  => isset( $colors[ $c ] ) ? $colors[ $c ][1] : $colors['zold'][1],
		'filter' => '1' === get_term_meta( $term->term_id, 'et_szuro', true ),
	);
}

/** Az összes címke (sorrendben). */
function eterna_all_tags() {
	$terms = get_terms( array( 'taxonomy' => ETERNA_TAX, 'hide_empty' => false, 'orderby' => 'name' ) );
	return is_wp_error( $terms ) ? array() : $terms;
}

/** A keresőben szűrőként megjelenő címkék. */
function eterna_filter_tags() {
	return array_values(
		array_filter(
			eterna_all_tags(),
			function ( $t ) {
				return '1' === get_term_meta( $t->term_id, 'et_szuro', true );
			}
		)
	);
}

/** Egy ingatlan címkéi. */
function eterna_property_tags( $post_id ) {
	$terms = get_the_terms( $post_id, ETERNA_TAX );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms : array();
}

/** Címke-jelvények HTML-je. */
function eterna_tag_badges( $post_id ) {
	$out = '';
	foreach ( eterna_property_tags( $post_id ) as $t ) {
		$d    = eterna_tag_data( $t );
		$out .= '<span class="et-tag et-tag-custom" style="background:' . esc_attr( $d['color'] ) . '">' . esc_html( $d['name'] ) . '</span>';
	}
	return $out;
}

/* ---------- Admin: címke-űrlap mezői ---------- */

function eterna_tag_fields_html( $term = null ) {
	$en     = $term ? get_term_meta( $term->term_id, 'et_nev_en', true ) : '';
	$color  = $term ? get_term_meta( $term->term_id, 'et_szin', true ) : 'zold';
	$filter = $term ? get_term_meta( $term->term_id, 'et_szuro', true ) : '1';
	wp_nonce_field( 'eterna_tag', 'eterna_tag_nonce' );
	$rows = array(
		array( 'Név angolul', '<input type="text" name="et_nev_en" id="et_nev_en" value="' . esc_attr( $en ) . '"><p class="description">Az angol nyelvű oldalon ez jelenik meg. Üresen hagyva a magyar név.</p>' ),
	);
	$sel = '<select name="et_szin" id="et_szin">';
	foreach ( eterna_tag_colors() as $k => $c ) {
		$sel .= '<option value="' . esc_attr( $k ) . '"' . selected( $color ? $color : 'zold', $k, false ) . '>' . esc_html( $c[0] ) . '</option>';
	}
	$sel   .= '</select> <span id="et-szin-minta" class="et-tag-preview"></span><p class="description">A címke színe a weboldalon.</p>';
	$rows[] = array( 'Szín', $sel );
	$rows[] = array( 'Szűrő a keresőben', '<label><input type="checkbox" name="et_szuro" value="1"' . checked( $filter, '1', false ) . '> A látogatók szűrhetnek rá a keresőben</label>' );
	return $rows;
}

add_action( ETERNA_TAX . '_add_form_fields', function () {
	foreach ( eterna_tag_fields_html() as $r ) {
		echo '<div class="form-field"><label>' . esc_html( $r[0] ) . '</label>' . $r[1] . '</div>'; // phpcs:ignore
	}
} );

add_action( ETERNA_TAX . '_edit_form_fields', function ( $term ) {
	foreach ( eterna_tag_fields_html( $term ) as $r ) {
		echo '<tr class="form-field"><th scope="row">' . esc_html( $r[0] ) . '</th><td>' . $r[1] . '</td></tr>'; // phpcs:ignore
	}
} );

function eterna_save_tag_meta( $term_id ) {
	if ( ! isset( $_POST['eterna_tag_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['eterna_tag_nonce'] ), 'eterna_tag' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	$color = isset( $_POST['et_szin'] ) ? sanitize_key( $_POST['et_szin'] ) : 'zold';
	update_term_meta( $term_id, 'et_nev_en', isset( $_POST['et_nev_en'] ) ? sanitize_text_field( wp_unslash( $_POST['et_nev_en'] ) ) : '' );
	update_term_meta( $term_id, 'et_szin', array_key_exists( $color, eterna_tag_colors() ) ? $color : 'zold' );
	update_term_meta( $term_id, 'et_szuro', empty( $_POST['et_szuro'] ) ? '0' : '1' );
}
add_action( 'created_' . ETERNA_TAX, 'eterna_save_tag_meta' );
add_action( 'edited_' . ETERNA_TAX, 'eterna_save_tag_meta' );

/* Címke-lista oszlopai: szín, angol név, szűrő, ingatlanok száma. */
add_filter( 'manage_edit-' . ETERNA_TAX . '_columns', function () {
	return array(
		'cb'        => '<input type="checkbox" />',
		'name'      => 'Címke',
		'et_minta'  => 'Így néz ki',
		'et_en'     => 'Angolul',
		'et_szuro'  => 'Szűrő a keresőben',
		'posts'     => 'Ingatlanok',
	);
} );
add_filter( 'manage_' . ETERNA_TAX . '_custom_column', function ( $out, $col, $term_id ) {
	$t = get_term( $term_id, ETERNA_TAX );
	if ( ! $t || is_wp_error( $t ) ) {
		return $out;
	}
	switch ( $col ) {
		case 'et_minta':
			$d = eterna_tag_data( $t );
			return '<span class="et-tag-preview" style="background:' . esc_attr( $d['color'] ) . '">' . esc_html( $t->name ) . '</span>';
		case 'et_en':
			return esc_html( get_term_meta( $term_id, 'et_nev_en', true ) );
		case 'et_szuro':
			return '1' === get_term_meta( $term_id, 'et_szuro', true ) ? '✓ Igen' : '–';
	}
	return $out;
}, 10, 3 );

/* Egyszerűbb címkeoldal: a „slug” és a „leírás” mező felesleges. */
add_action( 'admin_head', function () {
	$s = get_current_screen();
	if ( $s && 'edit-' . ETERNA_TAX === $s->id ) {
		echo '<style>.term-slug-wrap,.term-description-wrap,.term-parent-wrap,.column-slug,.column-description,#tag-slug,.form-field.term-slug-wrap{display:none}.et-tag-preview{display:inline-block;padding:3px 10px;border-radius:999px;color:#fff;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.03em;white-space:nowrap}</style>';
		echo '<script>document.addEventListener("DOMContentLoaded",function(){var s=document.getElementById("et_szin"),m=document.getElementById("et-szin-minta"),n=document.getElementById("tag-name")||document.getElementById("name"),c=' . wp_json_encode( wp_list_pluck( array_map( function ( $c ) {
			return array( 'c' => $c[1] );
		}, eterna_tag_colors() ), 'c' ) ) . ';function u(){if(!s||!m)return;m.style.background=c[s.value];m.textContent=(n&&n.value)||"Minta";}if(s){s.addEventListener("change",u);}if(n){n.addEventListener("input",u);}u();});</script>';
		echo '<style>#col-left .form-wrap > p:first-child{font-size:14px}</style>';
	}
} );

add_action( ETERNA_TAX . '_pre_add_form', function () {
	echo '<p class="et-help" style="font-size:14px">A címkék az ingatlanok képén és adatlapján jelennek meg (pl. <em>CSOK Plusz / Otthon Start</em>, <em>Azonnal költözhető</em>, <em>Új építésű</em>). Az ingatlanosok az ingatlan szerkesztésekor pipálhatják be őket. Ha egy program neve megváltozik, elég itt átírni: minden ingatlannál frissül.</p>';
} );

/* ---------- Ingatlan-űrlap: címkék pipálása ---------- */

/** A címkék kiválasztója (az „Alapadatok” csoportban jelenik meg). */
function eterna_tag_picker( $post ) {
	$all = eterna_all_tags();
	$cur = wp_list_pluck( eterna_property_tags( $post->ID ), 'term_id' );
	echo '<div class="et-field et-wide et-tags-pick"><label>Címkék</label><div class="et-tag-checks">';
	if ( ! $all ) {
		echo '<span class="et-help">Még nincs címke.</span>';
	}
	foreach ( $all as $t ) {
		$d = eterna_tag_data( $t );
		echo '<label class="et-check"><input type="checkbox" name="et_cimkek[]" value="' . esc_attr( $t->term_id ) . '"' . checked( in_array( $t->term_id, $cur, true ), true, false ) . '> <span class="et-tag-dot" style="background:' . esc_attr( $d['color'] ) . '"></span>' . esc_html( $t->name ) . '</label>';
	}
	echo '</div>';
	if ( current_user_can( 'manage_categories' ) ) {
		echo '<p class="et-help">Új címkét az <a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . ETERNA_TAX . '&post_type=' . ETERNA_PT ) ) . '" target="_blank">Ingatlanok → Címkék</a> menüben vehetsz fel.</p>';
	} else {
		echo '<p class="et-help">Pipáld be, ami igaz erre az ingatlanra. Új címkét az adminisztrátor tud felvenni.</p>';
	}
	echo '</div>';
}

/* Mentés az ingatlannal együtt. */
add_action( 'save_post_' . ETERNA_PT, function ( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['eterna_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['eterna_nonce'] ), 'eterna_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'edit_ingatlanok' ) ) {
		return;
	}
	$ids = isset( $_POST['et_cimkek'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['et_cimkek'] ) ) : array(); // phpcs:ignore
	wp_set_object_terms( $post_id, array_values( array_filter( $ids ) ), ETERNA_TAX, false );
}, 20 );

/* Admin lista: címkék oszlop az „Állapot” mellett. */
add_filter( 'manage_' . ETERNA_PT . '_posts_columns', function ( $cols ) {
	$new = array();
	foreach ( $cols as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'et_statusz' === $k ) {
			$new['et_cimkek'] = 'Címkék';
		}
	}
	return $new;
}, 20 );
add_action( 'manage_' . ETERNA_PT . '_posts_custom_column', function ( $col, $id ) {
	if ( 'et_cimkek' === $col ) {
		$names = wp_list_pluck( eterna_property_tags( $id ), 'name' );
		echo $names ? esc_html( implode( ', ', $names ) ) : '–';
	}
}, 10, 2 );

/* ---------- Átállás: a régi CSOK-pipa címkévé alakul ---------- */
function eterna_tags_migrate() {
	eterna_register_tags();
	$term = term_exists( 'CSOK Plusz / Otthon Start', ETERNA_TAX );
	if ( ! $term ) {
		$term = wp_insert_term( 'CSOK Plusz / Otthon Start', ETERNA_TAX, array( 'slug' => 'csok-plusz-otthon-start' ) );
		if ( is_wp_error( $term ) ) {
			return;
		}
		update_term_meta( $term['term_id'], 'et_nev_en', 'Subsidy eligible' );
		update_term_meta( $term['term_id'], 'et_szin', 'zold' );
		update_term_meta( $term['term_id'], 'et_szuro', '1' );
	}
	$tid = (int) ( is_array( $term ) ? $term['term_id'] : $term );
	$old = get_posts( array( 'post_type' => ETERNA_PT, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_et_csok', 'meta_value' => '1' ) ); // phpcs:ignore
	foreach ( $old as $pid ) {
		wp_set_object_terms( $pid, array( $tid ), ETERNA_TAX, true );
		delete_post_meta( $pid, '_et_csok' );
	}
	delete_post_meta_by_key( '_et_csok' );
}
