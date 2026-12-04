<?php
/**
 * Belső dokumentumkezelő: megbízási szerződés, megtekintési nyilatkozat, tulajdoni lap stb.
 *
 * A fájlok NEM a nyilvános Médiatárba kerülnek, hanem egy védett mappába
 * (wp-content/uploads/eterna-dokumentumok), véletlenszerű fájlnévvel. Letölteni csak
 * bejelentkezve lehet, és csak az ingatlan feltöltője, illetve az adminisztrátor férhet hozzájuk.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eterna_docs_table() {
	global $wpdb;
	return $wpdb->prefix . 'et_dokumentumok';
}

/** Dokumentumtípusok. */
function eterna_doc_types() {
	return array(
		'megbizasi'   => 'Megbízási szerződés',
		'megtekintesi' => 'Megtekintési nyilatkozat',
		'tulajdoni'   => 'Tulajdoni lap',
		'energetikai' => 'Energetikai tanúsítvány',
		'egyeb'       => 'Egyéb dokumentum',
	);
}

/** Ellenőrzi, hogy a védett mappa valóban nem érhető-e el kívülről (12 óránként). */
function eterna_docs_dir_is_protected() {
	$cached = get_transient( 'eterna_docs_protected' );
	if ( false !== $cached ) {
		return 'igen' === $cached;
	}
	$dir = eterna_docs_dir();
	if ( ! file_exists( $dir . '/vedelem-teszt.txt' ) ) {
		file_put_contents( $dir . '/vedelem-teszt.txt', 'teszt' ); // phpcs:ignore
	}
	$up  = wp_upload_dir( null, false );
	$res = wp_remote_get( trailingslashit( $up['baseurl'] ) . 'eterna-dokumentumok/vedelem-teszt.txt', array( 'timeout' => 5, 'sslverify' => false ) );
	$ok  = is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) || 'teszt' !== trim( wp_remote_retrieve_body( $res ) );
	set_transient( 'eterna_docs_protected', $ok ? 'igen' : 'nem', 12 * HOUR_IN_SECONDS );
	return $ok;
}

/** Engedélyezett fájltípusok. */
function eterna_doc_mimes() {
	return array(
		'pdf'          => 'application/pdf',
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'webp'         => 'image/webp',
		'heic'         => 'image/heic',
		'heif'         => 'image/heif',
		'doc'          => 'application/msword',
		'docx'         => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	);
}

/** A védett mappa (létrehozza és lezárja, ha kell). */
function eterna_docs_dir() {
	$up  = wp_upload_dir( null, false );
	$dir = trailingslashit( $up['basedir'] ) . 'eterna-dokumentumok';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		// Apache: semmi nem tölthető le közvetlenül ebből a mappából.
		file_put_contents( $dir . '/.htaccess', "# Eterna Ingatlan – védett dokumentumok\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\nOptions -Indexes\n" ); // phpcs:ignore
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore
	}
	return $dir;
}

function eterna_docs_install_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = eterna_docs_table();
	dbDelta(
		"CREATE TABLE $t (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		ingatlan_id bigint(20) unsigned NOT NULL DEFAULT 0,
		megtekintes_id bigint(20) unsigned NOT NULL DEFAULT 0,
		tipus varchar(32) NOT NULL DEFAULT 'egyeb',
		fajl varchar(255) NOT NULL DEFAULT '',
		eredeti_nev varchar(255) NOT NULL DEFAULT '',
		mime varchar(100) NOT NULL DEFAULT '',
		meret bigint(20) unsigned NOT NULL DEFAULT 0,
		megjegyzes text NULL,
		feltoltotte bigint(20) unsigned NOT NULL DEFAULT 0,
		feltoltve datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
		PRIMARY KEY  (id),
		KEY ingatlan_id (ingatlan_id),
		KEY megtekintes_id (megtekintes_id),
		KEY tipus (tipus)
		) {$wpdb->get_charset_collate()};"
	);
	eterna_docs_dir();
}

