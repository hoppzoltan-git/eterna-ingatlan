<?php
/**
 * Hívólista (hideghívások): név, telefonszám, állapot, következő hívás, megjegyzések.
 * Minden ingatlanos eléri. A telefonszámokat egységes formára hozzuk, így ugyanaz
 * a szám kétszer nem kerülhet fel, és bármilyen írásmóddal (06 30…, +36-30…) megtalálható.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eterna_calls_table() {
	global $wpdb;
	return $wpdb->prefix . 'et_hivasok';
}

function eterna_calls_install_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t       = eterna_calls_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE $t (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nev varchar(190) NOT NULL DEFAULT '',
		telefon varchar(32) NOT NULL DEFAULT '',
		telefon_eredeti varchar(64) NOT NULL DEFAULT '',
		allapot varchar(32) NOT NULL DEFAULT 'uj',
		megjegyzes longtext NULL,
		kovetkezo date NULL,
		felelos bigint(20) unsigned NOT NULL DEFAULT 0,
		letrehozta bigint(20) unsigned NOT NULL DEFAULT 0,
		letrehozva datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
		modositotta bigint(20) unsigned NOT NULL DEFAULT 0,
		modositva datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
		PRIMARY KEY  (id),
		UNIQUE KEY telefon (telefon),
		KEY allapot (allapot),
		KEY kovetkezo (kovetkezo)
		) $charset;"
	);
}

/** Hívás-állapotok. */
function eterna_call_statuses() {
	return array(
		'uj'            => 'Új – még nem hívtuk',
		'nem_vette_fel' => 'Nem vette fel',
		'visszahivando' => 'Visszahívandó',
		'erdeklodik'    => 'Érdeklődik',
		'idopont'       => 'Időpont egyeztetve',
		'ugyfel'        => 'Ügyfél lett',
		'nem_erdekli'   => 'Nem érdekli',
		'ne_hivd'       => 'Ne hívjuk többet',
	);
}

/** Lezárt állapotok – ezeknél nem kell visszahívni. */
function eterna_call_closed() {
	return array( 'ugyfel', 'nem_erdekli', 'ne_hivd' );
}

/**
 * Telefonszám egységesítése: csak számjegyek, 36-tal kezdve.
 * 06 30 123 4567 / +36-30-123-4567 / 30/123-4567 → 36301234567
 */
function eterna_phone_normalize( $raw ) {
	$d = preg_replace( '/\D+/', '', (string) $raw );
	if ( '' === $d ) {
		return '';
	}
	if ( 0 === strpos( $d, '00' ) ) {
		$d = substr( $d, 2 );
	} elseif ( 0 === strpos( $d, '06' ) ) {
		$d = '36' . substr( $d, 2 );
	} elseif ( 0 !== strpos( $d, '36' ) && ( 9 === strlen( $d ) || ( 8 === strlen( $d ) && '1' === $d[0] ) ) ) {
		$d = '36' . $d; // Előhívó nélkül megadott magyar szám.
	}
	return $d;
}

/** Olvasható forma: +36 30 123 4567, +36 1 234 5678. */
function eterna_phone_format( $norm ) {
	if ( 0 === strpos( $norm, '36' ) ) {
		$n = substr( $norm, 2 );
		if ( '1' === substr( $n, 0, 1 ) && 8 === strlen( $n ) ) {
			return '+36 1 ' . substr( $n, 1, 3 ) . ' ' . substr( $n, 4 );
		}
		if ( 9 === strlen( $n ) ) {
			return '+36 ' . substr( $n, 0, 2 ) . ' ' . substr( $n, 2, 3 ) . ' ' . substr( $n, 5 );
		}
		if ( 8 === strlen( $n ) ) {
			return '+36 ' . substr( $n, 0, 2 ) . ' ' . substr( $n, 2, 3 ) . ' ' . substr( $n, 5 );
		}
	}
	return '+' . $norm;
}

