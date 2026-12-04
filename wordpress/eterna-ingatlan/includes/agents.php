<?php
/**
 * Munkatársak (ügynökök): fotó, telefonszám, bemutatkozás a felhasználói profilban.
 * Saját adatlapjuk a weboldalon: /munkatars/felhasznalonev/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'eterna_agents_rewrite' );
function eterna_agents_rewrite() {
	global $wp_rewrite;
	$wp_rewrite->author_base = 'munkatars';
}

/** Profilmezők. */
function eterna_agent_fields() {
	return array(
		'et_telefon'   => array( 'Telefonszám', 'Ez jelenik meg a weboldalon, pl. +36 30 123 4567' ),
		'et_beosztas'  => array( 'Beosztás', 'Pl. Ingatlanértékesítő, Irodavezető' ),
		'et_bemutatkozas' => array( 'Bemutatkozás (magyarul)', 'Pár mondat magadról – ez az adatlapodon jelenik meg.' ),
		'et_bemutatkozas_en' => array( 'Bemutatkozás (angolul)', 'Nem kötelező.' ),
		'et_nyelvek'   => array( 'Beszélt nyelvek', 'Pl. magyar, angol, német' ),
	);
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) ) {
		wp_enqueue_media();
	}
} );

add_action( 'show_user_profile', 'eterna_agent_profile_box', 1 );
add_action( 'edit_user_profile', 'eterna_agent_profile_box', 1 );
function eterna_agent_profile_box( $user ) {
	if ( ! user_can( $user, 'edit_ingatlanok' ) ) {
		return;
	}
	wp_nonce_field( 'eterna_agent', 'eterna_agent_nonce' );
	$photo = (int) get_user_meta( $user->ID, 'et_foto', true );
	$src   = $photo ? wp_get_attachment_image_url( $photo, 'medium' ) : '';
	echo '<div class="et-calls-box" style="max-width:820px"><h2 style="margin-top:0">Adatlapom a weboldalon</h2>';
	echo '<p class="et-help" style="margin-top:0">Ezek az adatok a „Munkatársaink” oldalon és az ingatlanjaid adatlapján jelennek meg. A neved a lenti „Név” részben állítható (Keresztnév, Vezetéknév, Nyilvános név).</p>';
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th>Fotó</th><td><div id="et-agent-photo" style="margin-bottom:8px">' . ( $src ? '<img src="' . esc_url( $src ) . '" style="width:140px;height:140px;object-fit:cover;border-radius:50%">' : '' ) . '</div>';
	echo '<input type="hidden" name="et_foto" id="et_foto" value="' . esc_attr( $photo ) . '">';
	echo '<button type="button" class="button" id="et-agent-photo-btn">Fotó kiválasztása</button> ';
	echo '<button type="button" class="button-link" id="et-agent-photo-del"' . ( $photo ? '' : ' style="display:none"' ) . '>Fotó törlése</button>';
	echo '<p class="et-help">Négyzetes, világos hátterű portré a legszebb.</p></td></tr>';
	foreach ( eterna_agent_fields() as $key => $f ) {
		$val = get_user_meta( $user->ID, $key, true );
		echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
		if ( false !== strpos( $key, 'bemutatkozas' ) ) {
			echo '<textarea name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" rows="4" class="large-text">' . esc_textarea( $val ) . '</textarea>';
		} else {
			echo '<input type="text" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" class="regular-text">';
		}
		echo '<p class="et-help">' . esc_html( $f[1] ) . '</p></td></tr>';
	}
	if ( current_user_can( 'manage_options' ) ) {
		$show  = get_user_meta( $user->ID, 'et_lathato', true );
		$order = get_user_meta( $user->ID, 'et_sorrend', true );
		echo '<tr><th>Munkatársaink oldal</th><td><label><input type="checkbox" name="et_lathato" value="1"' . checked( $show, '1', false ) . '> Megjelenik a „Munkatársaink” oldalon</label>';
		echo '<p><label>Sorrend: <input type="number" name="et_sorrend" value="' . esc_attr( $order ) . '" style="width:80px"></label> <span class="et-help">(kisebb szám = előrébb)</span></p></td></tr>';
	}
	echo '</table></div>';
	?>
	<script>
	jQuery( function ( $ ) {
		var frame;
		$( '#et-agent-photo-btn' ).on( 'click', function ( e ) {
			e.preventDefault();
			frame = frame || wp.media( { title: 'Fotó kiválasztása', button: { text: 'Ez lesz a fotóm' }, library: { type: 'image' }, multiple: false } );
			frame.off( 'select' ).on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				var url = ( a.sizes && a.sizes.medium ) ? a.sizes.medium.url : a.url;
				$( '#et_foto' ).val( a.id );
				$( '#et-agent-photo' ).html( '<img src="' + url + '" style="width:140px;height:140px;object-fit:cover;border-radius:50%">' );
				$( '#et-agent-photo-del' ).show();
			} );
			frame.open();
		} );
		$( '#et-agent-photo-del' ).on( 'click', function () {
			$( '#et_foto' ).val( '' );
			$( '#et-agent-photo' ).empty();
			$( this ).hide();
		} );
	} );
	</script>
	<?php
}