/** Hozzáférhet-e a felhasználó egy ingatlan dokumentumaihoz? (feltöltő vagy admin) */
function eterna_can_docs( $property_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id || ! user_can( $user_id, 'eterna_dokumentumok' ) ) {
		return false;
	}
	if ( user_can( $user_id, 'edit_others_ingatlanok' ) ) {
		return true;
	}
	return (int) get_post_field( 'post_author', $property_id ) === (int) $user_id;
}

/** Dokumentumok egy ingatlanhoz (opcionálisan típus vagy megtekintés szerint). */
function eterna_docs_for( $property_id, $type = '', $viewing_id = 0 ) {
	global $wpdb;
	$t   = eterna_docs_table();
	$sql = $wpdb->prepare( "SELECT * FROM $t WHERE ingatlan_id = %d", $property_id ); // phpcs:ignore
	if ( $type ) {
		$sql .= $wpdb->prepare( ' AND tipus = %s', $type );
	}
	if ( $viewing_id ) {
		$sql .= $wpdb->prepare( ' AND megtekintes_id = %d', $viewing_id );
	}
	return $wpdb->get_results( $sql . ' ORDER BY feltoltve DESC' ); // phpcs:ignore
}

function eterna_doc_get( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . eterna_docs_table() . ' WHERE id = %d', $id ) ); // phpcs:ignore
}

/**
 * Feltöltött fájl eltárolása.
 * @param array $file Egy $_FILES elem.
 * @return int|WP_Error A dokumentum azonosítója.
 */
function eterna_doc_store( $file, $property_id, $type, $viewing_id = 0, $note = '' ) {
	if ( empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
		$codes = array(
			UPLOAD_ERR_INI_SIZE  => 'A fájl túl nagy (a tárhely legfeljebb ' . size_format( wp_max_upload_size() ) . ' méretet enged).',
			UPLOAD_ERR_FORM_SIZE => 'A fájl túl nagy.',
			UPLOAD_ERR_PARTIAL   => 'A feltöltés megszakadt, próbáld újra.',
			UPLOAD_ERR_NO_FILE   => 'Nem választottál fájlt.',
		);
		return new WP_Error( 'upload', isset( $codes[ $file['error'] ] ) ? $codes[ $file['error'] ] : 'A feltöltés nem sikerült.' );
	}
	if ( ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'upload', 'A feltöltés nem sikerült.' );
	}
	if ( ! array_key_exists( $type, eterna_doc_types() ) ) {
		$type = 'egyeb';
	}
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], eterna_doc_mimes() );
	if ( empty( $check['ext'] ) ) {
		return new WP_Error( 'type', 'Ezt a fájltípust nem lehet feltölteni. PDF-et, fotót (JPG, PNG, HEIC) vagy Word-dokumentumot tölts fel.' );
	}
	$sub  = gmdate( 'Y/m' );
	$dir  = eterna_docs_dir() . '/' . $sub;
	wp_mkdir_p( $dir );
	$name = wp_generate_password( 24, false, false ) . '.' . $check['ext'];
	if ( ! move_uploaded_file( $file['tmp_name'], $dir . '/' . $name ) ) {
		return new WP_Error( 'move', 'A fájlt nem sikerült elmenteni a tárhelyre.' );
	}
	chmod( $dir . '/' . $name, 0640 ); // phpcs:ignore
	global $wpdb;
	$wpdb->insert(
		eterna_docs_table(),
		array(
			'ingatlan_id'    => (int) $property_id,
			'megtekintes_id' => (int) $viewing_id,
			'tipus'          => $type,
			'fajl'           => $sub . '/' . $name,
			'eredeti_nev'    => sanitize_file_name( $file['name'] ),
			'mime'           => $check['type'] ? $check['type'] : 'application/octet-stream',
			'meret'          => (int) $file['size'],
			'megjegyzes'     => $note,
			'feltoltotte'    => get_current_user_id(),
			'feltoltve'      => current_time( 'mysql' ),
		)
	);
	return (int) $wpdb->insert_id;
}

