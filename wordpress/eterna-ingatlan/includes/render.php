<?php
/**
 * Megjelenítő függvények: ingatlankártya, kereső, térkép, munkatárs-kártya, kedvencek.
 * A téma és a blokkok is ezeket használják.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'leaflet', ETERNA_URL . 'assets/leaflet/leaflet.css', array(), '1.9.4' );
	wp_register_script( 'leaflet', ETERNA_URL . 'assets/leaflet/leaflet.js', array(), '1.9.4', true );
	wp_enqueue_style( 'leaflet' );
	wp_enqueue_script( 'eterna-front', ETERNA_URL . 'assets/front.js', array( 'leaflet' ), ETERNA_VERSION, true );
	wp_localize_script(
		'eterna-front',
		'ETERNA',
		array(
			'rest' => esc_url_raw( rest_url( 'eterna/v1/' ) ),
			'lang' => eterna_lang(),
			'i18n' => array(
				'empty'   => eterna_t( 'Még nincs kedvenc ingatlanod. Az ingatlanok szív ikonjára kattintva gyűjtheted őket.', 'You have no favourites yet. Click the heart icon on a property to save it.' ),
				'add'     => eterna_t( 'Kedvencekhez adás', 'Add to favourites' ),
				'remove'  => eterna_t( 'Eltávolítás a kedvencekből', 'Remove from favourites' ),
				'details' => eterna_t( 'Részletek', 'Details' ),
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
	<article class="et-card" data-ugylet="<?php echo esc_attr( $ugylet ); ?>" data-tipus="<?php echo esc_attr( eterna_get( $id, 'tipus' ) ); ?>" data-telepules="<?php echo esc_attr( eterna_get( $id, 'telepules' ) ); ?>" data-megye="<?php echo esc_attr( eterna_get( $id, 'megye' ) ); ?>" data-ar="<?php echo esc_attr( (float) eterna_get( $id, 'ar' ) ); ?>" data-terulet="<?php echo esc_attr( (float) eterna_get( $id, 'alapterulet' ) ); ?>" data-szoba="<?php echo esc_attr( (float) eterna_get( $id, 'szobak' ) ); ?>" data-csok="<?php echo esc_attr( eterna_get( $id, 'csok' ) ? '1' : '' ); ?>">
		<a class="et-card-img" href="<?php echo esc_url( $url ); ?>">
			<?php
			if ( $imgs ) {
				echo wp_get_attachment_image( $imgs[0], 'medium_large', false, array( 'loading' => 'lazy', 'alt' => esc_attr( eterna_title( $id ) ) ) );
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
				<?php if ( eterna_get( $id, 'csok' ) ) : ?>
					<span class="et-tag et-tag-csok">CSOK</span>
				<?php endif; ?>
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
	$select = function ( $name, $list, $all, $cur ) {
		$h = '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $all ) . '"><option value="">' . esc_html( $all ) . '</option>';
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
			<div class="et-sf"><label><?php eterna_e( 'Típus', 'Type' ); ?></label><?php echo $select( 'tipus', eterna_options( 'tipus' ), eterna_t( 'Bármilyen', 'Any' ), $p['tipus'] ); // phpcs:ignore ?></div>
			<div class="et-sf"><label><?php eterna_e( 'Település', 'Town' ); ?></label>
				<select name="telepules"><option value=""><?php eterna_e( 'Bárhol', 'Anywhere' ); ?></option>
					<?php foreach ( $towns as $t ) : ?>
						<option value="<?php echo esc_attr( $t ); ?>"<?php selected( $p['telepules'], $t ); ?>><?php echo esc_html( $t ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="et-sf"><label><?php eterna_e( 'Megye', 'County' ); ?></label><?php echo $select( 'megye', eterna_options( 'megye' ), eterna_t( 'Bármelyik', 'Any' ), $p['megye'] ); // phpcs:ignore ?></div>
			<div class="et-sf et-sf-range"><label><?php eterna_e( 'Ár (Ft)', 'Price (HUF)' ); ?></label>
				<span><input type="text" inputmode="numeric" name="ar_min" placeholder="<?php eterna_e( 'min.', 'min' ); ?>" value="<?php echo esc_attr( $p['ar_min'] ? eterna_num( $p['ar_min'] ) : '' ); ?>">
				<input type="text" inputmode="numeric" name="ar_max" placeholder="<?php eterna_e( 'max.', 'max' ); ?>" value="<?php echo esc_attr( $p['ar_max'] ? eterna_num( $p['ar_max'] ) : '' ); ?>"></span>
			</div>
			<div class="et-sf et-sf-range"><label><?php eterna_e( 'Alapterület (m²)', 'Floor area (m²)' ); ?></label>
				<span><input type="text" inputmode="numeric" name="ter_min" placeholder="<?php eterna_e( 'min.', 'min' ); ?>" value="<?php echo esc_attr( $p['ter_min'] ); ?>">
				<input type="text" inputmode="numeric" name="ter_max" placeholder="<?php eterna_e( 'max.', 'max' ); ?>" value="<?php echo esc_attr( $p['ter_max'] ); ?>"></span>
			</div>
			<div class="et-sf"><label><?php eterna_e( 'Szobák (legalább)', 'Rooms (min.)' ); ?></label>
				<select name="szoba_min"><option value=""><?php eterna_e( 'Mindegy', 'Any' ); ?></option>
					<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
						<option value="<?php echo esc_attr( $i ); ?>"<?php selected( (string) $p['szoba_min'], (string) $i ); ?>><?php echo esc_html( $i . '+' ); ?></option>
					<?php endfor; ?>
				</select>
			</div>
			<?php if ( 'side' === $style ) : ?>
				<div class="et-sf"><label><?php eterna_e( 'Kulcsszó', 'Keyword' ); ?></label><input type="text" name="q" value="<?php echo esc_attr( $p['q'] ); ?>" placeholder="<?php eterna_e( 'pl. erkély, ET-0012', 'e.g. balcony' ); ?>"></div>
			<?php endif; ?>
			<div class="et-sf et-sf-check"><label><input type="checkbox" name="csok" value="1"<?php checked( $p['csok'], 1 ); ?>> <?php eterna_e( 'CSOK Plusz / Otthon Start', 'State subsidy eligible' ); ?></label></div>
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
