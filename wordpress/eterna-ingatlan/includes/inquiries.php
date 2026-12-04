<?php
/**
 * Érdeklődések: az ingatlan adatlapján és a munkatárs oldalán lévő űrlap.
 * Az üzenet e-mailben megy a munkatársnak (és másolatban az irodának), és el is mentjük.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	$cap = 'eterna_erdeklodes';
	register_post_type(
		'et_erdeklodes',
		array(
			'labels'       => array(
				'name'          => 'Érdeklődések',
				'singular_name' => 'Érdeklődés',
				'menu_name'     => 'Érdeklődések',
				'all_items'     => 'Érdeklődések',
				'edit_item'     => 'Érdeklődés',
				'not_found'     => 'Még nem érkezett érdeklődés.',
				'search_items'  => 'Keresés',
			),
			'public'       => false,
			'show_ui'      => true,
			'menu_position' => 5,
			'menu_icon'    => 'dashicons-email-alt',
			'supports'     => array( 'title' ),
			'map_meta_cap' => false,
			'capabilities' => array(
				'edit_post'              => $cap,
				'read_post'              => $cap,
				'delete_post'            => $cap,
				'edit_posts'             => $cap,
				'edit_others_posts'      => $cap,
				'edit_published_posts'   => $cap,
				'delete_posts'           => $cap,
				'delete_others_posts'    => $cap,
				'delete_published_posts' => $cap,
				'read_private_posts'     => $cap,
				'publish_posts'          => 'do_not_allow',
				'create_posts'           => 'do_not_allow',
			),
		)
	);
} );

function eterna_inquiries_new_count() {
	$args = array(
		'post_type'      => 'et_erdeklodes',
		'post_status'    => 'private',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => '_et_uj', 'value' => '1' ) ), // phpcs:ignore
	);
	if ( ! current_user_can( 'manage_options' ) ) {
		$args['meta_query'][] = array( 'key' => '_et_agent', 'value' => get_current_user_id() );
	}
	$q = new WP_Query( $args );
	return (int) $q->found_posts;
}

/* Az ingatlanosok csak a nekik szóló érdeklődéseket látják. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'et_erdeklodes' === $q->get( 'post_type' ) && ! current_user_can( 'manage_options' ) ) {
		$q->set( 'meta_query', array( array( 'key' => '_et_agent', 'value' => get_current_user_id() ) ) );
	}
} );

add_filter( 'manage_et_erdeklodes_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox" />', 'title' => 'Ki érdeklődött?', 'et_tel' => 'Telefon', 'et_mail' => 'E-mail', 'et_ing' => 'Melyik ingatlan?', 'et_agent' => 'Kinek szól?', 'date' => 'Érkezett' );
} );
add_action( 'manage_et_erdeklodes_posts_custom_column', function ( $col, $id ) {
	switch ( $col ) {
		case 'et_tel':
			$t = get_post_meta( $id, '_et_telefon', true );
			echo $t ? '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $t ) ) . '">' . esc_html( $t ) . '</a>' : '–';
			break;
		case 'et_mail':
			$m = get_post_meta( $id, '_et_email', true );
			echo $m ? '<a href="mailto:' . esc_attr( $m ) . '">' . esc_html( $m ) . '</a>' : '–';
			break;
		case 'et_ing':
			$p = (int) get_post_meta( $id, '_et_ingatlan', true );
			echo $p ? '<a href="' . esc_url( get_permalink( $p ) ) . '" target="_blank">' . esc_html( get_the_title( $p ) ) . '</a>' : 'Általános érdeklődés';
			break;
		case 'et_agent':
			echo esc_html( eterna_user_name( (int) get_post_meta( $id, '_et_agent', true ) ) );
			break;
	}
	if ( 'title' !== $col && get_post_meta( $id, '_et_uj', true ) && 'et_tel' === $col ) {
		echo ' <span class="et-badge et-badge-kiemelt">Új</span>';
	}
}, 10, 2 );

add_filter( 'post_row_actions', function ( $a, $post ) {
	if ( 'et_erdeklodes' === $post->post_type ) {
		unset( $a['inline hide-if-no-js'] );
		if ( isset( $a['edit'] ) ) {
			$a['edit'] = str_replace( '>Szerkesztés<', '>Megnyitás<', $a['edit'] );
		}
	}
	return $a;
}, 10, 2 );

add_action( 'add_meta_boxes_et_erdeklodes', function ( $post ) {
	remove_meta_box( 'submitdiv', 'et_erdeklodes', 'side' );
	add_meta_box( 'et_inq', 'Az üzenet', 'eterna_inquiry_box', 'et_erdeklodes', 'normal', 'high' );
	delete_post_meta( $post->ID, '_et_uj' ); // Megnyitva = elolvasva.
} );

function eterna_inquiry_box( $post ) {
	$rows = array(
		'Név'      => get_the_title( $post ),
		'Telefon'  => get_post_meta( $post->ID, '_et_telefon', true ),
		'E-mail'   => get_post_meta( $post->ID, '_et_email', true ),
		'Érkezett' => get_the_date( 'Y.m.d. H:i', $post ),
	);
	echo '<table class="form-table">';
	foreach ( $rows as $k => $v ) {
		echo '<tr><th>' . esc_html( $k ) . '</th><td>' . esc_html( $v ) . '</td></tr>';
	}
	$p = (int) get_post_meta( $post->ID, '_et_ingatlan', true );
	if ( $p ) {
		echo '<tr><th>Ingatlan</th><td><a href="' . esc_url( get_permalink( $p ) ) . '" target="_blank">' . esc_html( get_the_title( $p ) ) . '</a> (' . esc_html( eterna_ref( $p ) ) . ')</td></tr>';
	}
	echo '<tr><th>Üzenet</th><td style="white-space:pre-line">' . esc_html( get_post_meta( $post->ID, '_et_uzenet', true ) ) . '</td></tr></table>';
	$tel = get_post_meta( $post->ID, '_et_telefon', true );
	if ( $tel && current_user_can( 'eterna_hivolista' ) ) {
		echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=eterna-hivolista&s=' . rawurlencode( $tel ) ) ) . '">Megnézem a hívólistában</a></p>';
	}
	echo '<p><a href="' . esc_url( admin_url( 'edit.php?post_type=et_erdeklodes' ) ) . '">← Vissza az érdeklődésekhez</a></p>';
}

/** Az űrlap HTML-je (a téma hívja meg). */
function eterna_inquiry_form( $property_id = 0, $agent_id = 0 ) {
	$sent = isset( $_GET['et_sent'] ) ? sanitize_key( $_GET['et_sent'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	ob_start();
	if ( 'ok' === $sent ) {
		echo '<div class="et-form-ok">' . esc_html( eterna_t( 'Köszönjük, üzenetét megkaptuk! Hamarosan keressük.', 'Thank you, we have received your message and will contact you soon.' ) ) . '</div>';
	} elseif ( 'err' === $sent ) {
		echo '<div class="et-form-err">' . esc_html( eterna_t( 'Kérjük, adja meg a nevét, és legalább egy elérhetőséget, valamint fogadja el az adatkezelési tájékoztatót.', 'Please enter your name, at least one contact detail and accept the privacy policy.' ) ) . '</div>';
	}
	$privacy = get_privacy_policy_url();
	$msg     = $property_id ? eterna_t( 'Érdekel ez az ingatlan (' . eterna_ref( $property_id ) . '). Kérem, keressenek!', 'I am interested in this property (' . eterna_ref( $property_id ) . '). Please contact me.' ) : '';
	?>
	<form class="et-inquiry" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="eterna_inquiry">
		<input type="hidden" name="ingatlan" value="<?php echo esc_attr( $property_id ); ?>">
		<input type="hidden" name="agent" value="<?php echo esc_attr( $agent_id ); ?>">
		<input type="hidden" name="lang" value="<?php echo esc_attr( eterna_lang() ); ?>">
		<?php wp_nonce_field( 'eterna_inquiry', 'et_n' ); ?>
		<p class="et-hp" aria-hidden="true"><label>Web <input type="text" name="weboldal" tabindex="-1" autocomplete="off"></label></p>
		<p><label><?php eterna_e( 'Név', 'Name' ); ?> *<input type="text" name="nev" required autocomplete="name"></label></p>
		<p><label><?php eterna_e( 'Telefonszám', 'Phone' ); ?><input type="tel" name="telefon" autocomplete="tel"></label></p>
		<p><label><?php eterna_e( 'E-mail cím', 'E-mail' ); ?><input type="email" name="email" autocomplete="email"></label></p>
		<p><label><?php eterna_e( 'Üzenet', 'Message' ); ?><textarea name="uzenet" rows="4"><?php echo esc_textarea( $msg ); ?></textarea></label></p>
		<p class="et-consent"><label><input type="checkbox" name="gdpr" value="1" required>
			<?php
			if ( $privacy ) {
				/* translators: link */
				echo wp_kses_post( eterna_t( 'Elfogadom az <a href="' . esc_url( $privacy ) . '" target="_blank">adatkezelési tájékoztatót</a>.', 'I accept the <a href="' . esc_url( $privacy ) . '" target="_blank">privacy policy</a>.' ) );
			} else {
				eterna_e( 'Hozzájárulok, hogy adataimat a kapcsolatfelvétel céljából kezeljék.', 'I agree that my data may be processed in order to contact me.' );
			}
			?>
		</label></p>
		<p><button type="submit" class="et-btn et-btn-primary et-btn-block"><?php eterna_e( 'Üzenet küldése', 'Send message' ); ?></button></p>
	</form>
	<?php
	return ob_get_clean();
}

function eterna_handle_inquiry() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( 'et_sent', $back );
	if ( ! isset( $_POST['et_n'] ) || ! wp_verify_nonce( sanitize_key( $_POST['et_n'] ), 'eterna_inquiry' ) || ! empty( $_POST['weboldal'] ) ) {
		wp_safe_redirect( add_query_arg( 'et_sent', 'err', $back ) . '#kapcsolat' );
		exit;
	}
	$nev   = isset( $_POST['nev'] ) ? sanitize_text_field( wp_unslash( $_POST['nev'] ) ) : '';
	$tel   = isset( $_POST['telefon'] ) ? sanitize_text_field( wp_unslash( $_POST['telefon'] ) ) : '';
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$uz    = isset( $_POST['uzenet'] ) ? sanitize_textarea_field( wp_unslash( $_POST['uzenet'] ) ) : '';
	$pid   = isset( $_POST['ingatlan'] ) ? absint( $_POST['ingatlan'] ) : 0;
	$aid   = isset( $_POST['agent'] ) ? absint( $_POST['agent'] ) : 0;
	if ( ! $nev || ( ! $tel && ! $email ) || empty( $_POST['gdpr'] ) ) {
		wp_safe_redirect( add_query_arg( 'et_sent', 'err', $back ) . '#kapcsolat' );
		exit;
	}
	if ( $pid && ETERNA_PT === get_post_type( $pid ) ) {
		$aid = (int) get_post_field( 'post_author', $pid );
	} else {
		$pid = 0;
		if ( $aid && ! user_can( $aid, 'edit_ingatlanok' ) ) {
			$aid = 0;
		}
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'et_erdeklodes',
			'post_status' => 'private',
			'post_title'  => $nev,
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_et_telefon', $tel );
		update_post_meta( $id, '_et_email', $email );
		update_post_meta( $id, '_et_uzenet', $uz );
		update_post_meta( $id, '_et_ingatlan', $pid );
		update_post_meta( $id, '_et_agent', $aid );
		update_post_meta( $id, '_et_uj', '1' );
	}

	// E-mail a munkatársnak + az irodának.
	$to = array( get_option( 'admin_email' ) );
	if ( $aid && ( $u = get_userdata( $aid ) ) ) {
		$to[] = $u->user_email;
	}
	$subject = 'Új érdeklődés' . ( $pid ? ': ' . get_the_title( $pid ) . ' (' . eterna_ref( $pid ) . ')' : '' );
	$body    = "Új érdeklődés érkezett a weboldalról.\n\nNév: $nev\nTelefon: $tel\nE-mail: $email\n";
	if ( $pid ) {
		$body .= 'Ingatlan: ' . get_the_title( $pid ) . ' – ' . get_permalink( $pid ) . "\n";
	}
	$body   .= "\nÜzenet:\n$uz\n\nAz összes érdeklődés: " . admin_url( 'edit.php?post_type=et_erdeklodes' );
	$headers = $email ? array( 'Reply-To: ' . $nev . ' <' . $email . '>' ) : array();
	wp_mail( array_unique( $to ), $subject, $body, $headers );

	wp_safe_redirect( add_query_arg( 'et_sent', 'ok', $back ) . '#kapcsolat' );
	exit;
}
add_action( 'admin_post_eterna_inquiry', 'eterna_handle_inquiry' );
add_action( 'admin_post_nopriv_eterna_inquiry', 'eterna_handle_inquiry' );

/* Számláló a menüben. */
add_action( 'admin_menu', function () {
	if ( ! current_user_can( 'eterna_erdeklodes' ) ) {
		return;
	}
	global $menu;
	$n = eterna_inquiries_new_count();
	if ( ! $n ) {
		return;
	}
	foreach ( $menu as $i => $item ) {
		if ( 'edit.php?post_type=et_erdeklodes' === $item[2] ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod">' . $n . '</span>'; // phpcs:ignore
		}
	}
}, 99 );