/** Dokumentum törlése (fájllal együtt). */
function eterna_doc_delete( $id ) {
	global $wpdb;
	$d = eterna_doc_get( $id );
	if ( ! $d ) {
		return;
	}
	$path = eterna_docs_dir() . '/' . $d->fajl;
	if ( $d->fajl && file_exists( $path ) && 0 === strpos( realpath( $path ), realpath( eterna_docs_dir() ) ) ) {
		wp_delete_file( $path );
	}
	$wpdb->delete( eterna_docs_table(), array( 'id' => $id ) );
}

/** Letöltési / megnyitási link. */
function eterna_doc_url( $id, $view = true ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=eterna_doc&id=' . (int) $id . ( $view ? '&view=1' : '' ) ), 'eterna_doc_' . (int) $id );
}

/* Letöltés: csak jogosultaknak. */
add_action( 'admin_post_eterna_doc', function () {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'eterna_doc_' . $id );
	$d = eterna_doc_get( $id );
	if ( ! $d || ! eterna_can_docs( $d->ingatlan_id ) ) {
		wp_die( 'Ehhez a dokumentumhoz nincs hozzáférésed.', 403 );
	}
	$path = eterna_docs_dir() . '/' . $d->fajl;
	if ( ! file_exists( $path ) || 0 !== strpos( realpath( $path ), realpath( eterna_docs_dir() ) ) ) {
		wp_die( 'A fájl nem található.', 404 );
	}
	$inline = ! empty( $_GET['view'] ) && preg_match( '#^(application/pdf|image/(jpeg|png|webp))$#', $d->mime );
	nocache_headers();
	header( 'Content-Type: ' . $d->mime );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . rawurlencode( $d->eredeti_nev ) . '"; filename*=UTF-8\'\'' . rawurlencode( $d->eredeti_nev ) );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	readfile( $path ); // phpcs:ignore
	exit;
} );

/* Feltöltés AJAX-szal (az ingatlan szerkesztőjéből). */
add_action( 'wp_ajax_eterna_doc_upload', function () {
	check_ajax_referer( 'eterna_docs', 'nonce' );
	$pid  = isset( $_POST['ingatlan'] ) ? absint( $_POST['ingatlan'] ) : 0;
	$type = isset( $_POST['tipus'] ) ? sanitize_key( $_POST['tipus'] ) : 'egyeb';
	if ( ! $pid || ETERNA_PT !== get_post_type( $pid ) || ! eterna_can_docs( $pid ) ) {
		wp_send_json_error( array( 'msg' => 'Ehhez az ingatlanhoz nem tölthetsz fel dokumentumot.' ) );
	}
	$res = eterna_doc_store( isset( $_FILES['fajl'] ) ? $_FILES['fajl'] : array(), $pid, $type ); // phpcs:ignore
	if ( is_wp_error( $res ) ) {
		wp_send_json_error( array( 'msg' => $res->get_error_message() ) );
	}
	wp_send_json_success( array( 'html' => eterna_docs_box_html( $pid ) ) );
} );