function eterna_calls_due_count() {
	global $wpdb;
	$t      = eterna_calls_table();
	$closed = "'" . implode( "','", eterna_call_closed() ) . "'";
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE kovetkezo IS NOT NULL AND kovetkezo <= %s AND allapot NOT IN ($closed)", current_time( 'Y-m-d' ) ) ); // phpcs:ignore
}

/* Menüpont. */
add_action( 'admin_menu', function () {
	$due   = current_user_can( 'eterna_hivolista' ) ? eterna_calls_due_count() : 0;
	$badge = $due ? ' <span class="awaiting-mod">' . $due . '</span>' : '';
	add_menu_page( 'Hívólista', 'Hívólista' . $badge, 'eterna_hivolista', 'eterna-hivolista', 'eterna_calls_page', 'dashicons-phone', 4 );
} );

/** Egy sor lekérése. */
function eterna_call_get( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . eterna_calls_table() . ' WHERE id = %d', $id ) ); // phpcs:ignore
}

function eterna_call_by_phone( $norm ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . eterna_calls_table() . ' WHERE telefon = %s', $norm ) ); // phpcs:ignore
}

/** Megjegyzés-sor időbélyeggel és névvel. */
function eterna_call_note_line( $text ) {
	$u = wp_get_current_user();
	return '[' . current_time( 'Y.m.d. H:i' ) . ' – ' . $u->display_name . '] ' . $text;
}

function eterna_user_name( $id ) {
	$u = $id ? get_userdata( $id ) : null;
	return $u ? $u->display_name : '–';
}

/* ---------- Mentés ---------- */
add_action( 'admin_post_eterna_call_save', function () {
	if ( ! current_user_can( 'eterna_hivolista' ) ) {
		wp_die( 'Ehhez nincs jogosultságod.' );
	}
	check_admin_referer( 'eterna_call_save' );
	global $wpdb;
	$t     = eterna_calls_table();
	$id    = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$nev   = isset( $_POST['nev'] ) ? sanitize_text_field( wp_unslash( $_POST['nev'] ) ) : '';
	$tel_r = isset( $_POST['telefon'] ) ? sanitize_text_field( wp_unslash( $_POST['telefon'] ) ) : '';
	$tel   = eterna_phone_normalize( $tel_r );
	$st    = isset( $_POST['allapot'] ) ? sanitize_key( $_POST['allapot'] ) : 'uj';
	$st    = array_key_exists( $st, eterna_call_statuses() ) ? $st : 'uj';
	$kov   = isset( $_POST['kovetkezo'] ) ? sanitize_text_field( wp_unslash( $_POST['kovetkezo'] ) ) : '';
	$kov   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $kov ) ? $kov : null;
	$note  = isset( $_POST['uj_megjegyzes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['uj_megjegyzes'] ) ) : '';
	$fel   = isset( $_POST['felelos'] ) ? absint( $_POST['felelos'] ) : get_current_user_id();
	$back  = admin_url( 'admin.php?page=eterna-hivolista' );

	if ( strlen( $tel ) < 8 ) {
		wp_safe_redirect( add_query_arg( array( 'et_msg' => 'badphone', 'action' => $id ? 'edit' : false, 'id' => $id ? $id : false ), $back ) );
		exit;
	}

	$dupe = eterna_call_by_phone( $tel );
	if ( $dupe && (int) $dupe->id !== $id ) {
		wp_safe_redirect( add_query_arg( array( 'et_msg' => 'dupe', 'action' => 'edit', 'id' => $dupe->id ), $back ) );
		exit;
	}

	$now = current_time( 'mysql' );
	if ( $id ) {
		$old   = eterna_call_get( $id );
		$lines = array();
		if ( $old && $old->allapot !== $st ) {
			$s       = eterna_call_statuses();
			$lines[] = eterna_call_note_line( 'Állapot: ' . $s[ $old->allapot ] . ' → ' . $s[ $st ] );
		}
		if ( $note ) {
			$lines[] = eterna_call_note_line( $note );
		}
		$notes = $old ? (string) $old->megjegyzes : '';
		if ( $lines ) {
			$notes = implode( "\n", array_reverse( $lines ) ) . ( $notes ? "\n" . $notes : '' );
		}
		$wpdb->update(
			$t,
			array(
				'nev'             => $nev,
				'telefon'         => $tel,
				'telefon_eredeti' => $tel_r,
				'allapot'         => $st,
				'kovetkezo'       => $kov,
				'megjegyzes'      => $notes,
				'felelos'         => $fel,
				'modositotta'     => get_current_user_id(),
				'modositva'       => $now,
			),
			array( 'id' => $id )
		);
		if ( function_exists( 'eterna_call_log' ) ) {
			eterna_call_log( $id, 'hivas', $st, $old ? $old->allapot : '', (bool) $note );
		}
		$msg = 'saved';
	} else {
		$wpdb->insert(
			$t,
			array(
				'nev'             => $nev,
				'telefon'         => $tel,
				'telefon_eredeti' => $tel_r,
				'allapot'         => $st,
				'kovetkezo'       => $kov,
				'megjegyzes'      => $note ? eterna_call_note_line( $note ) : '',
				'felelos'         => $fel,
				'letrehozta'      => get_current_user_id(),
				'letrehozva'      => $now,
				'modositotta'     => get_current_user_id(),
				'modositva'       => $now,
			)
		);
		if ( function_exists( 'eterna_call_log' ) ) {
			eterna_call_log( (int) $wpdb->insert_id, 'rogzites', $st, '', (bool) $note );
		}
		$msg = 'added';
	}
	wp_safe_redirect( add_query_arg( array( 'et_msg' => $msg, 's' => eterna_phone_format( $tel ) ), $back ) );
	exit;
} );

/* Törlés (csak admin). */
add_action( 'admin_post_eterna_call_delete', function () {
	if ( ! current_user_can( 'eterna_hivolista_admin' ) ) {
		wp_die( 'Törölni csak az adminisztrátor tud.' );
	}
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'eterna_call_delete_' . $id );
	global $wpdb;
	$wpdb->delete( eterna_calls_table(), array( 'id' => $id ) );
	wp_safe_redirect( add_query_arg( 'et_msg', 'deleted', admin_url( 'admin.php?page=eterna-hivolista' ) ) );
	exit;
} );

