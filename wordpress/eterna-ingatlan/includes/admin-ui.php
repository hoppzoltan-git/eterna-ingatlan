<?php
/**
 * Az ingatlan-űrlap: fényképek, adatok, térkép. Kezdőlap (vezérlőpult) gombokkal.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Szkriptek és stílusok az adminban. */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	wp_enqueue_style( 'eterna-admin', ETERNA_URL . 'assets/admin.css', array(), ETERNA_VERSION );
	$screen = get_current_screen();
	if ( $screen && ETERNA_PT === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
		wp_enqueue_style( 'leaflet', ETERNA_URL . 'assets/leaflet/leaflet.css', array(), '1.9.4' );
		wp_enqueue_script( 'leaflet', ETERNA_URL . 'assets/leaflet/leaflet.js', array(), '1.9.4', true );
		wp_enqueue_script( 'eterna-admin', ETERNA_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable', 'leaflet' ), ETERNA_VERSION, true );
	}
} );

/* A felesleges dobozok eltávolítása az ingatlan-űrlapról. */
add_action( 'add_meta_boxes_' . ETERNA_PT, function () {
	remove_meta_box( 'slugdiv', ETERNA_PT, 'normal' );
	remove_meta_box( 'postimagediv', ETERNA_PT, 'side' );
	remove_meta_box( 'authordiv', ETERNA_PT, 'normal' );
	if ( current_user_can( 'edit_others_ingatlanok' ) ) {
		add_meta_box( 'eterna_author', 'Kinek a hirdetése?', 'eterna_author_box', ETERNA_PT, 'side', 'default' );
	}
	add_meta_box( 'eterna_photos', 'Fényképek', 'eterna_photos_box', ETERNA_PT, 'eterna_top', 'high' );
	add_meta_box( 'eterna_data', 'Az ingatlan adatai', 'eterna_data_box', ETERNA_PT, 'eterna_top', 'default' );
}, 20 );

/* A mi dobozaink közvetlenül a cím alatt, a leírás előtt jelennek meg. */
add_action( 'edit_form_after_title', function ( $post ) {
	if ( ETERNA_PT !== $post->post_type ) {
		return;
	}
	do_meta_boxes( get_current_screen(), 'eterna_top', $post );
	echo '<h2 class="et-desc-title">5. Leírás (magyarul)</h2><p class="et-help">Írd le röviden, mitől jó ez az ingatlan: elhelyezkedés, elrendezés, környék, közlekedés. Bekezdésekre bontva könnyebben olvasható.</p>';
} );

add_filter( 'enter_title_here', function ( $text, $post ) {
	return ETERNA_PT === $post->post_type ? 'Hirdetés címe, pl. Felújított 2 szobás lakás a belvárosban' : $text;
}, 10, 2 );

function eterna_author_box( $post ) {
	echo '<p class="et-help" style="margin-top:0">Ő jelenik meg kapcsolattartóként az ingatlan adatlapján.</p>';
	wp_dropdown_users(
		array(
			'name'     => 'post_author_override',
			'selected' => $post->post_author ? $post->post_author : get_current_user_id(),
			'role__in' => array( 'administrator', 'editor', 'ingatlanos' ),
		)
	);
}

function eterna_photos_box( $post ) {
	wp_nonce_field( 'eterna_save', 'eterna_nonce' );
	$ids = array_filter( array_map( 'absint', explode( ',', (string) eterna_get( $post->ID, 'galeria' ) ) ) );
	if ( ! $ids && has_post_thumbnail( $post ) ) {
		$ids = array( get_post_thumbnail_id( $post ) );
	}
	echo '<p class="et-help">Kattints a <strong>Fényképek hozzáadása</strong> gombra, és húzd be a képeket (egyszerre többet is kijelölhetsz). '
		. 'A képek sorrendjét egérrel áthúzva módosíthatod. <strong>Az első kép lesz a borítókép.</strong></p>';
	echo '<input type="hidden" id="et_galeria" name="et_galeria" value="' . esc_attr( implode( ',', $ids ) ) . '">';
	echo '<ul id="et-gallery" class="et-gallery">';
	foreach ( $ids as $id ) {
		$src = wp_get_attachment_image_url( $id, 'thumbnail' );
		if ( $src ) {
			echo '<li data-id="' . esc_attr( $id ) . '"><img src="' . esc_url( $src ) . '" alt=""><button type="button" class="et-remove" title="Kép törlése">×</button></li>';
		}
	}
	echo '</ul>';
	echo '<p><button type="button" class="button button-primary button-hero" id="et-add-photos"><span class="dashicons dashicons-camera" style="margin:10px 6px 0 0"></span>Fényképek hozzáadása</button></p>';
}

