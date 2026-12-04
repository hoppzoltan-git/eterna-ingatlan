<?php
/**
 * „Weboldal beállításai”: minden fejléc-, lábléc- és gombszöveg, elérhetőség, logó és szín
 * egy egyszerű, magyar nyelvű admin oldalon (és a Testreszabásban is).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Csoportok. */
function eterna_theme_groups() {
	return array(
		'contact'  => array( 'Elérhetőségek', 'A weboldal tetején, alján és a Kapcsolat részeknél jelennek meg.' ),
		'header'   => array( 'Fejléc (az oldal teteje)', 'Logó, felső sáv és a jobb felső gomb.' ),
		'footer'   => array( 'Lábléc (az oldal alja)', 'Bemutatkozó szöveg, közösségi oldalak, szerzői jogi sor.' ),
		'property' => array( 'Ingatlan adatlap', 'Az egyes ingatlanok oldalán megjelenő feliratok.' ),
		'look'     => array( 'Színek', 'A weboldal fő színei.' ),
	);
}

/**
 * Mezők: kulcs => [csoport, felirat, alapérték, típus, súgó].
 * A „_en” végű mezők az angol nyelvű oldalra vonatkoznak.
 */
function eterna_theme_fields() {
	return array(
		'eterna_phone'         => array( 'contact', 'Telefonszám', '+36 (30) 734 6747', 'text', 'Így jelenik meg, pl. +36 (30) 123 4567' ),
		'eterna_email'         => array( 'contact', 'E-mail cím', 'eternaingatlan@gmail.com', 'text', '' ),
		'eterna_address'       => array( 'contact', 'Cím', '7630 Pécs, Mohácsi út 16.', 'text', '' ),
		'eterna_hours'         => array( 'contact', 'Nyitvatartás', 'H–V 8:00–20:00, egyeztetett időpontban', 'text', '' ),
		'eterna_hours_en'      => array( 'contact', 'Nyitvatartás angolul', 'Mon–Sun 8:00–20:00, by appointment', 'text', '' ),

		'custom_logo'          => array( 'header', 'Logó', 0, 'image', 'Fekvő (széles) logó a legjobb, átlátszó hátterű PNG vagy SVG.' ),
		'eterna_show_topbar'   => array( 'header', 'Felső sötét sáv (telefon, nyitvatartás, kedvencek, nyelv)', 1, 'checkbox', '' ),
		'eterna_show_favs'     => array( 'header', 'Kedvencek link a felső sávban', 1, 'checkbox', '' ),
		'eterna_show_lang'     => array( 'header', 'HU / EN nyelvváltó', 1, 'checkbox', 'Kapcsold ki, ha nem kell angol változat.' ),
		'eterna_cta_text'      => array( 'header', 'Jobb felső gomb felirata', 'Hívjon minket', 'text', 'Üresen hagyva a gomb nem jelenik meg.' ),
		'eterna_cta_text_en'   => array( 'header', 'Jobb felső gomb felirata angolul', 'Call us', 'text', '' ),
		'eterna_cta_link'      => array( 'header', 'Jobb felső gomb hivatkozása', '', 'text', 'Üresen hagyva a fenti telefonszámot hívja. Megadhatsz oldalt is, pl. /kapcsolat/' ),

		'eterna_about'         => array( 'footer', 'Rövid bemutatkozás', 'Gyors eladás, jó ár, biztonságos ügyintézés – Pécsen és környékén.', 'textarea', '' ),
		'eterna_about_en'      => array( 'footer', 'Rövid bemutatkozás angolul', 'Fast sale, good price, secure administration – in Pécs and the surrounding area.', 'textarea', '' ),
		'eterna_facebook'      => array( 'footer', 'Facebook oldal címe', '', 'url', 'Pl. https://facebook.com/eternaingatlan – üresen hagyva nem jelenik meg.' ),
		'eterna_instagram'     => array( 'footer', 'Instagram oldal címe', '', 'url', '' ),
		'eterna_youtube'       => array( 'footer', 'YouTube csatorna címe', '', 'url', '' ),
		'eterna_tiktok'        => array( 'footer', 'TikTok oldal címe', '', 'url', '' ),
		'eterna_show_towns'    => array( 'footer', '„Népszerű települések” oszlop', 1, 'checkbox', 'A feltöltött ingatlanok településeiből automatikusan készül.' ),
		'eterna_copyright'     => array( 'footer', 'Szerzői jogi sor', '', 'text', 'Üresen hagyva: © évszám + a weboldal neve.' ),

		'eterna_contact_title'    => array( 'property', 'Kapcsolat doboz címe', 'Érdekli az ingatlan?', 'text', '' ),
		'eterna_contact_title_en' => array( 'property', 'Kapcsolat doboz címe angolul', 'Interested?', 'text', '' ),
		'eterna_similar_title'    => array( 'property', 'Hasonló ingatlanok címe', 'Hasonló ingatlanok', 'text', '' ),
		'eterna_similar_title_en' => array( 'property', 'Hasonló ingatlanok címe angolul', 'Similar properties', 'text', '' ),
		'eterna_share_text'       => array( 'property', 'Küldés gomb felirata', 'Küldés', 'text', '' ),
		'eterna_share_text_en'    => array( 'property', 'Küldés gomb felirata angolul', 'Share', 'text', '' ),

		'eterna_color'         => array( 'look', 'Fő szín (gombok, kiemelések)', '#01b1d7', 'color', '' ),
		'eterna_color_dark'    => array( 'look', 'Sötét szín (felső sáv, lábléc, címek)', '#0b2a3a', 'color', '' ),
	);
}