/* Exportálás CSV-be (Excelben megnyitható). */
add_action( 'admin_post_eterna_call_export', function () {
	if ( ! current_user_can( 'eterna_hivolista_admin' ) ) {
		wp_die( 'Exportálni csak az adminisztrátor tud.' );
	}
	check_admin_referer( 'eterna_call_export' );
	global $wpdb;
	$rows = $wpdb->get_results( 'SELECT * FROM ' . eterna_calls_table() . ' ORDER BY nev ASC' ); // phpcs:ignore
	$s    = eterna_call_statuses();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=hivolista-' . current_time( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // Excel miatt (ékezetek).
	fputcsv( $out, array( 'Név', 'Telefonszám', 'Állapot', 'Következő hívás', 'Felelős', 'Utoljára módosítva', 'Megjegyzések' ), ';' );
	foreach ( $rows as $r ) {
		fputcsv( $out, array( $r->nev, eterna_phone_format( $r->telefon ), isset( $s[ $r->allapot ] ) ? $s[ $r->allapot ] : $r->allapot, $r->kovetkezo, eterna_user_name( $r->felelos ), $r->modositva, $r->megjegyzes ), ';' );
	}
	fclose( $out ); // phpcs:ignore
	exit;
} );

/* Importálás CSV-ből: Név;Telefonszám;Állapot;Megjegyzés. A már meglévő számokat kihagyja. */
add_action( 'admin_post_eterna_call_import', function () {
	if ( ! current_user_can( 'eterna_hivolista_admin' ) ) {
		wp_die( 'Importálni csak az adminisztrátor tud.' );
	}
	check_admin_referer( 'eterna_call_import' );
	global $wpdb;
	$added = 0;
	$skip  = 0;
	if ( ! empty( $_FILES['csv']['tmp_name'] ) && is_uploaded_file( $_FILES['csv']['tmp_name'] ) ) { // phpcs:ignore
		$content = file_get_contents( $_FILES['csv']['tmp_name'] ); // phpcs:ignore
		if ( ! mb_check_encoding( $content, 'UTF-8' ) ) {
			$content = mb_convert_encoding( $content, 'UTF-8', 'Windows-1250' );
		}
		$content = preg_replace( '/^\xEF\xBB\xBF/', '', $content );
		$lines   = preg_split( '/\r\n|\r|\n/', $content );
		$delim   = ( substr_count( $lines[0], ';' ) >= substr_count( $lines[0], ',' ) ) ? ';' : ',';
		$labels  = array_flip( array_map( 'mb_strtolower', eterna_call_statuses() ) );
		$now     = current_time( 'mysql' );
		foreach ( $lines as $i => $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$c   = str_getcsv( $line, $delim );
			$tel = eterna_phone_normalize( isset( $c[1] ) ? $c[1] : '' );
			if ( strlen( $tel ) < 8 ) {
				continue; // Fejléc vagy hibás sor.
			}
			if ( eterna_call_by_phone( $tel ) ) {
				++$skip;
				continue;
			}
			$st_raw = isset( $c[2] ) ? mb_strtolower( trim( $c[2] ) ) : '';
			$st     = 'uj';
			foreach ( eterna_call_statuses() as $k => $l ) {
				if ( $st_raw && ( $st_raw === $k || 0 === strpos( mb_strtolower( $l ), $st_raw ) ) ) {
					$st = $k;
					break;
				}
			}
			$wpdb->insert(
				eterna_calls_table(),
				array(
					'nev'             => sanitize_text_field( isset( $c[0] ) ? $c[0] : '' ),
					'telefon'         => $tel,
					'telefon_eredeti' => sanitize_text_field( $c[1] ),
					'allapot'         => $st,
					'megjegyzes'      => ! empty( $c[3] ) ? eterna_call_note_line( sanitize_text_field( $c[3] ) ) : '',
					'felelos'         => 0,
					'letrehozta'      => get_current_user_id(),
					'letrehozva'      => $now,
					'modositotta'     => get_current_user_id(),
					'modositva'       => $now,
				)
			);
			++$added;
		}
	}
	wp_safe_redirect( add_query_arg( array( 'et_msg' => 'imported', 'n' => $added, 'k' => $skip ), admin_url( 'admin.php?page=eterna-hivolista' ) ) );
	exit;
} );