/* Törlés AJAX-szal: a feltöltő vagy az admin. */
add_action( 'wp_ajax_eterna_doc_delete', function () {
	check_ajax_referer( 'eterna_docs', 'nonce' );
	$d = eterna_doc_get( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
	if ( ! $d || ! eterna_can_docs( $d->ingatlan_id ) || ( (int) $d->feltoltotte !== get_current_user_id() && ! current_user_can( 'edit_others_ingatlanok' ) ) ) {
		wp_send_json_error( array( 'msg' => 'Ezt a dokumentumot csak a feltöltője vagy az adminisztrátor törölheti.' ) );
	}
	eterna_doc_delete( $d->id );
	wp_send_json_success( array( 'html' => eterna_docs_box_html( $d->ingatlan_id ) ) );
} );

/* Ha egy ingatlant véglegesen törölnek, a dokumentumai is törlődnek. */
add_action( 'before_delete_post', function ( $post_id ) {
	if ( ETERNA_PT !== get_post_type( $post_id ) ) {
		return;
	}
	foreach ( eterna_docs_for( $post_id ) as $d ) {
		eterna_doc_delete( $d->id );
	}
} );

/** Egy dokumentum sora. */
function eterna_doc_row_html( $d ) {
	$can_del = (int) $d->feltoltotte === get_current_user_id() || current_user_can( 'edit_others_ingatlanok' );
	$icon    = 0 === strpos( $d->mime, 'image/' ) ? 'dashicons-format-image' : ( 'application/pdf' === $d->mime ? 'dashicons-pdf' : 'dashicons-media-document' );
	$h       = '<li class="et-doc"><span class="dashicons ' . $icon . '"></span>';
	$h      .= '<a href="' . esc_url( eterna_doc_url( $d->id ) ) . '" target="_blank" rel="noopener">' . esc_html( $d->eredeti_nev ) . '</a>';
	$h      .= '<span class="et-doc-meta">' . esc_html( mysql2date( 'Y.m.d.', $d->feltoltve ) . ' · ' . eterna_user_name( $d->feltoltotte ) . ' · ' . size_format( $d->meret ) ) . '</span>';
	if ( $d->megtekintes_id ) {
		$h .= '<a class="et-doc-meta" href="' . esc_url( admin_url( 'admin.php?page=eterna-naptar&action=edit&id=' . $d->megtekintes_id ) ) . '">megtekintés →</a>';
	}
	if ( $can_del ) {
		$h .= '<button type="button" class="button-link et-doc-del" data-id="' . esc_attr( $d->id ) . '">Törlés</button>';
	}
	return $h . '</li>';
}

/** A doboz tartalma az ingatlan szerkesztőjében. */
function eterna_docs_box_html( $pid ) {
	$h = '';
	foreach ( eterna_doc_types() as $type => $label ) {
		$docs = eterna_docs_for( $pid, $type );
		$h   .= '<div class="et-doc-type"><div class="et-doc-head"><strong>' . esc_html( $label ) . '</strong>';
		if ( 'megbizasi' === $type ) {
			$h .= $docs ? ' <span class="et-badge et-badge-ok">Megvan</span>' : ' <span class="et-badge et-badge-miss">Hiányzik</span>';
		}
		$h .= '<label class="button et-doc-upload">Feltöltés<input type="file" data-tipus="' . esc_attr( $type ) . '" accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.heif,.doc,.docx,image/*,application/pdf" hidden></label></div>';
		if ( $docs ) {
			$h .= '<ul class="et-docs">';
			foreach ( $docs as $d ) {
				$h .= eterna_doc_row_html( $d );
			}
			$h .= '</ul>';
		}
		$h .= '</div>';
	}
	return $h;
}

/* A doboz az ingatlan szerkesztőjében (csak a jogosultaknak). */
add_action( 'add_meta_boxes_' . ETERNA_PT, function ( $post ) {
	if ( eterna_can_docs( $post->ID ) || 'auto-draft' === $post->post_status ) {
		add_meta_box( 'eterna_docs', 'Dokumentumok és megtekintések (belső – a látogatók nem látják)', 'eterna_docs_box', ETERNA_PT, 'normal', 'low' );
	}
}, 30 );

function eterna_docs_box( $post ) {
	echo '<p class="et-help">A dokumentumok védett helyre kerülnek: csak bejelentkezve, és csak te meg az adminisztrátor nyithatjátok meg. Telefonról a <strong>Feltöltés</strong> gombbal le is fényképezheted az aláírt papírt.</p>';
	echo '<div id="et-docs-box" data-ingatlan="' . esc_attr( $post->ID ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'eterna_docs' ) ) . '">' . eterna_docs_box_html( $post->ID ) . '</div>'; // phpcs:ignore
	echo '<p class="et-doc-status" aria-live="polite"></p>';
	if ( function_exists( 'eterna_viewings_for_property_html' ) ) {
		echo eterna_viewings_for_property_html( $post->ID ); // phpcs:ignore
	}
	?>
	<script>
	jQuery( function ( $ ) {
		var $box = $( '#et-docs-box' ), $st = $( '.et-doc-status' );
		$box.on( 'change', 'input[type=file]', function () {
			var f = this.files[ 0 ];
			if ( ! f ) {
				return;
			}
			var fd = new FormData();
			fd.append( 'action', 'eterna_doc_upload' );
			fd.append( 'nonce', $box.data( 'nonce' ) );
			fd.append( 'ingatlan', $box.data( 'ingatlan' ) );
			fd.append( 'tipus', $( this ).data( 'tipus' ) );
			fd.append( 'fajl', f );
			$st.text( 'Feltöltés folyamatban: ' + f.name + '…' );
			$.ajax( { url: ajaxurl, type: 'POST', data: fd, processData: false, contentType: false } ).done( function ( r ) {
				if ( r.success ) {
					$box.html( r.data.html );
					$st.text( 'Feltöltve: ' + f.name );
				} else {
					$st.text( r.data && r.data.msg ? r.data.msg : 'A feltöltés nem sikerült.' );
				}
			} ).fail( function () {
				$st.text( 'A feltöltés nem sikerült (lehet, hogy túl nagy a fájl).' );
			} );
		} );
		$box.on( 'click', '.et-doc-del', function () {
			if ( ! window.confirm( 'Biztosan törlöd ezt a dokumentumot?' ) ) {
				return;
			}
			$.post( ajaxurl, { action: 'eterna_doc_delete', nonce: $box.data( 'nonce' ), id: $( this ).data( 'id' ) } ).done( function ( r ) {
				if ( r.success ) {
					$box.html( r.data.html );
					$st.text( 'Törölve.' );
				} else {
					$st.text( r.data.msg );
				}
			} );
		} );
	} );
	</script>
	<?php
}