function eterna_data_box( $post ) {
	$fields = eterna_fields();
	$groups = eterna_field_groups();
	$towns  = eterna_used_towns();

	foreach ( $groups as $gkey => $gtitle ) {
		echo '<div class="et-group et-group-' . esc_attr( $gkey ) . '"><h3>' . esc_html( $gtitle ) . '</h3><div class="et-grid">';
		foreach ( $fields as $key => $f ) {
			if ( $f['group'] !== $gkey ) {
				continue;
			}
			$val = get_post_meta( $post->ID, '_et_' . $key, true );
			if ( '' === $val && isset( $f['default'] ) && 'auto-draft' === $post->post_status ) {
				$val = $f['default'];
			}
			if ( 'cim_lathato' === $key && 'auto-draft' === $post->post_status ) {
				$val = '';
			}
			$id   = 'et_' . $key;
			$name = 'et[' . $key . ']';
			$req  = ! empty( $f['required'] ) ? ' <span class="et-req" title="Kötelező">*</span>' : '';

			if ( 'hidden' === $f['type'] ) {
				echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
				continue;
			}

			$wide = in_array( $f['type'], array( 'textarea' ), true ) || in_array( $key, array( 'cim', 'cim_en' ), true );
			echo '<div class="et-field et-field-' . esc_attr( $key ) . ( $wide ? ' et-wide' : '' ) . ' et-type-' . esc_attr( $f['type'] ) . '">';

			if ( 'checkbox' === $f['type'] ) {
				echo '<label class="et-check"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( $val, '1', false ) . '> ' . esc_html( $f['label'] ) . '</label>';
			} else {
				echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . $req . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput
				if ( 'select' === $f['type'] ) {
					echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">– válassz –</option>';
					foreach ( eterna_options( $key ) as $k => $l ) {
						echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $val, (string) $k, false ) . '>' . esc_html( $l[0] ) . '</option>';
					}
					echo '</select>';
				} elseif ( 'textarea' === $f['type'] ) {
					echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="6">' . esc_textarea( $val ) . '</textarea>';
				} elseif ( 'number' === $f['type'] ) {
					$display = ( 'ar' === $key && '' !== $val ) ? eterna_num( $val ) : $val;
					echo '<input type="text" inputmode="numeric" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $display ) . '"' . ( 'ar' === $key ? ' class="et-price"' : '' ) . '>';
					if ( 'ar' === $key ) {
						echo '<span class="et-price-preview"></span>';
					}
				} else {
					$list = ( 'telepules' === $key ) ? ' list="et-towns" autocomplete="off"' : '';
					echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '"' . $list . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
			}
			if ( ! empty( $f['help'] ) ) {
				echo '<p class="et-help">' . esc_html( $f['help'] ) . '</p>';
			}
			echo '</div>';
		}
		if ( 'alap' === $gkey && function_exists( 'eterna_tag_picker' ) ) {
			eterna_tag_picker( $post );
		}
		echo '</div>';

		if ( 'hely' === $gkey ) {
			echo '<div class="et-map-wrap"><p class="et-help"><strong>Térkép:</strong> kattints a <em>Megkeresem a térképen</em> gombra – a megadott cím alapján odaugrik. '
				. 'Ha nem pontos, kattints a térképen a jó helyre, vagy húzd el a jelölőt.</p>'
				. '<p><button type="button" class="button button-secondary" id="et-geocode"><span class="dashicons dashicons-location" style="margin-top:4px"></span> Megkeresem a térképen</button> '
				. '<span id="et-geocode-msg" class="et-help"></span></p><div id="et-map"></div></div>';
		}
		echo '</div>';
	}

	echo '<datalist id="et-towns">';
	foreach ( $towns as $t ) {
		echo '<option value="' . esc_attr( $t ) . '">';
	}
	echo '</datalist>';
	echo '<p class="et-help et-bottom-help">A <span class="et-req">*</span>-gal jelölt mezők kötelezők. Ha kész vagy, kattints jobb oldalt fent a kék <strong>Közzététel</strong> gombra. Ha még dolgozol rajta, a <strong>Piszkozat mentése</strong> gombbal elmentheted úgy, hogy még ne látsszon a weboldalon.</p>';
}