/* ---------- Az oldal ---------- */
function eterna_calls_page() {
	global $wpdb;
	$t        = eterna_calls_table();
	$statuses = eterna_call_statuses();
	$action   = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$base     = admin_url( 'admin.php?page=eterna-hivolista' );

	echo '<div class="wrap"><h1 class="wp-heading-inline">Hívólista</h1>';
	echo '<a href="' . esc_url( add_query_arg( 'action', 'new', $base ) ) . '" class="page-title-action">Új szám rögzítése</a><hr class="wp-header-end">';

	// Üzenetek.
	$msgs = array(
		'added'    => array( 'success', 'Elmentve. A szám bekerült a listába.' ),
		'saved'    => array( 'success', 'Módosítások elmentve.' ),
		'deleted'  => array( 'success', 'Törölve.' ),
		'dupe'     => array( 'warning', 'Ez a telefonszám már szerepel a listában – itt tudod módosítani.' ),
		'badphone' => array( 'error', 'A telefonszám túl rövid vagy hibás. Írd be pl. így: 06 30 123 4567' ),
	);
	$m = isset( $_GET['et_msg'] ) ? sanitize_key( $_GET['et_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $msgs[ $m ] ) ) {
		echo '<div class="notice notice-' . esc_attr( $msgs[ $m ][0] ) . ' is-dismissible"><p>' . esc_html( $msgs[ $m ][1] ) . '</p></div>';
	} elseif ( 'imported' === $m ) {
		echo '<div class="notice notice-success is-dismissible"><p>Importálás kész: ' . absint( $_GET['n'] ) . ' új szám, ' . absint( $_GET['k'] ) . ' már szerepelt (kihagyva).</p></div>'; // phpcs:ignore
	}

	if ( 'edit' === $action || 'new' === $action ) {
		$row = 'edit' === $action ? eterna_call_get( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ) : null; // phpcs:ignore
		eterna_call_form( $row, isset( $_GET['telefon'] ) ? sanitize_text_field( wp_unslash( $_GET['telefon'] ) ) : '' ); // phpcs:ignore
		echo '<p><a href="' . esc_url( $base ) . '">← Vissza a listához</a></p></div>';
		return;
	}

	// Keresés és szűrés.
	$s      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore
	$f_st   = isset( $_GET['allapot'] ) ? sanitize_key( $_GET['allapot'] ) : ''; // phpcs:ignore
	$f_due  = ! empty( $_GET['ma'] ); // phpcs:ignore
	$f_mine = ! empty( $_GET['sajat'] ); // phpcs:ignore
	$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore
	$per    = 50;

	echo '<form method="get" class="et-calls-search"><input type="hidden" name="page" value="eterna-hivolista">';
	echo '<input type="search" name="s" value="' . esc_attr( $s ) . '" placeholder="Telefonszám vagy név…" autofocus>';
	echo '<select name="allapot"><option value="">Minden állapot</option>';
	foreach ( $statuses as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $f_st, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select>';
	echo '<label><input type="checkbox" name="ma" value="1"' . checked( $f_due, true, false ) . '> Mára / lejárt visszahívás</label>';
	echo '<label><input type="checkbox" name="sajat" value="1"' . checked( $f_mine, true, false ) . '> Csak az enyémek</label>';
	echo '<button class="button button-primary button-large">Keresés</button>';
	if ( $s || $f_st || $f_due || $f_mine ) {
		echo ' <a href="' . esc_url( $base ) . '">Szűrés törlése</a>';
	}
	echo '</form>';

	// Telefonszám-ellenőrzés: szerepel-e már?
	$digits = preg_replace( '/\D+/', '', $s );
	if ( strlen( $digits ) >= 8 ) {
		$norm  = eterna_phone_normalize( $s );
		$found = eterna_call_by_phone( $norm );
		if ( $found ) {
			$st = isset( $statuses[ $found->allapot ] ) ? $statuses[ $found->allapot ] : $found->allapot;
			echo '<div class="et-found et-yes"><strong>⚠ Ez a szám már a listában van:</strong> ' . esc_html( $found->nev ? $found->nev : '(név nélkül)' ) . ' – <span class="et-st et-st-' . esc_attr( $found->allapot ) . '">' . esc_html( $st ) . '</span> – utoljára ' . esc_html( eterna_user_name( $found->modositotta ) ) . ' módosította (' . esc_html( mysql2date( 'Y.m.d. H:i', $found->modositva ) ) . '). '
				. '<a href="' . esc_url( add_query_arg( array( 'action' => 'edit', 'id' => $found->id ), $base ) ) . '">Megnyitom</a></div>';
		} else {
			echo '<div class="et-found et-no"><strong>✓ Ez a szám (' . esc_html( eterna_phone_format( $norm ) ) . ') még nincs a listában.</strong> '
				. '<a class="button" href="' . esc_url( add_query_arg( array( 'action' => 'new', 'telefon' => $s ), $base ) ) . '">Rögzítem</a></div>';
		}
	}

	// Lekérdezés.
	$where = array( '1=1' );
	$args  = array();
	if ( $s ) {
		$like = '%' . $wpdb->esc_like( $s ) . '%';
		if ( strlen( $digits ) >= 3 ) {
			$nd      = eterna_phone_normalize( $s );
			$where[] = '(nev LIKE %s OR telefon LIKE %s OR telefon LIKE %s)';
			$args[]  = $like;
			$args[]  = '%' . $wpdb->esc_like( $digits ) . '%';
			$args[]  = '%' . $wpdb->esc_like( $nd ) . '%';
		} else {
			$where[] = 'nev LIKE %s';
			$args[]  = $like;
		}
	}
	if ( $f_st && isset( $statuses[ $f_st ] ) ) {
		$where[] = 'allapot = %s';
		$args[]  = $f_st;
	}
	if ( $f_due ) {
		$where[] = "kovetkezo IS NOT NULL AND kovetkezo <= %s AND allapot NOT IN ('" . implode( "','", eterna_call_closed() ) . "')";
		$args[]  = current_time( 'Y-m-d' );
	}
	if ( $f_mine ) {
		$where[] = 'felelos = %d';
		$args[]  = get_current_user_id();
	}
	$w     = implode( ' AND ', $where );
	$count = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE $w", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM $t" ) ); // phpcs:ignore
	$order = $f_due ? 'kovetkezo ASC, modositva DESC' : 'modositva DESC';
	$sql   = "SELECT * FROM $t WHERE $w ORDER BY $order LIMIT %d OFFSET %d";
	$rows  = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, array( $per, ( $paged - 1 ) * $per ) ) ) ); // phpcs:ignore

	echo '<p>' . esc_html( $count ) . ' találat</p>';
	echo '<table class="widefat striped et-calls-table"><thead><tr><th>Név</th><th>Telefonszám</th><th>Állapot</th><th>Következő hívás</th><th>Utolsó megjegyzés</th><th>Felelős</th><th>Módosítva</th><th></th></tr></thead><tbody>';
	if ( ! $rows ) {
		echo '<tr><td colspan="8">Nincs találat.</td></tr>';
	}
	$today = current_time( 'Y-m-d' );
	foreach ( $rows as $r ) {
		$edit = add_query_arg( array( 'action' => 'edit', 'id' => $r->id ), $base );
		$last = $r->megjegyzes ? strtok( $r->megjegyzes, "\n" ) : '';
		$due  = $r->kovetkezo && $r->kovetkezo <= $today && ! in_array( $r->allapot, eterna_call_closed(), true );
		echo '<tr>';
		echo '<td><a href="' . esc_url( $edit ) . '"><strong>' . esc_html( $r->nev ? $r->nev : '(név nélkül)' ) . '</strong></a></td>';
		echo '<td class="et-phone"><a href="tel:+' . esc_attr( $r->telefon ) . '">' . esc_html( eterna_phone_format( $r->telefon ) ) . '</a></td>';
		echo '<td><span class="et-st et-st-' . esc_attr( $r->allapot ) . '">' . esc_html( isset( $statuses[ $r->allapot ] ) ? $statuses[ $r->allapot ] : $r->allapot ) . '</span></td>';
		echo '<td' . ( $due ? ' class="et-due"' : '' ) . '>' . esc_html( $r->kovetkezo ? mysql2date( 'Y.m.d.', $r->kovetkezo ) : '–' ) . '</td>';
		echo '<td class="et-notes">' . esc_html( mb_strimwidth( $last, 0, 140, '…' ) ) . '</td>';
		echo '<td>' . esc_html( eterna_user_name( $r->felelos ) ) . '</td>';
		echo '<td>' . esc_html( mysql2date( 'Y.m.d. H:i', $r->modositva ) ) . '<br><small>' . esc_html( eterna_user_name( $r->modositotta ) ) . '</small></td>';
		echo '<td><a class="button" href="' . esc_url( $edit ) . '">Megnyitás</a></td>';
		echo '</tr>';
	}
	echo '</tbody></table>';

	$pages = (int) ceil( $count / $per );
	if ( $pages > 1 ) {
		echo '<div class="tablenav"><div class="tablenav-pages">' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages ) ) . '</div></div>'; // phpcs:ignore
	}

	if ( current_user_can( 'eterna_hivolista_admin' ) ) {
		echo '<div class="et-calls-box"><h2>Importálás és exportálás (csak admin)</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-right:20px">';
		wp_nonce_field( 'eterna_call_export' );
		echo '<input type="hidden" name="action" value="eterna_call_export"><button class="button">Teljes lista letöltése (Excel / CSV)</button></form>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block">';
		wp_nonce_field( 'eterna_call_import' );
		echo '<input type="hidden" name="action" value="eterna_call_import"><input type="file" name="csv" accept=".csv,text/csv" required> <button class="button">Számok importálása</button></form>';
		echo '<p class="et-help">Importáláshoz CSV fájl kell (Excelben: Mentés másként → CSV), oszlopok sorrendben: <strong>Név; Telefonszám; Állapot; Megjegyzés</strong>. A már szereplő számokat kihagyja.</p></div>';
	}
	echo '</div>';
}

