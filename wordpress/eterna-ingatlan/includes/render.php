<?php
/**
 * Megjelenítő függvények: ingatlankártya, kereső, térkép, munkatárs-kártya, kedvencek.
 * A téma és a blokkok is ezeket használják.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	$min  = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && file_exists( ETERNA_DIR . 'assets/dist/front.min.js' );
	$file = $min ? 'assets/dist/front.min.js' : 'assets/front.js';
	wp_enqueue_script( 'eterna-front', ETERNA_URL . $file, array(), ETERNA_VERSION . '-' . filemtime( ETERNA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script(
		'eterna-front',
		'ETERNA',
		array(
			'rest'    => esc_url_raw( rest_url( 'eterna/v1/' ) ),
			'lang'    => eterna_lang(),
			// A térkép-könyvtár csak akkor töltődik be, ha az oldalon tényleg van térkép.
			'leaflet' => array(
				'js'  => ETERNA_URL . 'assets/leaflet/leaflet.js?ver=1.9.4',
				'css' => ETERNA_URL . 'assets/leaflet/leaflet.css?ver=1.9.4',
			),
			'i18n'    => array(
				'empty'   => eterna_t( 'Még nincs kedvenc ingatlanod. Az ingatlanok szív ikonjára kattintva gyűjtheted őket.', 'You have no favourites yet. Click the heart icon on a property to save it.' ),
				'add'     => eterna_t( 'Kedvencekhez adás', 'Add to favourites' ),
				'remove'  => eterna_t( 'Eltávolítás a kedvencekből', 'Remove from favourites' ),
				'details' => eterna_t( 'Részletek', 'Details' ),
				'copied'  => eterna_t( 'Link kimásolva!', 'Link copied!' ),
				'msgr'    => eterna_t( 'A link ki van másolva – illeszd be a Messenger-beszélgetésbe.', 'The link is copied – paste it into the Messenger chat.' ),
			),
		)
	);
} );

/** Szív gomb (kedvencek). */
function eterna_fav_button( $id, $class = '' ) {
	return '<button type="button" class="et-fav ' . esc_attr( $class ) . '" data-id="' . esc_attr( $id ) . '" aria-label="' . esc_attr( eterna_t( 'Kedvencekhez adás', 'Add to favourites' ) ) . '" title="' . esc_attr( eterna_t( 'Kedvencekhez adás', 'Add to favourites' ) ) . '">'
		. '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M12 21s-7.5-4.6-10-9.3C.4 8.4 2.3 4.5 6 4.1c2.1-.2 3.9.9 6 3.1 2.1-2.2 3.9-3.3 6-3.1 3.7.4 5.6 4.3 4 7.6C19.5 16.4 12 21 12 21z"/></svg></button>';
}

/** Rövid tények (m², szoba, telek). */
function eterna_facts( $id ) {
	$facts = array();
	if ( eterna_get( $id, 'alapterulet' ) ) {
		$facts[] = array( 'area', eterna_num( eterna_get( $id, 'alapterulet' ) ) . ' m²' );
	}
	$sz  = eterna_get( $id, 'szobak' );
	$fsz = eterna_get( $id, 'felszobak' );
	if ( $sz ) {
		$txt     = $sz . ( $fsz ? ' + ' . $fsz . ' ' . eterna_t( 'fél', 'half' ) : '' ) . ' ' . eterna_t( 'szoba', 'rooms' );
		$facts[] = array( 'rooms', $txt );
	}
	if ( eterna_get( $id, 'telek' ) ) {
		$facts[] = array( 'plot', eterna_num( eterna_get( $id, 'telek' ) ) . ' m² ' . eterna_t( 'telek', 'plot' ) );
	}
	return $facts;
}