/* Ha az admin másik munkatársat ad meg, az legyen a szerző. */
add_filter( 'wp_insert_post_data', function ( $data, $postarr ) {
	if ( ETERNA_PT === $data['post_type'] && isset( $_POST['post_author_override'] ) && current_user_can( 'edit_others_ingatlanok' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$data['post_author'] = absint( $_POST['post_author_override'] ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	return $data;
}, 10, 2 );

/* ---------- Kezdőlap (vezérlőpult) ---------- */

add_action( 'wp_dashboard_setup', function () {
	if ( ! current_user_can( 'edit_ingatlanok' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		global $wp_meta_boxes;
		$wp_meta_boxes['dashboard'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	}
	wp_add_dashboard_widget( 'eterna_welcome', 'Mit szeretnél csinálni?', 'eterna_dashboard_widget' );
	// Legyen legfelül.
	global $wp_meta_boxes;
	$w = $wp_meta_boxes['dashboard']['normal']['core']['eterna_welcome'];
	unset( $wp_meta_boxes['dashboard']['normal']['core']['eterna_welcome'] );
	$wp_meta_boxes['dashboard']['normal']['high']['eterna_welcome'] = $w; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
} );

function eterna_dashboard_widget() {
	$user  = wp_get_current_user();
	$count = function ( $args ) {
		$q = new WP_Query( array_merge( array( 'post_type' => ETERNA_PT, 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'publish' ), $args ) );
		return (int) $q->found_posts;
	};
	$active = $count( array() );
	$mine   = $count( array( 'author' => $user->ID, 'post_status' => array( 'publish', 'draft', 'pending' ) ) );
	$drafts = $count( array( 'author' => $user->ID, 'post_status' => 'draft' ) );
	$calls  = function_exists( 'eterna_calls_due_count' ) ? eterna_calls_due_count() : 0;
	$inq    = function_exists( 'eterna_inquiries_new_count' ) ? eterna_inquiries_new_count() : 0;

	echo '<div class="et-dash">';
	echo '<p class="et-dash-hello">Szia, ' . esc_html( $user->first_name ? $user->first_name : $user->display_name ) . '! 👋</p>';
	echo '<div class="et-dash-buttons">';
	$btn = function ( $url, $icon, $title, $sub, $primary = false ) {
		echo '<a class="et-dash-btn' . ( $primary ? ' et-primary' : '' ) . '" href="' . esc_url( $url ) . '"><span class="dashicons ' . esc_attr( $icon ) . '"></span><strong>' . esc_html( $title ) . '</strong><small>' . esc_html( $sub ) . '</small></a>';
	};
	$btn( admin_url( 'post-new.php?post_type=' . ETERNA_PT ), 'dashicons-plus-alt', 'Új ingatlan feltöltése', 'Fotók, adatok, leírás', true );
	$btn( admin_url( 'edit.php?post_type=' . ETERNA_PT . '&author=' . $user->ID ), 'dashicons-admin-home', 'Saját ingatlanjaim', $mine . ' db' . ( $drafts ? ', ebből ' . $drafts . ' piszkozat' : '' ) );
	$btn( admin_url( 'edit.php?post_type=' . ETERNA_PT ), 'dashicons-building', 'Összes ingatlan', $active . ' db látszik a weboldalon' );
	if ( current_user_can( 'eterna_hivolista' ) ) {
		$btn( admin_url( 'admin.php?page=eterna-hivolista' ), 'dashicons-phone', 'Hívólista', $calls ? $calls . ' visszahívás mára' : 'Telefonszám keresése, rögzítése' );
	}
	if ( current_user_can( 'eterna_naptar' ) && function_exists( 'eterna_viewings_today_count' ) ) {
		$today = eterna_viewings_today_count( current_user_can( 'edit_others_ingatlanok' ) ? 0 : $user->ID );
		$btn( admin_url( 'admin.php?page=eterna-naptar' ), 'dashicons-calendar-alt', 'Megtekintések', $today ? $today . ' megtekintés ma' : 'Közös naptár' );
	}
	if ( current_user_can( 'eterna_dokumentumok' ) && function_exists( 'eterna_docs_missing_count' ) ) {
		$miss = eterna_docs_missing_count();
		$btn( admin_url( 'admin.php?page=eterna-dokumentumok' . ( $miss ? '&hianyzo=1' : '' ) ), 'dashicons-portfolio', 'Dokumentumok', $miss ? $miss . ' ingatlannál hiányzik a szerződés' : 'Minden szerződés megvan' );
	}
	$btn( admin_url( 'edit.php?post_type=et_erdeklodes' ), 'dashicons-email-alt', 'Érdeklődések', $inq ? $inq . ' új üzenet' : 'Weboldalról érkezett üzenetek' );
	if ( current_user_can( 'eterna_statisztika' ) ) {
		$btn( admin_url( 'admin.php?page=eterna-statisztika' ), 'dashicons-chart-bar', 'Statisztika', 'Ki mennyit hívott' );
	}
	$btn( admin_url( 'profile.php' ), 'dashicons-id', 'Saját adatlapom', 'Fotó, telefonszám, bemutatkozás' );
	if ( current_user_can( 'edit_theme_options' ) && function_exists( 'eterna_theme_fields' ) ) {
		$btn( admin_url( 'admin.php?page=eterna-beallitasok' ), 'dashicons-admin-appearance', 'Weboldal beállításai', 'Telefon, logó, fejléc, lábléc, színek' );
		$btn( admin_url( 'edit.php?post_type=page' ), 'dashicons-admin-page', 'Oldalak szerkesztése', 'Főoldal, Bemutatkozás, Kapcsolat…' );
	}
	$btn( home_url( '/' ), 'dashicons-external', 'Weboldal megnyitása', 'Így látják a látogatók' );
	echo '</div></div>';
}

/* Belépés után mindenki a kezdőlapra érkezzen. */
add_filter( 'login_redirect', function ( $redirect, $requested, $user ) {
	if ( $user instanceof WP_User && in_array( 'ingatlanos', (array) $user->roles, true ) ) {
		return admin_url( 'index.php' );
	}
	return $redirect;
}, 10, 3 );