/** Új / szerkesztő űrlap. */
function eterna_call_form( $row, $prefill_phone = '' ) {
	$statuses = eterna_call_statuses();
	$is_edit  = (bool) $row;
	echo '<div class="et-calls-box"><h2>' . ( $is_edit ? 'Hívás adatai' : 'Új szám rögzítése' ) . '</h2>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'eterna_call_save' );
	echo '<input type="hidden" name="action" value="eterna_call_save"><input type="hidden" name="id" value="' . esc_attr( $is_edit ? $row->id : 0 ) . '">';
	echo '<div class="et-calls-form">';
	echo '<div><label for="et-c-nev">Név</label><input id="et-c-nev" type="text" name="nev" value="' . esc_attr( $is_edit ? $row->nev : '' ) . '"></div>';
	echo '<div><label for="et-c-tel">Telefonszám *</label><input id="et-c-tel" type="text" name="telefon" required value="' . esc_attr( $is_edit ? eterna_phone_format( $row->telefon ) : $prefill_phone ) . '" placeholder="06 30 123 4567"></div>';
	echo '<div><label for="et-c-st">Állapot</label><select id="et-c-st" name="allapot">';
	foreach ( $statuses as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $is_edit ? $row->allapot : 'uj', $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></div>';
	echo '<div><label for="et-c-kov">Következő hívás</label><input id="et-c-kov" type="date" name="kovetkezo" value="' . esc_attr( $is_edit && $row->kovetkezo ? $row->kovetkezo : '' ) . '"></div>';
	echo '<div><label for="et-c-fel">Felelős</label>';
	wp_dropdown_users(
		array(
			'name'     => 'felelos',
			'id'       => 'et-c-fel',
			'selected' => $is_edit && $row->felelos ? $row->felelos : get_current_user_id(),
			'role__in' => array( 'administrator', 'editor', 'ingatlanos' ),
		)
	);
	echo '</div>';
	echo '<div class="et-wide"><label for="et-c-note">' . ( $is_edit ? 'Új megjegyzés a hívásról' : 'Megjegyzés' ) . '</label><textarea id="et-c-note" name="uj_megjegyzes" rows="3" placeholder="Pl. Jövő héten költözik, kedd délután hívjam vissza."></textarea></div>';
	echo '</div><p><button class="button button-primary button-large">Mentés</button></p></form>';

	if ( $is_edit ) {
		echo '<h3>Korábbi megjegyzések</h3>';
		echo $row->megjegyzes ? '<div class="et-notes" style="white-space:pre-line;background:#f6f7f7;padding:10px 12px;border-radius:6px">' . esc_html( $row->megjegyzes ) . '</div>' : '<p class="et-help">Még nincs megjegyzés.</p>';
		echo '<p class="et-help">Rögzítette: ' . esc_html( eterna_user_name( $row->letrehozta ) ) . ', ' . esc_html( mysql2date( 'Y.m.d. H:i', $row->letrehozva ) ) . '</p>';
		if ( current_user_can( 'eterna_hivolista_admin' ) ) {
			$del = wp_nonce_url( admin_url( 'admin-post.php?action=eterna_call_delete&id=' . $row->id ), 'eterna_call_delete_' . $row->id );
			echo '<p><a href="' . esc_url( $del ) . '" style="color:#b32d2e" onclick="return confirm(\'Biztosan törlöd?\')">Törlés a listából</a></p>';
		}
	}
	echo '</div>';
}