/** Ingatlankártya a listákhoz. */
function eterna_card( $id ) {
	$imgs   = eterna_gallery_ids( $id );
	$url    = get_permalink( $id );
	$st     = eterna_get( $id, 'statusz' );
	$ugylet = eterna_get( $id, 'ugylet' );
	ob_start();
	?>
	<article class="et-card" data-ugylet="<?php echo esc_attr( $ugylet ); ?>" data-tipus="<?php echo esc_attr( eterna_get( $id, 'tipus' ) ); ?>" data-telepules="<?php echo esc_attr( eterna_get( $id, 'telepules' ) ); ?>" data-megye="<?php echo esc_attr( eterna_get( $id, 'megye' ) ); ?>" data-ar="<?php echo esc_attr( (float) eterna_get( $id, 'ar' ) ); ?>" data-terulet="<?php echo esc_attr( (float) eterna_get( $id, 'alapterulet' ) ); ?>" data-szoba="<?php echo esc_attr( (float) eterna_get( $id, 'szobak' ) ); ?>" data-cimkek="<?php echo esc_attr( implode( ' ', wp_list_pluck( eterna_property_tags( $id ), 'slug' ) ) ); ?>">
		<a class="et-card-img" href="<?php echo esc_url( $url ); ?>">
			<?php
			if ( $imgs ) {
				echo wp_get_attachment_image( $imgs[0], 'medium_large', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 640px) 100vw, (max-width: 1100px) 50vw, 400px', 'alt' => esc_attr( eterna_title( $id ) ) ) );
			} else {
				echo '<span class="et-noimg"></span>';
			}
			?>
			<span class="et-tags">
				<?php if ( $ugylet ) : ?>
					<span class="et-tag et-tag-<?php echo esc_attr( $ugylet ); ?>"><?php echo esc_html( eterna_option_label( 'ugylet', $ugylet ) ); ?></span>
				<?php endif; ?>
				<?php if ( $st && 'aktiv' !== $st ) : ?>
					<span class="et-tag et-tag-status"><?php echo esc_html( eterna_option_label( 'statusz', $st ) ); ?></span>
				<?php endif; ?>
				<?php echo eterna_tag_badges( $id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</span>
			<?php if ( count( $imgs ) > 1 ) : ?>
				<span class="et-photocount"><?php echo esc_html( count( $imgs ) ); ?> 📷</span>
			<?php endif; ?>
		</a>
		<?php echo eterna_fav_button( $id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="et-card-body">
			<div class="et-card-price"><?php echo esc_html( eterna_format_price( $id ) ); ?></div>
			<h3 class="et-card-title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( eterna_title( $id ) ); ?></a></h3>
			<div class="et-card-loc"><?php echo esc_html( eterna_location( $id ) ); ?></div>
			<?php $facts = eterna_facts( $id ); ?>
			<?php if ( $facts ) : ?>
				<ul class="et-card-facts">
					<?php foreach ( $facts as $f ) : ?>
						<li class="et-fact-<?php echo esc_attr( $f[0] ); ?>"><?php echo esc_html( $f[1] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/** Küldés gomb: Messenger, WhatsApp, Viber, SMS, e-mail, Facebook, link másolása. */
function eterna_share_box( $id, $label = '' ) {
	$url   = get_permalink( $id );
	$title = eterna_title( $id ) . ' – ' . eterna_format_price( $id );
	$text  = $title . ' ' . $url;
	$e     = rawurlencode( $text );
	$label = $label ? $label : eterna_t( 'Küldés', 'Share' );
	$mid   = 'et-share-' . $id;
	$icons = array(
		'messenger' => '<path d="M12 2C6.4 2 2 6.1 2 11.6c0 2.9 1.2 5.4 3.2 7.1V22l3-1.7c.9.3 1.8.4 2.8.4 5.6 0 10-4.1 10-9.6S17.6 2 12 2zm1 12.8-2.6-2.7-5 2.7 5.5-5.8 2.6 2.7 5-2.7-5.5 5.8z"/>',
		'whatsapp'  => '<path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.4-.7-2.8-1.1-4.6-4-4.8-4.2-.1-.2-1.1-1.5-1.1-2.9 0-1.4.7-2 1-2.3.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.7 1.2 1.6 2 1.1.9 2 1.2 2.2 1.4.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/>',
		'viber'     => '<path d="M11.9 2C9.4 2 4.2 2.4 3 7.3c-.5 2-.5 4.4-.4 6.5.1 2.2.6 5.9 4 7v1.9s0 .8.5.9c.6.2 1-.4 1.6-1l1.2-1.4c2.3.2 4.1-.2 4.3-.3.5-.2 3.1-.5 3.5-4 .5-3.6.1-6-1.1-7.5C15.8 2.9 14 2 11.9 2zm.4 2.5c4.1.1 5.6 2.6 5.8 5.5 0 .2-.3.3-.4.1-.2-2.6-1.5-4.6-5.4-4.9-.2 0-.2-.7 0-.7zm-3.5.8c.2 0 .4.1.5.3l1 1.4c.2.4.1.7-.1.9l-.5.4c-.2.2-.2.5-.1.7.6 1.4 1.6 2.4 3 3 .2.1.5 0 .7-.2l.4-.5c.3-.3.6-.3 1-.1l1.4 1c.3.2.3.6.1.9-.4.7-1.1 1.4-1.9 1.2-2.9-.8-5.7-3.6-6.6-6.6-.2-.8.5-1.5 1.2-1.9.3-.4.6-.5.9-.5zm4.4.9c2.3.2 3.3 1.5 3.4 3.4 0 .3-.4.3-.4 0-.1-1.6-.9-2.6-3-2.8-.3 0-.3-.6 0-.6zm.2 1.6c1.2.1 1.8.7 1.8 1.8 0 .3-.4.3-.4 0 0-.9-.4-1.3-1.4-1.4-.3 0-.3-.4 0-.4z"/>',
		'sms'       => '<path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 1-2zm3 6.5h2v2H7zm4 0h2v2h-2zm4 0h2v2h-2z"/>',
		'email'     => '<path d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm9 7.5L4 7.3V17h16V7.3z"/>',
		'facebook'  => '<path d="M14 8V6.3c0-.8.2-1.3 1.4-1.3H17V2h-2.6C11.6 2 10.5 3.6 10.5 6.2V8H8v3h2.5v11H14V11h2.7l.4-3z"/>',
		'copy'      => '<path d="M8 3h11a2 2 0 0 1 2 2v11h-2V5H8zm-3 4h10a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2z"/>',
		'more'      => '<path d="M5 10a2 2 0 1 1 0 4 2 2 0 0 1 0-4zm7 0a2 2 0 1 1 0 4 2 2 0 0 1 0-4zm7 0a2 2 0 1 1 0 4 2 2 0 0 1 0-4z"/>',
	);
	$ico = function ( $k ) use ( $icons ) {
		return '<span class="et-share-ico et-s-' . $k . '"><svg viewBox="0 0 24 24" aria-hidden="true">' . $icons[ $k ] . '</svg></span>';
	};
	$items = array(
		array( 'messenger', 'Messenger', 'fb-messenger://share/?link=' . rawurlencode( $url ), 'data-et-messenger="' . esc_attr( $url ) . '"' ),
		array( 'whatsapp', 'WhatsApp', 'https://wa.me/?text=' . $e, 'target="_blank" rel="noopener"' ),
		array( 'viber', 'Viber', 'viber://forward?text=' . $e, '' ),
		array( 'sms', 'SMS', 'sms:?&body=' . $e, '' ),
		array( 'email', eterna_t( 'E-mail', 'E-mail' ), 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . $e, '' ),
		array( 'facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ), 'target="_blank" rel="noopener"' ),
	);
	$out  = '<div class="et-share" data-url="' . esc_attr( $url ) . '" data-title="' . esc_attr( $title ) . '">';
	$out .= '<button type="button" class="et-share-btn" aria-expanded="false" aria-controls="' . esc_attr( $mid ) . '"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M2 21l21-9L2 3v7l15 2-15 2z"/></svg>' . esc_html( $label ) . '</button>';
	$out .= '<div class="et-share-menu" id="' . esc_attr( $mid ) . '" hidden>';
	foreach ( $items as $it ) {
		$out .= '<a href="' . esc_attr( $it[2] ) . '" ' . $it[3] . '>' . $ico( $it[0] ) . esc_html( $it[1] ) . '</a>';
	}
	$out .= '<button type="button" class="et-share-copy">' . $ico( 'copy' ) . esc_html( eterna_t( 'Link másolása', 'Copy link' ) ) . '</button>';
	$out .= '<button type="button" class="et-share-native" hidden>' . $ico( 'more' ) . esc_html( eterna_t( 'Más alkalmazás…', 'Other app…' ) ) . '</button>';
	$out .= '<p class="et-share-note" aria-live="polite"></p>';
	return $out . '</div></div>';
}

/** Kártyák rácsban. */
function eterna_cards( $ids, $cols = 3 ) {
	if ( ! $ids ) {
		return '<p class="et-empty">' . esc_html( eterna_t( 'Jelenleg nincs a feltételeknek megfelelő ingatlan.', 'There are no properties matching your criteria at the moment.' ) ) . '</p>';
	}
	$out = '<div class="et-cards et-cols-' . (int) $cols . '">';
	foreach ( $ids as $id ) {
		$out .= eterna_card( $id );
	}
	return $out . '</div>';
}

/** Kereső űrlap. $style: 'hero' (főoldal) vagy 'side' (lista oldalsáv). */
function eterna_search_form( $style = 'hero' ) {
	$p      = eterna_search_params();
	$action = eterna_url( get_post_type_archive_link( ETERNA_PT ) );
	$towns  = eterna_used_towns();
	static $form_n = 0;
	$form_n++;
	$fid    = 'ets' . $form_n . '-';
	$select = function ( $name, $list, $all, $cur ) use ( $fid ) {
		$h = '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $fid . $name ) . '"><option value="">' . esc_html( $all ) . '</option>';
		foreach ( $list as $k => $l ) {
			$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $cur, (string) $k, false ) . '>' . esc_html( 'en' === eterna_lang() ? $l[1] : $l[0] ) . '</option>';
		}
		return $h . '</select>';
	};
	ob_start();
	?>
	<form class="et-search et-search-<?php echo esc_attr( $style ); ?>" method="get" action="<?php echo esc_url( $action ); ?>">
		<?php if ( 'en' === eterna_lang() ) : ?>
			<input type="hidden" name="lang" value="en">
		<?php endif; ?>
		<div class="et-search-toggle" role="radiogroup">
			<label><input type="radio" name="ugylet" value=""<?php checked( $p['ugylet'], '' ); ?>><span><?php eterna_e( 'Összes', 'All' ); ?></span></label>
			<label><input type="radio" name="ugylet" value="elado"<?php checked( $p['ugylet'], 'elado' ); ?>><span><?php eterna_e( 'Eladó', 'For sale' ); ?></span></label>
			<label><input type="radio" name="ugylet" value="kiado"<?php checked( $p['ugylet'], 'kiado' ); ?>><span><?php eterna_e( 'Kiadó', 'For rent' ); ?></span></label>
		</div>
		<div class="et-search-fields">
			<div class="et-sf"><label for="<?php echo esc_attr( $fid ); ?>tipus"><?php eterna_e( 'Típus', 'Type' ); ?></label><?php echo $select( 'tipus', eterna_options( 'tipus' ), eterna_t( 'Bármilyen', 'Any' ), $p['tipus'] ); // phpcs:ignore ?></div>
			<div class="et-sf"><label for="<?php echo esc_attr( $fid ); ?>telepules"><?php eterna_e( 'Település', 'Town' ); ?></label>
				<select name="telepules" id="<?php echo esc_attr( $fid ); ?>telepules"><option value=""><?php eterna_e( 'Bárhol', 'Anywhere' ); ?></option>
					<?php foreach ( $towns as $t ) : ?>
						<option value="<?php echo esc_attr( $t ); ?>"<?php selected( $p['telepules'], $t ); ?>><?php echo esc_html( $t ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="et-sf"><label for="<?php echo esc_attr( $fid ); ?>megye"><?php eterna_e( 'Megye', 'County' ); ?></label><?php echo $select( 'megye', eterna_options( 'megye' ), eterna_t( 'Bármelyik', 'Any' ), $p['megye'] ); // phpcs:ignore ?></div>
			<div class="et-sf et-sf-range"><label><?php eterna_e( 'Ár (Ft)', 'Price (HUF)' ); ?></label>
				<span><input type="text" inputmode="numeric" name="ar_min" aria-label="<?php eterna_e( 'Legalacsonyabb ár', 'Minimum price' ); ?>" placeholder="<?php eterna_e( 'min.', 'min' ); ?>" value="<?php echo esc_attr( $p['ar_min'] ? eterna_num( $p['ar_min'] ) : '' ); ?>">
				<input type="text" inputmode="numeric" name="ar_max" aria-label="<?php eterna_e( 'Legmagasabb ár', 'Maximum price' ); ?>" placeholder="<?php eterna_e( 'max.', 'max' ); ?>" value="<?php echo esc_attr( $p['ar_max'] ? eterna_num( $p['ar_max'] ) : '' ); ?>"></span>
			</div>
			<div class="et-sf et-sf-range"><label><?php eterna_e( 'Alapterület (m²)', 'Floor area (m²)' ); ?></label>
				<span><input type="text" inputmode="numeric" name="ter_min" aria-label="<?php eterna_e( 'Legkisebb alapterület', 'Minimum area' ); ?>" placeholder="<?php eterna_e( 'min.', 'min' ); ?>" value="<?php echo esc_attr( $p['ter_min'] ); ?>">
				<input type="text" inputmode="numeric" name="ter_max" aria-label="<?php eterna_e( 'Legnagyobb alapterület', 'Maximum area' ); ?>" placeholder="<?php eterna_e( 'max.', 'max' ); ?>" value="<?php echo esc_attr( $p['ter_max'] ); ?>"></span>
			</div>
			<div class="et-sf"><label for="<?php echo esc_attr( $fid ); ?>szoba_min"><?php eterna_e( 'Szobák (legalább)', 'Rooms (min.)' ); ?></label>
				<select name="szoba_min" id="<?php echo esc_attr( $fid ); ?>szoba_min"><option value=""><?php eterna_e( 'Mindegy', 'Any' ); ?></option>
					<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
						<option value="<?php echo esc_attr( $i ); ?>"<?php selected( (string) $p['szoba_min'], (string) $i ); ?>><?php echo esc_html( $i . '+' ); ?></option>
					<?php endfor; ?>
				</select>
			</div>
			<?php if ( 'side' === $style ) : ?>
				<div class="et-sf"><label for="<?php echo esc_attr( $fid ); ?>q"><?php eterna_e( 'Kulcsszó', 'Keyword' ); ?></label><input type="text" name="q" id="<?php echo esc_attr( $fid ); ?>q" value="<?php echo esc_attr( $p['q'] ); ?>" placeholder="<?php eterna_e( 'pl. erkély, ET-0012', 'e.g. balcony' ); ?>"></div>
			<?php endif; ?>
			<?php foreach ( eterna_filter_tags() as $ft ) : $ftd = eterna_tag_data( $ft ); ?>
				<div class="et-sf et-sf-check"><label><input type="checkbox" name="cimke[]" value="<?php echo esc_attr( $ft->slug ); ?>"<?php checked( in_array( $ft->slug, $p['cimke'], true ) ); ?>> <?php echo esc_html( $ftd['name'] ); ?></label></div>
			<?php endforeach; ?>
			<div class="et-sf et-sf-submit"><button type="submit" class="et-btn et-btn-primary"><?php eterna_e( 'Keresés', 'Search' ); ?></button></div>
		</div>
	</form>
	<?php
	return ob_get_clean();
}

/** Térkép. */
function eterna_map( $points, $height = 460, $single = false ) {
	if ( ! $points ) {
		return '';
	}
	return '<div class="et-map' . ( $single ? ' et-map-single' : '' ) . '" style="height:' . (int) $height . 'px" data-points="' . esc_attr( wp_json_encode( $points ) ) . '"></div>';
}

/** Munkatárs kártya. */
function eterna_agent_card( $user_id, $compact = false ) {
	$a = eterna_agent_data( $user_id );
	if ( ! $a ) {
		return '';
	}
	ob_start();
	?>
	<div class="et-agent<?php echo $compact ? ' et-agent-compact' : ''; ?>">
		<a class="et-agent-photo" href="<?php echo esc_url( $a['url'] ); ?>">
			<?php if ( $a['photo'] ) : ?>
				<img src="<?php echo esc_url( $a['photo'] ); ?>" alt="<?php echo esc_attr( $a['name'] ); ?>" loading="lazy">
			<?php else : ?>
				<span class="et-agent-initials"><?php echo esc_html( mb_substr( $a['name'], 0, 1 ) ); ?></span>
			<?php endif; ?>
		</a>
		<div class="et-agent-body">
			<h3 class="et-agent-name"><a href="<?php echo esc_url( $a['url'] ); ?>"><?php echo esc_html( $a['name'] ); ?></a></h3>
			<?php if ( $a['title'] ) : ?>
				<div class="et-agent-title"><?php echo esc_html( $a['title'] ); ?></div>
			<?php endif; ?>
			<?php if ( $a['phone'] ) : ?>
				<a class="et-agent-phone" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $a['phone'] ) ); ?>"><?php echo esc_html( $a['phone'] ); ?></a>
			<?php endif; ?>
			<a class="et-agent-mail" href="mailto:<?php echo esc_attr( antispambot( $a['email'] ) ); ?>"><?php echo esc_html( antispambot( $a['email'] ) ); ?></a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/* REST: kártyák azonosítók alapján (a kedvencek oldalhoz). */
add_action( 'rest_api_init', function () {
	register_rest_route(
		'eterna/v1',
		'/cards',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $r ) {
				$ids = array_slice( array_filter( array_map( 'absint', explode( ',', (string) $r->get_param( 'ids' ) ) ) ), 0, 60 );
				$ids = array_values(
					array_filter(
						$ids,
						function ( $id ) {
							return ETERNA_PT === get_post_type( $id ) && 'publish' === get_post_status( $id );
						}
					)
				);
				return array(
					'ids'  => $ids,
					'html' => $ids ? eterna_cards( $ids ) : '',
				);
			},
		)
	);
} );
