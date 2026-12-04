<?php
/**
 * Megtekintési naptár: időpontok ingatlanonként, ügyféllel, munkatárssal, állapottal.
 * - havi naptár és közelgő lista, ütközésfigyelés (ugyanaz az ingatlan vagy munkatárs),
 * - a megtekintési nyilatkozat közvetlenül a megtekintéshez tölthető fel,
 * - az ügyfél telefonszáma bekerül a hívólistába,
 * - feliratkozható naptár (iCal) a telefonra / Google Naptárba.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eterna_viewings_table() {
	global $wpdb;
	return $wpdb->prefix . 'et_megtekintesek';
}

function eterna_viewings_install_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = eterna_viewings_table();
	dbDelta(
		"CREATE TABLE $t (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		ingatlan_id bigint(20) unsigned NOT NULL DEFAULT 0,
		kezdes datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
		idotartam smallint(5) unsigned NOT NULL DEFAULT 30,
		munkatars bigint(20) unsigned NOT NULL DEFAULT 0,
		ugyfel_nev varchar(190) NOT NULL DEFAULT '',
		ugyfel_tel varchar(64) NOT NULL DEFAULT '',
		ugyfel_email varchar(190) NOT NULL DEFAULT '',
		allapot varchar(32) NOT NULL DEFAULT 'tervezett',
		megjegyzes text NULL,
		letrehozta bigint(20) unsigned NOT NULL DEFAULT 0,
		letrehozva datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
		modositva datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
		PRIMARY KEY  (id),
		KEY ingatlan_id (ingatlan_id),
		KEY kezdes (kezdes),
		KEY munkatars (munkatars)
		) {$wpdb->get_charset_collate()};"
	);
}

function eterna_viewing_statuses() {
	return array(
		'tervezett'  => 'Tervezett',
		'megtortent' => 'Megtörtént',
		'elmaradt'   => 'Elmaradt (nem jött el)',
		'lemondva'   => 'Lemondva',
	);
}

function eterna_viewing_get( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . eterna_viewings_table() . ' WHERE id = %d', $id ) ); // phpcs:ignore
}

/** Megtekintések egy időszakban (opcionálisan egy munkatárshoz vagy ingatlanhoz). */
function eterna_viewings_between( $from, $to, $agent = 0, $property = 0 ) {
	global $wpdb;
	$t   = eterna_viewings_table();
	$sql = $wpdb->prepare( "SELECT * FROM $t WHERE kezdes >= %s AND kezdes < %s", $from, $to ); // phpcs:ignore
	if ( $agent ) {
		$sql .= $wpdb->prepare( ' AND munkatars = %d', $agent );
	}
	if ( $property ) {
		$sql .= $wpdb->prepare( ' AND ingatlan_id = %d', $property );
	}
	return $wpdb->get_results( $sql . ' ORDER BY kezdes ASC' ); // phpcs:ignore
}

/** Statisztika egy ingatlanhoz (darab + következő időpont). */
function eterna_viewing_stats( $pid ) {
	global $wpdb;
	$t = eterna_viewings_table();
	return array(
		'n'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE ingatlan_id = %d AND allapot <> 'lemondva'", $pid ) ), // phpcs:ignore
		'next' => (string) $wpdb->get_var( $wpdb->prepare( "SELECT MIN(kezdes) FROM $t WHERE ingatlan_id = %d AND allapot = 'tervezett' AND kezdes >= %s", $pid, current_time( 'mysql' ) ) ), // phpcs:ignore
	);
}

/** Mai (még hátralévő vagy egész napos) megtekintések száma a bejelentkezett munkatársnak. */
function eterna_viewings_today_count( $agent = 0 ) {
	$day = current_time( 'Y-m-d' );
	$all = eterna_viewings_between( $day . ' 00:00:00', gmdate( 'Y-m-d', strtotime( $day . ' +1 day' ) ) . ' 00:00:00', $agent );
	return count(
		array_filter(
			$all,
			function ( $v ) {
				return 'tervezett' === $v->allapot;
			}
		)
	);
}

/** Ütköző megtekintések (ugyanaz az ingatlan vagy ugyanaz a munkatárs, egymásba érő idő). */
function eterna_viewing_conflicts( $v ) {
	global $wpdb;
	$t     = eterna_viewings_table();
	$start = strtotime( $v->kezdes );
	$end   = $start + 60 * max( 15, (int) $v->idotartam );
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM $t WHERE id <> %d AND allapot IN ('tervezett','megtortent') AND (ingatlan_id = %d OR munkatars = %d) AND kezdes >= %s AND kezdes < %s", // phpcs:ignore
			(int) $v->id,
			(int) $v->ingatlan_id,
			(int) $v->munkatars,
			gmdate( 'Y-m-d H:i:s', $start - 6 * HOUR_IN_SECONDS ),
			gmdate( 'Y-m-d H:i:s', $end )
		)
	);
	return array_values(
		array_filter(
			$rows,
			function ( $o ) use ( $start, $end ) {
				$os = strtotime( $o->kezdes );
				$oe = $os + 60 * max( 15, (int) $o->idotartam );
				return $os < $end && $oe > $start;
			}
		)
	);
}