add_action( 'personal_options_update', 'eterna_agent_profile_save' );
add_action( 'edit_user_profile_update', 'eterna_agent_profile_save' );
function eterna_agent_profile_save( $user_id ) {
	if ( ! isset( $_POST['eterna_agent_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['eterna_agent_nonce'] ), 'eterna_agent' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}
	update_user_meta( $user_id, 'et_foto', isset( $_POST['et_foto'] ) ? absint( $_POST['et_foto'] ) : 0 );
	foreach ( array_keys( eterna_agent_fields() ) as $key ) {
		$val = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$val = false !== strpos( $key, 'bemutatkozas' ) ? sanitize_textarea_field( $val ) : sanitize_text_field( $val );
		update_user_meta( $user_id, $key, $val );
	}
	if ( current_user_can( 'manage_options' ) ) {
		update_user_meta( $user_id, 'et_lathato', empty( $_POST['et_lathato'] ) ? '' : '1' );
		update_user_meta( $user_id, 'et_sorrend', isset( $_POST['et_sorrend'] ) ? intval( $_POST['et_sorrend'] ) : 0 );
	}
}

/* Új ingatlanos felhasználó alapból megjelenik a csapatoldalon. */
add_action( 'user_register', function ( $user_id ) {
	if ( user_can( $user_id, 'edit_ingatlanok' ) && '' === get_user_meta( $user_id, 'et_lathato', true ) ) {
		update_user_meta( $user_id, 'et_lathato', '1' );
	}
} );

/** A weboldalon megjelenő munkatársak. */
function eterna_agents() {
	$users = get_users(
		array(
			'role__in'   => array( 'ingatlanos', 'administrator', 'editor' ),
			'meta_key'   => 'et_lathato', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	usort( $users, function ( $a, $b ) {
		$sa = (int) get_user_meta( $a->ID, 'et_sorrend', true );
		$sb = (int) get_user_meta( $b->ID, 'et_sorrend', true );
		return $sa === $sb ? strcmp( $a->display_name, $b->display_name ) : $sa - $sb;
	} );
	return $users;
}

/** Munkatárs fotójának URL-je (vagy üres). */
function eterna_agent_photo( $user_id, $size = 'medium' ) {
	$photo = (int) get_user_meta( $user_id, 'et_foto', true );
	return $photo ? wp_get_attachment_image_url( $photo, $size ) : '';
}

/** Munkatárs adatai egy tömbben. */
function eterna_agent_data( $user_id ) {
	$u = get_userdata( $user_id );
	if ( ! $u ) {
		return null;
	}
	$bio = get_user_meta( $user_id, 'en' === eterna_lang() ? 'et_bemutatkozas_en' : 'et_bemutatkozas', true );
	if ( ! $bio ) {
		$bio = get_user_meta( $user_id, 'et_bemutatkozas', true );
	}
	$name = trim( $u->last_name . ' ' . $u->first_name );
	return array(
		'id'      => $user_id,
		'name'    => $name ? $name : $u->display_name,
		'phone'   => get_user_meta( $user_id, 'et_telefon', true ),
		'email'   => $u->user_email,
		'title'   => get_user_meta( $user_id, 'et_beosztas', true ),
		'bio'     => $bio,
		'langs'   => get_user_meta( $user_id, 'et_nyelvek', true ),
		'photo'   => eterna_agent_photo( $user_id ),
		'url'     => get_author_posts_url( $user_id ),
	);
}