/** Régi név, a sablonok ezt használják. */
function eterna_contact_fields() {
	return eterna_theme_fields();
}

/** Egy beállítás értéke. */
function eterna_opt( $key ) {
	$f = eterna_theme_fields();
	return get_theme_mod( $key, isset( $f[ $key ] ) ? $f[ $key ][2] : '' );
}

/** Szöveg az aktuális nyelven: angolul a „_en” párja, ha ki van töltve. */
function eterna_txt( $key ) {
	if ( 'en' === eterna_lang() ) {
		$en = eterna_opt( $key . '_en' );
		if ( '' !== (string) $en ) {
			return $en;
		}
	}
	return eterna_opt( $key );
}

/** Érték tisztítása típus szerint. */
function eterna_sanitize_field( $type, $v ) {
	switch ( $type ) {
		case 'checkbox':
			return $v ? 1 : 0;
		case 'url':
			return esc_url_raw( $v );
		case 'textarea':
			return sanitize_textarea_field( $v );
		case 'color':
			$c = sanitize_hex_color( $v );
			return $c ? $c : '';
		case 'image':
			return absint( $v );
		default:
			return sanitize_text_field( $v );
	}
}

/* ---------- Testreszabás (aki azt szokta meg) ---------- */
add_action( 'customize_register', function ( $wp_customize ) {
	foreach ( eterna_theme_groups() as $g => $info ) {
		if ( 'look' === $g ) {
			continue;
		}
		$wp_customize->add_section( 'eterna_' . $g, array( 'title' => $info[0], 'description' => $info[1], 'priority' => 25 ) );
	}
	foreach ( eterna_theme_fields() as $key => $f ) {
		if ( in_array( $f[3], array( 'image' ), true ) ) {
			continue; // A logó a „Webhely tulajdonságai” alatt van.
		}
		$section = 'look' === $f[0] ? 'colors' : 'eterna_' . $f[0];
		$type    = $f[3];
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $f[2],
				'sanitize_callback' => function ( $v ) use ( $type ) {
					return eterna_sanitize_field( $type, $v );
				},
			)
		);
		if ( 'color' === $type ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $key, array( 'label' => $f[1], 'section' => $section ) ) );
		} else {
			$wp_customize->add_control( $key, array( 'label' => $f[1], 'description' => $f[4], 'section' => $section, 'type' => 'url' === $type ? 'url' : $type ) );
		}
	}
} );

/* ---------- „Weboldal beállításai” admin oldal ---------- */
add_action( 'admin_menu', function () {
	add_menu_page( 'Weboldal beállításai', 'Weboldal beállításai', 'edit_theme_options', 'eterna-beallitasok', 'eterna_settings_page', 'dashicons-admin-appearance', 2 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_eterna-beallitasok' === $hook ) {
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
	}
} );

