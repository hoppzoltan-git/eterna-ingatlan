<?php
/**
 * Statisztika (csak adminisztrátornak): ki, mikor, hány hívást rögzített, milyen eredménnyel,
 * és hány megtekintést tartott. Szűrhető munkatársra és időszakra, letölthető Excelbe.
 *
 * Minden mentés a hívólistában egy „hívásnak” számít: új szám rögzítése vagy egy meglévő
 * szám módosítása (állapot, megjegyzés, visszahívás).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eterna_log_table() {
	global $wpdb;
	return $wpdb->prefix . 'et_hivas_naplo';
}

function eterna_stats_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = eterna_log_table();
	dbDelta(
		"CREATE TABLE $t (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		hivas_id bigint(20) unsigned NOT NULL DEFAULT 0,
		munkatars bigint(20) unsigned NOT NULL DEFAULT 0,
		ido datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
		tipus varchar(20) NOT NULL DEFAULT 'hivas',
		allapot varchar(32) NOT NULL DEFAULT '',
		elozo_allapot varchar(32) NOT NULL DEFAULT '',
		megjegyzes tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY munkatars (munkatars),
		KEY ido (ido),
		KEY hivas_id (hivas_id)
		) {$wpdb->get_charset_collate()};"
	);
	// Első alkalommal a már rögzített számokat is beírjuk a naplóba (a rögzítés idejével).
	if ( ! get_option( 'eterna_log_backfilled' ) ) {
		$calls = $wpdb->get_results( 'SELECT id, letrehozta, letrehozva, allapot FROM ' . eterna_calls_table() ); // phpcs:ignore
		foreach ( $calls as $c ) {
			$wpdb->insert( $t, array( 'hivas_id' => $c->id, 'munkatars' => $c->letrehozta, 'ido' => $c->letrehozva, 'tipus' => 'rogzites', 'allapot' => $c->allapot ) );
		}
		update_option( 'eterna_log_backfilled', 1 );
	}
}

/** Egy hívás naplózása. */
function eterna_call_log( $call_id, $type, $status, $prev = '', $has_note = false ) {
	global $wpdb;
	$wpdb->insert(
		eterna_log_table(),
		array(
			'hivas_id'      => (int) $call_id,
			'munkatars'     => get_current_user_id(),
			'ido'           => current_time( 'mysql' ),
			'tipus'         => $type,
			'allapot'       => $status,
			'elozo_allapot' => $prev,
			'megjegyzes'    => $has_note ? 1 : 0,
		)
	);
}

add_action( 'admin_menu', function () {
	add_menu_page( 'Statisztika', 'Statisztika', 'eterna_statisztika', 'eterna-statisztika', 'eterna_stats_page', 'dashicons-chart-bar', 4 );
}, 20 );