/** Szerkesztheti-e a megtekintést? (bármelyik ingatlanos – közös naptár; törölni a rögzítő vagy az admin) */
function eterna_can_edit_viewing( $v = null ) {
	return current_user_can( 'eterna_naptar' );
}

/* ---------- Menü ---------- */
add_action( 'admin_menu', function () {
	$n     = current_user_can( 'eterna_naptar' ) ? eterna_viewings_today_count( current_user_can( 'edit_others_ingatlanok' ) ? 0 : get_current_user_id() ) : 0;
	$badge = $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '';
	add_menu_page( 'Megtekintések', 'Megtekintések' . $badge, 'eterna_naptar', 'eterna-naptar', 'eterna_viewings_page', 'dashicons-calendar-alt', 4 );
}, 9 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_eterna-naptar' === $hook ) {
		wp_enqueue_script( 'jquery' );
	}
} );

/* ---------- Mentés ---------- */
add_action( 'admin_post_eterna_viewing_save', function () {
	if ( ! current_user_can( 'eterna_naptar' ) ) {
		wp_die( 'Ehhez nincs jogosultságod.' );
	}
	check_admin_referer( 'eterna_viewing_save' );
	global $wpdb;
	$t    = eterna_viewings_table();
	$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$pid  = isset( $_POST['ingatlan'] ) ? absint( $_POST['ingatlan'] ) : 0;
	$date = isset( $_POST['datum'] ) ? sanitize_text_field( wp_unslash( $_POST['datum'] ) ) : '';
	$time = isset( $_POST['ido'] ) ? sanitize_text_field( wp_unslash( $_POST['ido'] ) ) : '';
	$back = admin_url( 'admin.php?page=eterna-naptar' );

	if ( ! $pid || ETERNA_PT !== get_post_type( $pid ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^\d{1,2}:\d{2}$/', $time ) ) {
		wp_safe_redirect( add_query_arg( array( 'action' => $id ? 'edit' : 'new', 'id' => $id ? $id : false, 'et_msg' => 'missing' ), $back ) );
		exit;
	}
	$st   = isset( $_POST['allapot'] ) ? sanitize_key( $_POST['allapot'] ) : 'tervezett';
	$data = array(
		'ingatlan_id'  => $pid,
		'kezdes'       => $date . ' ' . str_pad( $time, 5, '0', STR_PAD_LEFT ) . ':00',
		'idotartam'    => isset( $_POST['idotartam'] ) ? max( 15, min( 240, absint( $_POST['idotartam'] ) ) ) : 30,
		'munkatars'    => isset( $_POST['munkatars'] ) ? absint( $_POST['munkatars'] ) : get_current_user_id(),
		'ugyfel_nev'   => isset( $_POST['ugyfel_nev'] ) ? sanitize_text_field( wp_unslash( $_POST['ugyfel_nev'] ) ) : '',
		'ugyfel_tel'   => isset( $_POST['ugyfel_tel'] ) ? sanitize_text_field( wp_unslash( $_POST['ugyfel_tel'] ) ) : '',
		'ugyfel_email' => isset( $_POST['ugyfel_email'] ) ? sanitize_email( wp_unslash( $_POST['ugyfel_email'] ) ) : '',
		'allapot'      => array_key_exists( $st, eterna_viewing_statuses() ) ? $st : 'tervezett',
		'megjegyzes'   => isset( $_POST['megjegyzes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['megjegyzes'] ) ) : '',
		'modositva'    => current_time( 'mysql' ),
	);
	if ( $id ) {
		$wpdb->update( $t, $data, array( 'id' => $id ) );
	} else {
		$data['letrehozta'] = get_current_user_id();
		$data['letrehozva'] = current_time( 'mysql' );
		$wpdb->insert( $t, $data );
		$id = (int) $wpdb->insert_id;
	}

	// Aláírt nyilatkozat feltöltése (ha választottak fájlt).
	$doc_msg = '';
	if ( ! empty( $_FILES['nyilatkozat']['name'] ) && function_exists( 'eterna_doc_store' ) ) {
		if ( eterna_can_docs( $pid ) ) {
			$res     = eterna_doc_store( $_FILES['nyilatkozat'], $pid, 'megtekintesi', $id ); // phpcs:ignore
			$doc_msg = is_wp_error( $res ) ? $res->get_error_message() : 'ok';
		} else {
			$doc_msg = 'A nyilatkozatot csak az ingatlan feltöltője vagy az adminisztrátor töltheti fel.';
		}
	}

	// Ügyfél a hívólistába.
	if ( ! empty( $_POST['hivolista'] ) && $data['ugyfel_tel'] && function_exists( 'eterna_phone_normalize' ) ) {
		$norm = eterna_phone_normalize( $data['ugyfel_tel'] );
		if ( strlen( $norm ) >= 8 ) {
			$line = eterna_call_note_line( 'Megtekintés: ' . mysql2date( 'Y.m.d. H:i', $data['kezdes'] ) . ' – ' . get_the_title( $pid ) . ' (' . eterna_ref( $pid ) . ')' );
			$row  = eterna_call_by_phone( $norm );
			if ( $row ) {
				if ( false === strpos( (string) $row->megjegyzes, mysql2date( 'Y.m.d. H:i', $data['kezdes'] ) . ' – ' . get_the_title( $pid ) ) ) {
					$wpdb->update(
						eterna_calls_table(),
						array(
							'megjegyzes'  => $line . ( $row->megjegyzes ? "\n" . $row->megjegyzes : '' ),
							'allapot'     => in_array( $row->allapot, array( 'uj', 'nem_vette_fel', 'visszahivando', 'erdeklodik' ), true ) ? 'idopont' : $row->allapot,
							'modositotta' => get_current_user_id(),
							'modositva'   => current_time( 'mysql' ),
						),
						array( 'id' => $row->id )
					);
					if ( function_exists( 'eterna_call_log' ) ) {
						eterna_call_log( $row->id, 'megtekintes', 'idopont', $row->allapot );
					}
				}
			} else {
				$wpdb->insert(
					eterna_calls_table(),
					array(
						'nev'             => $data['ugyfel_nev'],
						'telefon'         => $norm,
						'telefon_eredeti' => $data['ugyfel_tel'],
						'allapot'         => 'idopont',
						'megjegyzes'      => $line,
						'felelos'         => $data['munkatars'],
						'letrehozta'      => get_current_user_id(),
						'letrehozva'      => current_time( 'mysql' ),
						'modositotta'     => get_current_user_id(),
						'modositva'       => current_time( 'mysql' ),
					)
				);
				if ( function_exists( 'eterna_call_log' ) ) {
					eterna_call_log( (int) $wpdb->insert_id, 'megtekintes', 'idopont', '' );
				}
			}
		}
	}

	$v        = eterna_viewing_get( $id );
	$conflict = $v && 'tervezett' === $v->allapot ? count( eterna_viewing_conflicts( $v ) ) : 0;
	wp_safe_redirect(
		add_query_arg(
			array(
				'action'   => 'edit',
				'id'       => $id,
				'et_msg'   => 'saved',
				'utkozes'  => $conflict ? $conflict : false,
				'doc'      => $doc_msg ? rawurlencode( $doc_msg ) : false,
			),
			$back
		)
	);
	exit;
} );

/* Törlés: a rögzítő vagy az admin. */
add_action( 'admin_post_eterna_viewing_delete', function () {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'eterna_viewing_delete_' . $id );
	$v = eterna_viewing_get( $id );
	if ( ! $v || ( (int) $v->letrehozta !== get_current_user_id() && ! current_user_can( 'edit_others_ingatlanok' ) ) ) {
		wp_die( 'A megtekintést csak a rögzítője vagy az adminisztrátor törölheti. Ha elmarad, állítsd „Lemondva” állapotra.' );
	}
	global $wpdb;
	$wpdb->delete( eterna_viewings_table(), array( 'id' => $id ) );
	wp_safe_redirect( add_query_arg( array( 'et_msg' => 'deleted', 'ho' => substr( $v->kezdes, 0, 7 ) ), admin_url( 'admin.php?page=eterna-naptar' ) ) );
	exit;
} );

/* ---------- Oldal ---------- */
function eterna_viewings_page() {
	$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : ''; // phpcs:ignore
	echo '<div class="wrap et-cal-wrap">';
	if ( 'new' === $action || 'edit' === $action ) {
		eterna_viewing_form( 'edit' === $action ? eterna_viewing_get( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ) : null ); // phpcs:ignore
	} else {
		eterna_viewing_calendar();
	}
	echo '</div>';
}

function eterna_viewing_label( $v ) {
	$t     = mysql2date( 'H:i', $v->kezdes );
	$title = get_the_title( $v->ingatlan_id );
	return $t . ' ' . ( $v->ugyfel_nev ? $v->ugyfel_nev . ' – ' : '' ) . $title;
}

function eterna_viewing_calendar() {
	$base  = admin_url( 'admin.php?page=eterna-naptar' );
	$ho    = isset( $_GET['ho'] ) && preg_match( '/^\d{4}-\d{2}$/', $_GET['ho'] ) ? sanitize_text_field( wp_unslash( $_GET['ho'] ) ) : current_time( 'Y-m' ); // phpcs:ignore
	$agent = isset( $_GET['munkatars'] ) ? absint( $_GET['munkatars'] ) : 0; // phpcs:ignore
	$first = strtotime( $ho . '-01' );
	$days  = (int) gmdate( 't', $first );
	$start = gmdate( 'Y-m-d', $first );
	$end   = gmdate( 'Y-m-d', strtotime( '+1 month', $first ) );
	$all   = eterna_viewings_between( $start . ' 00:00:00', $end . ' 00:00:00', $agent );
	$by    = array();
	foreach ( $all as $v ) {
		$by[ substr( $v->kezdes, 0, 10 ) ][] = $v;
	}
	$months = array( '', 'január', 'február', 'március', 'április', 'május', 'június', 'július', 'augusztus', 'szeptember', 'október', 'november', 'december' );
	$prev   = gmdate( 'Y-m', strtotime( '-1 month', $first ) );
	$next   = gmdate( 'Y-m', strtotime( '+1 month', $first ) );
	$keep   = $agent ? array( 'munkatars' => $agent ) : array();
	$today  = current_time( 'Y-m-d' );

	$msgs = array(
		'deleted' => array( 'success', 'A megtekintés törölve.' ),
	);
	$m = isset( $_GET['et_msg'] ) ? sanitize_key( $_GET['et_msg'] ) : ''; // phpcs:ignore
	echo '<h1 class="wp-heading-inline">Megtekintések</h1> <a class="page-title-action" href="' . esc_url( add_query_arg( 'action', 'new', $base ) ) . '">Új megtekintés</a><hr class="wp-header-end">';
	if ( isset( $msgs[ $m ] ) ) {
		echo '<div class="notice notice-' . esc_attr( $msgs[ $m ][0] ) . ' is-dismissible"><p>' . esc_html( $msgs[ $m ][1] ) . '</p></div>';
	}

	echo '<div class="et-cal-bar">';
	echo '<a class="button" href="' . esc_url( add_query_arg( array_merge( $keep, array( 'ho' => $prev ) ), $base ) ) . '">‹ Előző hónap</a>';
	echo '<strong class="et-cal-title">' . esc_html( gmdate( 'Y', $first ) . '. ' . $months[ (int) gmdate( 'n', $first ) ] ) . '</strong>';
	echo '<a class="button" href="' . esc_url( add_query_arg( array_merge( $keep, array( 'ho' => $next ) ), $base ) ) . '">Következő hónap ›</a>';
	echo '<a class="button" href="' . esc_url( add_query_arg( $keep, $base ) ) . '">Ma</a>';
	echo '<form method="get" class="et-cal-filter"><input type="hidden" name="page" value="eterna-naptar"><input type="hidden" name="ho" value="' . esc_attr( $ho ) . '">';
	wp_dropdown_users(
		array(
			'name'             => 'munkatars',
			'selected'         => $agent,
			'show_option_all'  => 'Mindenki',
			'role__in'         => array( 'administrator', 'editor', 'ingatlanos' ),
		)
	);
	echo ' <button class="button">Szűrés</button></form>';
	echo '</div>';

	echo '<div class="et-cal-legend">';
	foreach ( eterna_viewing_statuses() as $k => $l ) {
		echo '<span class="et-ev et-ev-' . esc_attr( $k ) . '">' . esc_html( $l ) . '</span>';
	}
	echo '<span class="et-help">📄 = van feltöltött nyilatkozat</span></div>';

	echo '<div class="et-cal"><div class="et-cal-head">';
	foreach ( array( 'Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek', 'Szombat', 'Vasárnap' ) as $d ) {
		echo '<div>' . esc_html( $d ) . '</div>';
	}
	echo '</div><div class="et-cal-grid">';
	$lead = (int) gmdate( 'N', $first ) - 1;
	for ( $i = 0; $i < $lead; $i++ ) {
		echo '<div class="et-cal-day et-cal-empty"></div>';
	}
	global $wpdb;
	$doc_ids = array();
	if ( $all && function_exists( 'eterna_docs_table' ) ) {
		$doc_ids = array_map( 'intval', $wpdb->get_col( 'SELECT DISTINCT megtekintes_id FROM ' . eterna_docs_table() . ' WHERE megtekintes_id IN (' . implode( ',', array_map( 'intval', wp_list_pluck( $all, 'id' ) ) ) . ')' ) ); // phpcs:ignore
	}
	for ( $d = 1; $d <= $days; $d++ ) {
		$date = gmdate( 'Y-m-d', strtotime( $ho . '-' . str_pad( $d, 2, '0', STR_PAD_LEFT ) ) );
		$cls  = 'et-cal-day' . ( $date === $today ? ' et-today' : '' ) . ( $date < $today ? ' et-past' : '' );
		echo '<div class="' . esc_attr( $cls ) . '"><div class="et-cal-num"><span>' . esc_html( $d ) . '</span><span class="et-cal-wd">' . esc_html( array( '', 'H', 'K', 'Sze', 'Cs', 'P', 'Szo', 'V' )[ (int) gmdate( 'N', strtotime( $date ) ) ] ) . '</span>';
		echo '<a class="et-cal-add" href="' . esc_url( add_query_arg( array( 'action' => 'new', 'datum' => $date ), $base ) ) . '" title="Új megtekintés erre a napra" aria-label="Új megtekintés: ' . esc_attr( $date ) . '">+</a></div>';
		if ( isset( $by[ $date ] ) ) {
			foreach ( $by[ $date ] as $v ) {
				$doc = in_array( (int) $v->id, $doc_ids, true ) ? '📄 ' : '';
				echo '<a class="et-ev et-ev-' . esc_attr( $v->allapot ) . '" href="' . esc_url( add_query_arg( array( 'action' => 'edit', 'id' => $v->id ), $base ) ) . '" title="' . esc_attr( eterna_viewing_label( $v ) . ' – ' . eterna_user_name( $v->munkatars ) ) . '">' . $doc . esc_html( eterna_viewing_label( $v ) ) . '</a>';
			}
		}
		echo '</div>';
	}
	echo '</div></div>';

	// Közelgő 14 nap.
	$up = eterna_viewings_between( current_time( 'Y-m-d' ) . ' 00:00:00', gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' +15 days' ) ) . ' 00:00:00', $agent );
	$up = array_filter(
		$up,
		function ( $v ) {
			return 'tervezett' === $v->allapot;
		}
	);
	echo '<div class="et-calls-box"><h2>Közelgő megtekintések (14 nap)</h2>';
	if ( ! $up ) {
		echo '<p class="et-help">Nincs tervezett megtekintés a következő két hétben.</p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>Időpont</th><th>Ingatlan</th><th>Ügyfél</th><th>Munkatárs</th><th></th></tr></thead><tbody>';
		foreach ( $up as $v ) {
			echo '<tr><td><strong>' . esc_html( mysql2date( 'Y.m.d. (D) H:i', $v->kezdes ) ) . '</strong></td>';
			echo '<td>' . esc_html( get_the_title( $v->ingatlan_id ) ) . '<br><small>' . esc_html( eterna_location( $v->ingatlan_id, true ) ) . '</small></td>';
			echo '<td>' . esc_html( $v->ugyfel_nev ) . ( $v->ugyfel_tel ? '<br><a href="' . esc_attr( 'tel:' . preg_replace( '/[^0-9+]/', '', $v->ugyfel_tel ) ) . '">' . esc_html( $v->ugyfel_tel ) . '</a>' : '' ) . '</td>';
			echo '<td>' . esc_html( eterna_user_name( $v->munkatars ) ) . '</td>';
			echo '<td><a class="button" href="' . esc_url( add_query_arg( array( 'action' => 'edit', 'id' => $v->id ), $base ) ) . '">Megnyitás</a></td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';

	eterna_ical_box();
}

function eterna_viewing_form( $v ) {
	$base   = admin_url( 'admin.php?page=eterna-naptar' );
	$is     = (bool) $v;
	$pre_p  = isset( $_GET['ingatlan'] ) ? absint( $_GET['ingatlan'] ) : 0; // phpcs:ignore
	$pre_d  = isset( $_GET['datum'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_GET['datum'] ) ? sanitize_text_field( wp_unslash( $_GET['datum'] ) ) : current_time( 'Y-m-d' ); // phpcs:ignore
	$m      = isset( $_GET['et_msg'] ) ? sanitize_key( $_GET['et_msg'] ) : ''; // phpcs:ignore
	$props  = get_posts( array( 'post_type' => ETERNA_PT, 'post_status' => array( 'publish', 'draft', 'pending' ), 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) );

	echo '<h1>' . ( $is ? 'Megtekintés' : 'Új megtekintés' ) . '</h1>';
	if ( 'saved' === $m ) {
		echo '<div class="notice notice-success is-dismissible"><p><strong>Elmentve.</strong> <a href="' . esc_url( add_query_arg( 'ho', substr( $v->kezdes, 0, 7 ), $base ) ) . '">Vissza a naptárhoz →</a></p></div>';
	}
	if ( 'missing' === $m ) {
		echo '<div class="notice notice-error"><p>Válaszd ki az ingatlant, és add meg a dátumot és az időpontot.</p></div>';
	}
	if ( ! empty( $_GET['utkozes'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-warning"><p><strong>Figyelem, ütközés!</strong> Ugyanerre az időre már van megtekintés ugyanennél az ingatlannál vagy ugyanennél a munkatársnál. Lásd lent.</p></div>';
	}
	if ( ! empty( $_GET['doc'] ) ) { // phpcs:ignore
		$doc = sanitize_text_field( rawurldecode( wp_unslash( $_GET['doc'] ) ) ); // phpcs:ignore
		echo 'ok' === $doc ? '<div class="notice notice-success"><p>A nyilatkozat feltöltve.</p></div>' : '<div class="notice notice-error"><p>' . esc_html( $doc ) . '</p></div>';
	}

	$val = function ( $k, $default = '' ) use ( $v ) {
		return $v && isset( $v->$k ) ? $v->$k : $default;
	};
	$cur_p = $is ? (int) $v->ingatlan_id : $pre_p;
	echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="et-calls-box">';
	wp_nonce_field( 'eterna_viewing_save' );
	echo '<input type="hidden" name="action" value="eterna_viewing_save"><input type="hidden" name="id" value="' . esc_attr( $is ? $v->id : 0 ) . '">';
	echo '<div class="et-calls-form">';
	echo '<div class="et-wide"><label for="et-v-ing">Ingatlan *</label><select id="et-v-ing" name="ingatlan" required><option value="">– válaszd ki –</option>';
	foreach ( $props as $p ) {
		echo '<option value="' . esc_attr( $p->ID ) . '"' . selected( $cur_p, $p->ID, false ) . '>' . esc_html( eterna_ref( $p->ID ) . ' – ' . get_the_title( $p ) . ' (' . eterna_location( $p->ID ) . ')' ) . '</option>';
	}
	echo '</select></div>';
	echo '<div><label for="et-v-d">Dátum *</label><input id="et-v-d" type="date" name="datum" required value="' . esc_attr( $is ? substr( $v->kezdes, 0, 10 ) : $pre_d ) . '"></div>';
	echo '<div><label for="et-v-t">Időpont *</label><input id="et-v-t" type="time" name="ido" required step="300" value="' . esc_attr( $is ? substr( $v->kezdes, 11, 5 ) : '10:00' ) . '"></div>';
	echo '<div><label for="et-v-len">Időtartam</label><select id="et-v-len" name="idotartam">';
	foreach ( array( 15, 30, 45, 60, 90, 120 ) as $min ) {
		echo '<option value="' . esc_attr( $min ) . '"' . selected( (int) $val( 'idotartam', 30 ), $min, false ) . '>' . esc_html( $min ) . ' perc</option>';
	}
	echo '</select></div>';
	echo '<div><label for="et-v-ag">Munkatárs</label>';
	wp_dropdown_users(
		array(
			'name'     => 'munkatars',
			'id'       => 'et-v-ag',
			'selected' => $is ? $v->munkatars : get_current_user_id(),
			'role__in' => array( 'administrator', 'editor', 'ingatlanos' ),
		)
	);
	echo '</div>';
	echo '<div><label for="et-v-n">Ügyfél neve</label><input id="et-v-n" type="text" name="ugyfel_nev" value="' . esc_attr( $val( 'ugyfel_nev' ) ) . '"></div>';
	echo '<div><label for="et-v-tel">Ügyfél telefonszáma</label><input id="et-v-tel" type="tel" name="ugyfel_tel" value="' . esc_attr( $val( 'ugyfel_tel' ) ) . '" placeholder="06 30 123 4567"></div>';
	echo '<div><label for="et-v-em">Ügyfél e-mail címe</label><input id="et-v-em" type="email" name="ugyfel_email" value="' . esc_attr( $val( 'ugyfel_email' ) ) . '"></div>';
	echo '<div><label for="et-v-st">Állapot</label><select id="et-v-st" name="allapot">';
	foreach ( eterna_viewing_statuses() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $val( 'allapot', 'tervezett' ), $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></div>';
	echo '<div class="et-wide"><label for="et-v-note">Megjegyzés</label><textarea id="et-v-note" name="megjegyzes" rows="3" placeholder="Pl. kulcs a szomszédnál, a tulajdonos is ott lesz.">' . esc_textarea( $val( 'megjegyzes' ) ) . '</textarea></div>';
	echo '<div class="et-wide"><label class="et-check" style="display:inline-flex"><input type="checkbox" name="hivolista" value="1" checked> Az ügyfél telefonszáma kerüljön be a hívólistába („Időpont egyeztetve”)</label></div>';
	echo '<div class="et-wide et-nyil"><label for="et-v-doc">Aláírt megtekintési nyilatkozat feltöltése</label><input id="et-v-doc" type="file" name="nyilatkozat" accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.heif,image/*,application/pdf"><p class="et-help">Telefonon a gombra koppintva le is fényképezheted a kitöltött papírt. PDF, fotó vagy Word-fájl lehet.</p>';
	if ( $is && function_exists( 'eterna_docs_for' ) ) {
		$docs = eterna_docs_for( $v->ingatlan_id, 'megtekintesi', $v->id );
		if ( $docs && eterna_can_docs( $v->ingatlan_id ) ) {
			echo '<ul class="et-docs">';
			foreach ( $docs as $d ) {
				echo '<li class="et-doc"><span class="dashicons dashicons-media-document"></span><a href="' . esc_url( eterna_doc_url( $d->id ) ) . '" target="_blank" rel="noopener">' . esc_html( $d->eredeti_nev ) . '</a><span class="et-doc-meta">' . esc_html( mysql2date( 'Y.m.d.', $d->feltoltve ) . ' · ' . eterna_user_name( $d->feltoltotte ) ) . '</span></li>';
			}
			echo '</ul>';
		} elseif ( $docs ) {
			echo '<p class="et-help">' . count( $docs ) . ' nyilatkozat van feltöltve (csak az ingatlan feltöltője és az adminisztrátor nyithatja meg).</p>';
		} elseif ( 'megtortent' === $v->allapot ) {
			echo '<p class="et-badge et-badge-miss" style="display:inline-block">A megtekintés megtörtént, de még nincs feltöltve nyilatkozat.</p>';
		}
	}
	echo '</div></div>';
	echo '<p><button class="button button-primary button-large">Mentés</button> <a class="button button-large" href="' . esc_url( add_query_arg( 'ho', $is ? substr( $v->kezdes, 0, 7 ) : substr( $pre_d, 0, 7 ), $base ) ) . '">Vissza a naptárhoz</a></p>';
	echo '</form>';

	if ( $is ) {
		$conf = eterna_viewing_conflicts( $v );
		if ( $conf && 'tervezett' === $v->allapot ) {
			echo '<div class="et-calls-box"><h2>Ütköző időpontok</h2><ul>';
			foreach ( $conf as $c ) {
				echo '<li><a href="' . esc_url( add_query_arg( array( 'action' => 'edit', 'id' => $c->id ), $base ) ) . '">' . esc_html( mysql2date( 'Y.m.d. H:i', $c->kezdes ) . ' – ' . get_the_title( $c->ingatlan_id ) . ' – ' . eterna_user_name( $c->munkatars ) ) . '</a></li>';
			}
			echo '</ul></div>';
		}
		echo '<p class="et-help">Rögzítette: ' . esc_html( eterna_user_name( $v->letrehozta ) . ', ' . mysql2date( 'Y.m.d. H:i', $v->letrehozva ) ) . '</p>';
		if ( (int) $v->letrehozta === get_current_user_id() || current_user_can( 'edit_others_ingatlanok' ) ) {
			echo '<p><a style="color:#b32d2e" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=eterna_viewing_delete&id=' . $v->id ), 'eterna_viewing_delete_' . $v->id ) ) . '" onclick="return confirm(\'Biztosan törlöd ezt a megtekintést?\')">Megtekintés törlése</a> <span class="et-help">(ha csak elmarad, inkább állítsd „Lemondva” állapotra)</span></p>';
		}
	}
}

/** Megtekintések listája az ingatlan szerkesztőjében. */
function eterna_viewings_for_property_html( $pid ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . eterna_viewings_table() . ' WHERE ingatlan_id = %d ORDER BY kezdes DESC LIMIT 30', $pid ) ); // phpcs:ignore
	$st   = eterna_viewing_statuses();
	$h    = '<div class="et-doc-type"><div class="et-doc-head"><strong>Megtekintések</strong> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=eterna-naptar&action=new&ingatlan=' . $pid ) ) . '">Új megtekintés</a></div>';
	if ( ! $rows ) {
		return $h . '<p class="et-help">Még nincs megtekintés rögzítve ehhez az ingatlanhoz.</p></div>';
	}
	$h .= '<ul class="et-docs">';
	foreach ( $rows as $v ) {
		$h .= '<li class="et-doc"><span class="et-ev et-ev-' . esc_attr( $v->allapot ) . '">' . esc_html( $st[ $v->allapot ] ) . '</span><a href="' . esc_url( admin_url( 'admin.php?page=eterna-naptar&action=edit&id=' . $v->id ) ) . '">' . esc_html( mysql2date( 'Y.m.d. H:i', $v->kezdes ) . ( $v->ugyfel_nev ? ' – ' . $v->ugyfel_nev : '' ) ) . '</a><span class="et-doc-meta">' . esc_html( eterna_user_name( $v->munkatars ) ) . '</span></li>';
	}
	return $h . '</ul></div>';
}