add_action( 'admin_post_eterna_save_settings', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( 'Ehhez nincs jogosultságod.' );
	}
	check_admin_referer( 'eterna_settings' );
	$in = isset( $_POST['et'] ) && is_array( $_POST['et'] ) ? wp_unslash( $_POST['et'] ) : array(); // phpcs:ignore
	foreach ( eterna_theme_fields() as $key => $f ) {
		$v = isset( $in[ $key ] ) ? $in[ $key ] : ( 'checkbox' === $f[3] ? 0 : '' );
		set_theme_mod( $key, eterna_sanitize_field( $f[3], $v ) );
	}
	if ( isset( $_POST['blogname'] ) ) {
		update_option( 'blogname', sanitize_text_field( wp_unslash( $_POST['blogname'] ) ) );
	}
	wp_safe_redirect( add_query_arg( 'saved', 1, admin_url( 'admin.php?page=eterna-beallitasok' ) ) );
	exit;
} );

function eterna_settings_page() {
	$groups = eterna_theme_groups();
	$fields = eterna_theme_fields();
	$front  = (int) get_option( 'page_on_front' );
	?>
	<div class="wrap et-settings">
		<h1>Weboldal beállításai</h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success is-dismissible"><p><strong>Elmentve.</strong> A változások már látszanak a weboldalon. <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank">Megnézem →</a></p></div>
		<?php endif; ?>
		<p class="et-help">Itt írhatod át a weboldal állandó részeit. Az oldalak szövegét (Főoldal, Bemutatkozás…) az <strong>Oldalak</strong> menüben, az ingatlanokat az <strong>Ingatlanok</strong> menüben szerkesztheted.</p>

		<div class="et-quick">
			<?php
			$quick = array(
				array( $front ? get_edit_post_link( $front ) : admin_url( 'edit.php?post_type=page' ), 'dashicons-admin-home', 'Főoldal szerkesztése' ),
				array( admin_url( 'edit.php?post_type=page' ), 'dashicons-admin-page', 'Oldalak (Bemutatkozás, Kapcsolat…)' ),
				array( admin_url( 'nav-menus.php' ), 'dashicons-menu', 'Menüpontok' ),
				array( admin_url( 'edit.php?post_type=ingatlan' ), 'dashicons-building', 'Ingatlanok' ),
				array( admin_url( 'edit-tags.php?taxonomy=et_cimke&post_type=ingatlan' ), 'dashicons-tag', 'Címkék (pl. CSOK Plusz)' ),
				array( admin_url( 'users.php' ), 'dashicons-groups', 'Munkatársak (felhasználók)' ),
				array( admin_url( 'customize.php?autofocus[control]=site_icon' ), 'dashicons-format-image', 'Böngészőfül ikon (favicon)' ),
			);
			foreach ( $quick as $q ) {
				echo '<a class="et-quick-btn" href="' . esc_url( $q[0] ) . '"><span class="dashicons ' . esc_attr( $q[1] ) . '"></span>' . esc_html( $q[2] ) . '</a>';
			}
			?>
		</div>

		<nav class="et-tabs">
			<?php foreach ( $groups as $g => $info ) : ?>
				<a href="#et-<?php echo esc_attr( $g ); ?>"><?php echo esc_html( $info[0] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'eterna_settings' ); ?>
			<input type="hidden" name="action" value="eterna_save_settings">
			<?php foreach ( $groups as $g => $info ) : ?>
				<div class="et-calls-box et-set-group" id="et-<?php echo esc_attr( $g ); ?>">
					<h2><?php echo esc_html( $info[0] ); ?></h2>
					<p class="et-help"><?php echo esc_html( $info[1] ); ?></p>
					<table class="form-table" role="presentation">
						<?php if ( 'header' === $g ) : ?>
							<tr><th><label for="blogname">A weboldal neve</label></th><td><input type="text" id="blogname" name="blogname" class="regular-text" value="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><p class="et-help">Logó hiányában ez jelenik meg, és ez látszik a böngésző fülén is.</p></td></tr>
						<?php endif; ?>
						<?php
						foreach ( $fields as $key => $f ) :
							if ( $f[0] !== $g ) {
								continue;
							}
							$val  = eterna_opt( $key );
							$name = 'et[' . $key . ']';
							?>
							<tr>
								<th><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f[1] ); ?></label></th>
								<td>
									<?php if ( 'checkbox' === $f[3] ) : ?>
										<label><input type="checkbox" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( (int) $val, 1 ); ?>> Megjelenik</label>
									<?php elseif ( 'textarea' === $f[3] ) : ?>
										<textarea id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="3" class="large-text"><?php echo esc_textarea( $val ); ?></textarea>
									<?php elseif ( 'image' === $f[3] ) : ?>
										<?php $src = $val ? wp_get_attachment_image_url( $val, 'medium' ) : ''; ?>
										<div class="et-logo-prev"><?php echo $src ? '<img src="' . esc_url( $src ) . '" alt="">' : '<em>Nincs logó – a weboldal neve jelenik meg.</em>'; ?></div>
										<input type="hidden" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $val ); ?>">
										<button type="button" class="button et-pick-logo">Logó kiválasztása</button>
										<button type="button" class="button-link et-del-logo"<?php echo $val ? '' : ' style="display:none"'; ?>>Logó törlése</button>
									<?php elseif ( 'color' === $f[3] ) : ?>
										<input type="text" class="et-color" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $val ); ?>" data-default-color="<?php echo esc_attr( $f[2] ); ?>">
									<?php else : ?>
										<input type="<?php echo 'url' === $f[3] ? 'url' : 'text'; ?>" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $val ); ?>" class="regular-text">
									<?php endif; ?>
									<?php if ( $f[4] ) : ?>
										<p class="et-help"><?php echo esc_html( $f[4] ); ?></p>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>
			<?php endforeach; ?>
			<div class="et-save-bar"><button class="button button-primary button-hero">Mentés</button></div>
		</form>
	</div>
	<style>
		.et-settings{max-width:1100px}
		.et-quick{display:flex;flex-wrap:wrap;gap:10px;margin:16px 0}
		.et-quick-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;background:#fff;border:1px solid #dcdcde;border-radius:8px;text-decoration:none;color:#0b2a3a;font-weight:600}
		.et-quick-btn:hover{border-color:#01b1d7;color:#0b2a3a}
		.et-quick-btn .dashicons{color:#01b1d7}
		.et-tabs{display:flex;flex-wrap:wrap;gap:6px;position:sticky;top:32px;background:#f0f0f1;padding:8px 0;z-index:5}
		.et-tabs a{padding:6px 12px;border-radius:999px;background:#fff;border:1px solid #dcdcde;text-decoration:none}
		.et-set-group{scroll-margin-top:90px}
		.et-logo-prev img{max-height:70px;max-width:260px;background:#f6f7f7;padding:6px;border-radius:6px;display:block;margin-bottom:8px}
		.et-save-bar{position:sticky;bottom:0;background:rgba(240,240,241,.95);padding:12px 0;z-index:5}
	</style>
	<script>
	jQuery( function ( $ ) {
		$( '.et-color' ).wpColorPicker();
		var frame;
		$( '.et-pick-logo' ).on( 'click', function ( e ) {
			e.preventDefault();
			var $td = $( this ).closest( 'td' );
			frame = wp.media( { title: 'Logó kiválasztása', button: { text: 'Ez legyen a logó' }, library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				$td.find( 'input[type=hidden]' ).val( a.id );
				$td.find( '.et-logo-prev' ).html( '<img src="' + ( a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url ) + '" alt="">' );
				$td.find( '.et-del-logo' ).show();
			} );
			frame.open();
		} );
		$( '.et-del-logo' ).on( 'click', function () {
			var $td = $( this ).closest( 'td' );
			$td.find( 'input[type=hidden]' ).val( '' );
			$td.find( '.et-logo-prev' ).html( '<em>Nincs logó – a weboldal neve jelenik meg.</em>' );
			$( this ).hide();
		} );
	} );
	</script>
	<?php
}