/** Időszak a szűrőből: [kezdet, vég (kizárólagos), címke]. */
function eterna_stats_range() {
	$now = current_time( 'timestamp' );
	$p   = isset( $_GET['idoszak'] ) ? sanitize_key( $_GET['idoszak'] ) : 'het'; // phpcs:ignore
	$day = gmdate( 'Y-m-d', $now );
	switch ( $p ) {
		case 'ma':
			return array( $day, gmdate( 'Y-m-d', strtotime( $day . ' +1 day' ) ), 'Ma', $p );
		case 'tegnap':
			return array( gmdate( 'Y-m-d', strtotime( $day . ' -1 day' ) ), $day, 'Tegnap', $p );
		case 'honap':
			return array( gmdate( 'Y-m-01', $now ), gmdate( 'Y-m-d', strtotime( gmdate( 'Y-m-01', $now ) . ' +1 month' ) ), 'Ebben a hónapban', $p );
		case 'mult_honap':
			$f = gmdate( 'Y-m-01', strtotime( gmdate( 'Y-m-01', $now ) . ' -1 month' ) );
			return array( $f, gmdate( 'Y-m-01', $now ), 'Múlt hónapban', $p );
		case 'egyedi':
			$from = isset( $_GET['tol'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_GET['tol'] ) ? sanitize_text_field( wp_unslash( $_GET['tol'] ) ) : $day; // phpcs:ignore
			$to   = isset( $_GET['ig'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $_GET['ig'] ) ? sanitize_text_field( wp_unslash( $_GET['ig'] ) ) : $day; // phpcs:ignore
			if ( $to < $from ) {
				list( $from, $to ) = array( $to, $from );
			}
			return array( $from, gmdate( 'Y-m-d', strtotime( $to . ' +1 day' ) ), $from . ' – ' . $to, $p );
		default: // A hét hétfőtől.
			$mon = gmdate( 'Y-m-d', strtotime( $day . ' -' . ( (int) gmdate( 'N', $now ) - 1 ) . ' days' ) );
			return array( $mon, gmdate( 'Y-m-d', strtotime( $mon . ' +7 days' ) ), 'Ezen a héten', 'het' );
	}
}

function eterna_stats_query( $from, $to, $agent ) {
	global $wpdb;
	$l   = eterna_log_table();
	$c   = eterna_calls_table();
	$sql = $wpdb->prepare( "SELECT n.*, c.nev, c.telefon FROM $l n LEFT JOIN $c c ON c.id = n.hivas_id WHERE n.ido >= %s AND n.ido < %s", $from . ' 00:00:00', $to . ' 00:00:00' ); // phpcs:ignore
	if ( $agent ) {
		$sql .= $wpdb->prepare( ' AND n.munkatars = %d', $agent );
	}
	return $wpdb->get_results( $sql . ' ORDER BY n.ido DESC' ); // phpcs:ignore
}

/* Excel/CSV letöltés. */
add_action( 'admin_post_eterna_stats_export', function () {
	if ( ! current_user_can( 'eterna_statisztika' ) ) {
		wp_die( 'Ehhez nincs jogosultságod.' );
	}
	check_admin_referer( 'eterna_stats_export' );
	list( $from, $to ) = eterna_stats_range();
	$agent = isset( $_GET['munkatars'] ) ? absint( $_GET['munkatars'] ) : 0;
	$rows  = eterna_stats_query( $from, $to, $agent );
	$s     = eterna_call_statuses();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=hivas-statisztika-' . $from . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array( 'Időpont', 'Munkatárs', 'Típus', 'Név', 'Telefonszám', 'Állapot utána', 'Állapot előtte', 'Írt megjegyzést' ), ';' );
	foreach ( $rows as $r ) {
		fputcsv( $out, array( $r->ido, eterna_user_name( $r->munkatars ), 'rogzites' === $r->tipus ? 'Új szám' : ( 'megtekintes' === $r->tipus ? 'Megtekintés (naptár)' : 'Hívás / módosítás' ), $r->nev, $r->telefon ? eterna_phone_format( $r->telefon ) : '', isset( $s[ $r->allapot ] ) ? $s[ $r->allapot ] : $r->allapot, isset( $s[ $r->elozo_allapot ] ) ? $s[ $r->elozo_allapot ] : '', $r->megjegyzes ? 'igen' : '' ), ';' );
	}
	fclose( $out ); // phpcs:ignore
	exit;
} );

function eterna_stats_page() {
	global $wpdb;
	list( $from, $to, $label, $period ) = eterna_stats_range();
	$agent  = isset( $_GET['munkatars'] ) ? absint( $_GET['munkatars'] ) : 0; // phpcs:ignore
	$rows   = eterna_stats_query( $from, $to, $agent );
	$s      = eterna_call_statuses();
	$base   = admin_url( 'admin.php?page=eterna-statisztika' );

	// Összesítés munkatársanként.
	$per = array();
	foreach ( $rows as $r ) {
		$u = (int) $r->munkatars;
		if ( ! isset( $per[ $u ] ) ) {
			$per[ $u ] = array( 'ossz' => 0, 'uj' => 0, 'idopont' => 0, 'ugyfel' => 0, 'nem' => 0, 'szamok' => array(), 'utolso' => '' );
		}
		if ( 'megtekintes' !== $r->tipus ) {
			$per[ $u ]['ossz']++;
		}
		if ( 'rogzites' === $r->tipus ) {
			$per[ $u ]['uj']++;
		}
		if ( 'idopont' === $r->allapot && 'idopont' !== $r->elozo_allapot ) {
			$per[ $u ]['idopont']++;
		}
		if ( 'ugyfel' === $r->allapot && 'ugyfel' !== $r->elozo_allapot ) {
			$per[ $u ]['ugyfel']++;
		}
		if ( in_array( $r->allapot, array( 'nem_erdekli', 'ne_hivd' ), true ) ) {
			$per[ $u ]['nem']++;
		}
		$per[ $u ]['szamok'][ $r->hivas_id ] = 1;
		if ( $r->ido > $per[ $u ]['utolso'] ) {
			$per[ $u ]['utolso'] = $r->ido;
		}
	}
	// Megtekintések ugyanebben az időszakban.
	$vt    = function_exists( 'eterna_viewings_table' ) ? eterna_viewings_table() : '';
	$views = array();
	if ( $vt ) {
		$vsql = $wpdb->prepare( "SELECT munkatars, COUNT(*) n, SUM(allapot='megtortent') kesz FROM $vt WHERE kezdes >= %s AND kezdes < %s AND allapot <> 'lemondva'", $from . ' 00:00:00', $to . ' 00:00:00' ); // phpcs:ignore
		if ( $agent ) {
			$vsql .= $wpdb->prepare( ' AND munkatars = %d', $agent );
		}
		foreach ( $wpdb->get_results( $vsql . ' GROUP BY munkatars' ) as $v ) { // phpcs:ignore
			$views[ (int) $v->munkatars ] = $v;
		}
	}

	echo '<div class="wrap et-stats"><h1>Statisztika</h1>';
	echo '<p class="et-help">Hívásnak számít minden mentés a Hívólistában: új szám rögzítése, illetve egy szám állapotának, megjegyzésének vagy visszahívási időpontjának módosítása. Az „Időpont egyeztetve” oszlopba a naptárban rögzített megtekintések is beszámítanak.</p>';

	// Szűrő.
	echo '<form method="get" class="et-calls-search"><input type="hidden" name="page" value="eterna-statisztika">';
	echo '<select name="idoszak" id="et-st-p">';
	foreach ( array( 'ma' => 'Ma', 'tegnap' => 'Tegnap', 'het' => 'Ezen a héten', 'honap' => 'Ebben a hónapban', 'mult_honap' => 'Múlt hónapban', 'egyedi' => 'Egyedi időszak…' ) as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $period, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select>';
	echo '<span class="et-st-custom"' . ( 'egyedi' === $period ? '' : ' style="display:none"' ) . '><input type="date" name="tol" value="' . esc_attr( $from ) . '"> – <input type="date" name="ig" value="' . esc_attr( gmdate( 'Y-m-d', strtotime( $to . ' -1 day' ) ) ) . '"></span>';
	wp_dropdown_users( array( 'name' => 'munkatars', 'selected' => $agent, 'show_option_all' => 'Mindenki', 'role__in' => array( 'administrator', 'editor', 'ingatlanos' ) ) );
	echo '<button class="button button-primary">Szűrés</button>';
	$exp = wp_nonce_url( add_query_arg( array( 'action' => 'eterna_stats_export', 'idoszak' => $period, 'tol' => $from, 'ig' => gmdate( 'Y-m-d', strtotime( $to . ' -1 day' ) ), 'munkatars' => $agent ), admin_url( 'admin-post.php' ) ), 'eterna_stats_export' );
	echo ' <a class="button" href="' . esc_url( $exp ) . '">Letöltés Excelbe (CSV)</a>';
	echo '</form><script>document.getElementById("et-st-p").addEventListener("change",function(){document.querySelector(".et-st-custom").style.display=this.value==="egyedi"?"":"none";});</script>';

	echo '<h2>' . esc_html( $label ) . ( $agent ? ' – ' . eterna_user_name( $agent ) : '' ) . '</h2>';

	// Összesítő kártyák.
	$tot = array( 'ossz' => 0, 'uj' => 0, 'idopont' => 0, 'ugyfel' => 0 );
	foreach ( $per as $p ) {
		foreach ( $tot as $k => $v ) {
			$tot[ $k ] += $p[ $k ];
		}
	}
	$vtot = array_sum( wp_list_pluck( $views, 'n' ) );
	echo '<div class="et-kpis">';
	foreach ( array( array( 'Hívás', $tot['ossz'] ), array( 'Új szám', $tot['uj'] ), array( 'Időpont egyeztetve', $tot['idopont'] ), array( 'Ügyfél lett', $tot['ugyfel'] ), array( 'Megtekintés', $vtot ) ) as $k ) {
		echo '<div class="et-kpi"><strong>' . esc_html( $k[1] ) . '</strong><span>' . esc_html( $k[0] ) . '</span></div>';
	}
	echo '</div>';

	// Munkatársanként.
	$agents = get_users( array( 'role__in' => array( 'administrator', 'editor', 'ingatlanos' ) ) );
	$max    = max( 1, max( array_merge( array( 0 ), wp_list_pluck( $per, 'ossz' ) ) ) );
	echo '<div class="et-calls-box"><h2>Munkatársanként</h2><table class="widefat striped et-stats-table"><thead><tr><th>Munkatárs</th><th>Hívások</th><th class="num">Hívás</th><th class="num">Különböző szám</th><th class="num">Új szám</th><th class="num">Időpont egyeztetve</th><th class="num">Ügyfél lett</th><th class="num">Nem érdekli</th><th class="num">Megtekintés</th><th>Utolsó hívás</th></tr></thead><tbody>';
	$any = false;
	foreach ( $agents as $u ) {
		if ( $agent && $u->ID !== $agent ) {
			continue;
		}
		$p = isset( $per[ $u->ID ] ) ? $per[ $u->ID ] : null;
		$v = isset( $views[ $u->ID ] ) ? $views[ $u->ID ] : null;
		if ( ! $p && ! $v && ! $agent ) {
			continue;
		}
		$any = true;
		$n   = $p ? $p['ossz'] : 0;
		echo '<tr><td><a href="' . esc_url( add_query_arg( array( 'munkatars' => $u->ID, 'idoszak' => $period, 'tol' => $from, 'ig' => gmdate( 'Y-m-d', strtotime( $to . ' -1 day' ) ) ), $base ) ) . '"><strong>' . esc_html( $u->display_name ) . '</strong></a></td>';
		echo '<td><span class="et-bar"><span style="width:' . esc_attr( round( 100 * $n / $max ) ) . '%"></span></span></td>';
		echo '<td class="num"><strong>' . esc_html( $n ) . '</strong></td>';
		echo '<td class="num">' . esc_html( $p ? count( $p['szamok'] ) : 0 ) . '</td>';
		echo '<td class="num">' . esc_html( $p ? $p['uj'] : 0 ) . '</td>';
		echo '<td class="num">' . esc_html( $p ? $p['idopont'] : 0 ) . '</td>';
		echo '<td class="num">' . esc_html( $p ? $p['ugyfel'] : 0 ) . '</td>';
		echo '<td class="num">' . esc_html( $p ? $p['nem'] : 0 ) . '</td>';
		echo '<td class="num">' . esc_html( $v ? $v->n : 0 ) . ( $v && $v->kesz ? ' <small>(' . esc_html( $v->kesz ) . ' megtörtént)</small>' : '' ) . '</td>';
		echo '<td>' . esc_html( $p && $p['utolso'] ? mysql2date( 'Y.m.d. H:i', $p['utolso'] ) : '–' ) . '</td></tr>';
	}
	if ( ! $any ) {
		echo '<tr><td colspan="10">Ebben az időszakban nem volt hívás.</td></tr>';
	}
	echo '</tbody></table></div>';

	// Napi bontás.
	$days = array();
	for ( $d = strtotime( $from ); $d < strtotime( $to ) && count( $days ) < 62; $d += DAY_IN_SECONDS ) {
		$days[ gmdate( 'Y-m-d', $d ) ] = 0;
	}
	foreach ( $rows as $r ) {
		$k = substr( $r->ido, 0, 10 );
		if ( isset( $days[ $k ] ) && 'megtekintes' !== $r->tipus ) {
			$days[ $k ]++;
		}
	}
	if ( count( $days ) > 1 ) {
		$dmax = max( 1, max( $days ) );
		echo '<div class="et-calls-box"><h2>Hívások naponta</h2><div class="et-daychart" role="img" aria-label="Hívások száma naponta">';
		foreach ( $days as $d => $n ) {
			echo '<div class="et-dc" title="' . esc_attr( mysql2date( 'Y.m.d. (D)', $d ) . ': ' . $n . ' hívás' ) . '"><span class="et-dc-n">' . ( $n ? esc_html( $n ) : '' ) . '</span><span class="et-dc-bar" style="height:' . esc_attr( max( $n ? 4 : 0, round( 120 * $n / $dmax ) ) ) . 'px"></span><span class="et-dc-d">' . esc_html( mysql2date( 'm.d.', $d ) ) . '</span></div>';
		}
		echo '</div></div>';
	}

	// Részletes lista.
	echo '<div class="et-calls-box"><h2>Részletes lista</h2>';
	if ( ! $rows ) {
		echo '<p class="et-help">Nincs adat.</p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>Időpont</th><th>Munkatárs</th><th>Mi történt</th><th>Név</th><th>Telefonszám</th><th>Állapot</th></tr></thead><tbody>';
		foreach ( array_slice( $rows, 0, 300 ) as $r ) {
			$st = isset( $s[ $r->allapot ] ) ? $s[ $r->allapot ] : $r->allapot;
			$ch = ( $r->elozo_allapot && $r->elozo_allapot !== $r->allapot && isset( $s[ $r->elozo_allapot ] ) ) ? $s[ $r->elozo_allapot ] . ' → ' : '';
			echo '<tr><td>' . esc_html( mysql2date( 'Y.m.d. H:i', $r->ido ) ) . '</td><td>' . esc_html( eterna_user_name( $r->munkatars ) ) . '</td>';
			echo '<td>' . esc_html( 'rogzites' === $r->tipus ? 'Új szám rögzítése' : ( 'megtekintes' === $r->tipus ? 'Megtekintés egyeztetve (naptár)' : 'Hívás / módosítás' ) ) . ( $r->megjegyzes ? ' <span class="dashicons dashicons-format-chat" title="Megjegyzést írt"></span>' : '' ) . '</td>';
			echo '<td>' . ( $r->hivas_id ? '<a href="' . esc_url( admin_url( 'admin.php?page=eterna-hivolista&action=edit&id=' . $r->hivas_id ) ) . '">' . esc_html( $r->nev ? $r->nev : '(név nélkül)' ) . '</a>' : '–' ) . '</td>';
			echo '<td class="et-phone">' . esc_html( $r->telefon ? eterna_phone_format( $r->telefon ) : '(törölt szám)' ) . '</td>';
			echo '<td>' . esc_html( $ch ) . '<span class="et-st et-st-' . esc_attr( $r->allapot ) . '">' . esc_html( $st ) . '</span></td></tr>';
		}
		echo '</tbody></table>';
		if ( count( $rows ) > 300 ) {
			echo '<p class="et-help">Az első 300 sor látszik; a teljes listát az Excel-letöltés tartalmazza.</p>';
		}
	}
	echo '</div></div>';
}