/* ---------- Feliratkozható naptár (iCal) ---------- */

function eterna_ical_token( $user_id, $renew = false ) {
	$tok = get_user_meta( $user_id, 'et_ical_token', true );
	if ( ! $tok || $renew ) {
		$tok = wp_generate_password( 32, false, false );
		update_user_meta( $user_id, 'et_ical_token', $tok );
	}
	return $tok;
}

add_action( 'admin_post_eterna_ical_renew', function () {
	check_admin_referer( 'eterna_ical_renew' );
	if ( current_user_can( 'eterna_naptar' ) ) {
		eterna_ical_token( get_current_user_id(), true );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=eterna-naptar#et-ical' ) );
	exit;
} );

function eterna_ical_box() {
	$url = add_query_arg( 'eterna_naptar', eterna_ical_token( get_current_user_id() ), home_url( '/' ) );
	echo '<div class="et-calls-box" id="et-ical"><h2>A megtekintéseid a telefonod naptárában</h2>';
	echo '<p>Ezzel a linkkel a <strong>neked kiosztott</strong> megtekintések automatikusan megjelennek a telefonod vagy a Google Naptárad mellett (pár óránként frissül).</p>';
	echo '<p><input type="text" readonly value="' . esc_attr( $url ) . '" class="large-text" onclick="this.select()"> <button type="button" class="button" onclick="navigator.clipboard&&navigator.clipboard.writeText(this.previousElementSibling.value);this.textContent=\'Kimásolva!\'">Link másolása</button></p>';
	echo '<ul class="et-help" style="list-style:disc;margin-left:20px"><li><strong>Google Naptár (számítógépen):</strong> Egyéb naptárak + → URL alapján → illeszd be a linket → Naptár hozzáadása.</li>';
	echo '<li><strong>iPhone:</strong> Beállítások → Naptár → Fiókok → Fiók hozzáadása → Egyéb → Naptár-előfizetés hozzáadása → illeszd be a linket.</li>';
	echo '<li><strong>Android:</strong> add hozzá a Google Naptárhoz számítógépen (fent), és a telefonon is megjelenik.</li></ul>';
	echo '<p class="et-help">A link titkos, ne oszd meg mással. Ha mégis kikerült: <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=eterna_ical_renew' ), 'eterna_ical_renew' ) ) . '">új link kérése</a> (a régi ekkor nem működik tovább).</p></div>';
}