/* ---------- Áttekintő oldal: hol hiányzik a szerződés? ---------- */
add_action( 'admin_menu', function () {
	add_menu_page( 'Dokumentumok', 'Dokumentumok', 'eterna_dokumentumok', 'eterna-dokumentumok', 'eterna_docs_page', 'dashicons-portfolio', 4 );
} );

function eterna_docs_page() {
	global $wpdb;
	$t        = eterna_docs_table();
	$only_mis = ! empty( $_GET['hianyzo'] ); // phpcs:ignore
	$args     = array(
		'post_type'      => ETERNA_PT,
		'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
		'posts_per_page' => 300,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( ! current_user_can( 'edit_others_ingatlanok' ) ) {
		$args['author'] = get_current_user_id();
	}
	$props  = get_posts( $args );
	$counts = array();
	if ( $props ) {
		$ids  = implode( ',', array_map( 'intval', wp_list_pluck( $props, 'ID' ) ) );
		$rows = $wpdb->get_results( "SELECT ingatlan_id, tipus, COUNT(*) n, MAX(feltoltve) last FROM $t WHERE ingatlan_id IN ($ids) GROUP BY ingatlan_id, tipus" ); // phpcs:ignore
		foreach ( $rows as $r ) {
			$counts[ $r->ingatlan_id ][ $r->tipus ] = $r;
		}
	}
	echo '<div class="wrap"><h1>Dokumentumok</h1>';
	if ( current_user_can( 'manage_options' ) && ! eterna_docs_dir_is_protected() ) {
		echo '<div class="notice notice-error"><p><strong>Figyelem:</strong> a tárhely nem tiltja a dokumentummappa közvetlen elérését (valószínűleg Nginx szerver). A fájlnevek véletlenszerűek, így kitalálni nem lehet őket, de a teljes védelemhez kérd meg a tárhelyszolgáltatót, hogy tiltsa le a <code>/wp-content/uploads/eterna-dokumentumok/</code> mappa elérését (Nginx: <code>location ^~ /wp-content/uploads/eterna-dokumentumok/ { deny all; }</code>).</p></div>';
	}
	echo '<p class="et-help">Áttekintés: melyik ingatlanhoz van meg a megbízási szerződés, hány megtekintés és nyilatkozat tartozik hozzá. A dokumentumokat az ingatlan szerkesztőjében, lent, a <em>Dokumentumok és megtekintések</em> dobozban töltheted fel.'
		. ( current_user_can( 'edit_others_ingatlanok' ) ? '' : ' Itt a saját ingatlanjaidat látod.' ) . '</p>';
	$base = admin_url( 'admin.php?page=eterna-dokumentumok' );
	echo '<p><a class="button' . ( $only_mis ? '' : ' button-primary' ) . '" href="' . esc_url( $base ) . '">Összes</a> <a class="button' . ( $only_mis ? ' button-primary' : '' ) . '" href="' . esc_url( add_query_arg( 'hianyzo', 1, $base ) ) . '">Csak ahol hiányzik a szerződés</a></p>';
	echo '<table class="widefat striped"><thead><tr><th>Ingatlan</th><th>Feltöltötte</th><th>Megbízási szerződés</th><th>Megtekintések</th><th>Nyilatkozatok</th><th>Egyéb dokumentumok</th><th></th></tr></thead><tbody>';
	$shown = 0;
	foreach ( $props as $p ) {
		$c  = isset( $counts[ $p->ID ] ) ? $counts[ $p->ID ] : array();
		$mb = isset( $c['megbizasi'] );
		if ( $only_mis && $mb ) {
			continue;
		}
		++$shown;
		$st    = eterna_get( $p->ID, 'statusz' );
		$views = function_exists( 'eterna_viewing_stats' ) ? eterna_viewing_stats( $p->ID ) : array( 'n' => 0, 'next' => '' );
		$other = 0;
		foreach ( array( 'tulajdoni', 'energetikai', 'egyeb' ) as $k ) {
			$other += isset( $c[ $k ] ) ? (int) $c[ $k ]->n : 0;
		}
		echo '<tr>';
		echo '<td><a href="' . esc_url( get_edit_post_link( $p->ID ) . '#eterna_docs' ) . '"><strong>' . esc_html( get_the_title( $p ) ) . '</strong></a><br><small>' . esc_html( eterna_ref( $p->ID ) . ' · ' . eterna_location( $p->ID ) . ( $st && 'aktiv' !== $st ? ' · ' . eterna_option_label( 'statusz', $st ) : '' ) ) . '</small></td>';
		echo '<td>' . esc_html( eterna_user_name( $p->post_author ) ) . '</td>';
		echo '<td>' . ( $mb ? '<span class="et-badge et-badge-ok">✓ ' . esc_html( mysql2date( 'Y.m.d.', $c['megbizasi']->last ) ) . '</span>' : '<span class="et-badge et-badge-miss">Hiányzik</span>' ) . '</td>';
		echo '<td>' . esc_html( $views['n'] ) . ( $views['next'] ? '<br><small>Következő: ' . esc_html( mysql2date( 'm.d. H:i', $views['next'] ) ) . '</small>' : '' ) . '</td>';
		echo '<td>' . esc_html( isset( $c['megtekintesi'] ) ? $c['megtekintesi']->n : 0 ) . '</td>';
		echo '<td>' . esc_html( $other ) . '</td>';
		echo '<td><a class="button" href="' . esc_url( get_edit_post_link( $p->ID ) . '#eterna_docs' ) . '">Megnyitás</a></td>';
		echo '</tr>';
	}
	if ( ! $shown ) {
		echo '<tr><td colspan="7">' . ( $only_mis ? 'Minden ingatlanhoz megvan a megbízási szerződés. 👍' : 'Még nincs ingatlan.' ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

/** Hány ingatlannál hiányzik a megbízási szerződés (a kezdőlaphoz). */
function eterna_docs_missing_count() {
	global $wpdb;
	$args = array( 'post_type' => ETERNA_PT, 'post_status' => array( 'publish', 'draft', 'pending' ), 'posts_per_page' => -1, 'fields' => 'ids' );
	if ( ! current_user_can( 'edit_others_ingatlanok' ) ) {
		$args['author'] = get_current_user_id();
	}
	$ids = get_posts( $args );
	if ( ! $ids ) {
		return 0;
	}
	$have = $wpdb->get_col( 'SELECT DISTINCT ingatlan_id FROM ' . eterna_docs_table() . " WHERE tipus = 'megbizasi' AND ingatlan_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')' ); // phpcs:ignore
	return count( array_diff( $ids, array_map( 'intval', $have ) ) );
}