/* A naptár-feed kiszolgálása. */
add_action( 'init', function () {
	if ( empty( $_GET['eterna_naptar'] ) ) { // phpcs:ignore
		return;
	}
	$tok   = sanitize_text_field( wp_unslash( $_GET['eterna_naptar'] ) ); // phpcs:ignore
	$users = get_users( array( 'meta_key' => 'et_ical_token', 'meta_value' => $tok, 'number' => 1 ) ); // phpcs:ignore
	if ( strlen( $tok ) < 20 || ! $users || ! user_can( $users[0], 'eterna_naptar' ) ) {
		status_header( 404 );
		exit;
	}
	$u    = $users[0];
	$from = gmdate( 'Y-m-d', strtotime( '-60 days' ) ) . ' 00:00:00';
	$to   = gmdate( 'Y-m-d', strtotime( '+365 days' ) ) . ' 00:00:00';
	$rows = eterna_viewings_between( $from, $to, $u->ID );
	$tz   = wp_timezone();
	$esc  = function ( $s ) {
		return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), (string) $s );
	};
	$fold = function ( $line ) {
		$out = '';
		while ( strlen( $line ) > 74 ) {
			$cut  = 74;
			while ( $cut > 0 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
				--$cut; // UTF-8 karaktert nem vágunk ketté.
			}
			$out .= substr( $line, 0, $cut ) . "\r\n ";
			$line = substr( $line, $cut );
		}
		return $out . $line . "\r\n";
	};
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$ics  = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Eterna Ingatlan//Megtekintesek//HU\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n";
	$ics .= $fold( 'X-WR-CALNAME:' . $esc( get_bloginfo( 'name' ) . ' – megtekintések' ) );
	$ics .= "X-PUBLISHED-TTL:PT2H\r\nREFRESH-INTERVAL;VALUE=DURATION:PT2H\r\n";
	foreach ( $rows as $v ) {
		$start = new DateTime( $v->kezdes, $tz );
		$end   = clone $start;
		$end->modify( '+' . (int) $v->idotartam . ' minutes' );
		$start->setTimezone( new DateTimeZone( 'UTC' ) );
		$end->setTimezone( new DateTimeZone( 'UTC' ) );
		$desc = array( 'Ügyfél: ' . $v->ugyfel_nev );
		if ( $v->ugyfel_tel ) {
			$desc[] = 'Telefon: ' . $v->ugyfel_tel;
		}
		if ( $v->megjegyzes ) {
			$desc[] = $v->megjegyzes;
		}
		$desc[] = admin_url( 'admin.php?page=eterna-naptar&action=edit&id=' . $v->id );
		$ics   .= "BEGIN:VEVENT\r\n";
		$ics   .= 'UID:megtekintes-' . (int) $v->id . '@' . $host . "\r\n";
		$ics   .= 'DTSTAMP:' . gmdate( 'Ymd\THis\Z', strtotime( $v->modositva ) ) . "\r\n";
		$ics   .= 'DTSTART:' . $start->format( 'Ymd\THis\Z' ) . "\r\n";
		$ics   .= 'DTEND:' . $end->format( 'Ymd\THis\Z' ) . "\r\n";
		$ics   .= $fold( 'SUMMARY:' . $esc( ( 'lemondva' === $v->allapot ? '[LEMONDVA] ' : '' ) . 'Megtekintés: ' . get_the_title( $v->ingatlan_id ) ) );
		$ics   .= $fold( 'LOCATION:' . $esc( trim( eterna_get( $v->ingatlan_id, 'cim' ) . ', ' . eterna_get( $v->ingatlan_id, 'telepules' ), ', ' ) ) );
		$ics   .= $fold( 'DESCRIPTION:' . $esc( implode( "\n", $desc ) ) );
		$ics   .= 'STATUS:' . ( 'lemondva' === $v->allapot ? 'CANCELLED' : 'CONFIRMED' ) . "\r\n";
		$ics   .= "END:VEVENT\r\n";
	}
	$ics .= "END:VCALENDAR\r\n";
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: inline; filename="megtekintesek.ics"' );
	header( 'X-Robots-Tag: noindex' );
	echo $ics; // phpcs:ignore
	exit;
}, 1 );
