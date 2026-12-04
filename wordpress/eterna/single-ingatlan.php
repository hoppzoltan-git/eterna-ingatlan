<?php
/**
 * Ingatlan adatlapja.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$id     = get_the_ID();
	$imgs   = eterna_gallery_ids( $id );
	$st     = eterna_get( $id, 'statusz' );
	$agent  = (int) get_post_field( 'post_author', $id );
	$en     = 'en' === eterna_lang();
	$desc   = $en && eterna_get( $id, 'leiras_en' ) ? wpautop( eterna_get( $id, 'leiras_en' ) ) : apply_filters( 'the_content', get_the_content() );
	$lat    = eterna_get( $id, 'lat' );
	$lng    = eterna_get( $id, 'lng' );
	?>
	<div class="et-wrap et-single">
		<?php eterna_edit_pill( current_user_can( 'edit_post', $id ) ? get_edit_post_link( $id ) : '', eterna_t( 'Ingatlan szerkesztése', 'Edit property' ), 'et-edit-inline' ); ?>
		<p class="et-back"><a href="<?php echo esc_url( eterna_url( get_post_type_archive_link( 'ingatlan' ) ) ); ?>">‹ <?php eterna_e( 'Vissza az ingatlanokhoz', 'Back to properties' ); ?></a></p>

		<?php if ( in_array( $st, array( 'eladva', 'kiadva', 'foglalt' ), true ) ) : ?>
			<div class="et-status-banner et-status-<?php echo esc_attr( $st ); ?>">
				<?php
				echo esc_html(
					'foglalt' === $st
						? eterna_t( 'Erre az ingatlanra már foglaló érkezett.', 'This property is reserved.' )
						: eterna_t( 'Ez az ingatlan már elkelt. Nézd meg a hasonló ajánlatainkat lent!', 'This property is no longer available. See similar offers below!' )
				);
				?>
			</div>
		<?php endif; ?>

		<header class="et-single-head">
			<div>
				<div class="et-tags et-tags-inline">
					<?php if ( eterna_get( $id, 'ugylet' ) ) : ?>
						<span class="et-tag et-tag-<?php echo esc_attr( eterna_get( $id, 'ugylet' ) ); ?>"><?php echo esc_html( eterna_option_label( 'ugylet', eterna_get( $id, 'ugylet' ) ) ); ?></span>
					<?php endif; ?>
					<?php if ( eterna_get( $id, 'tipus' ) ) : ?>
						<span class="et-tag et-tag-type"><?php echo esc_html( eterna_option_label( 'tipus', eterna_get( $id, 'tipus' ) ) ); ?></span>
					<?php endif; ?>
					<?php if ( eterna_get( $id, 'csok' ) ) : ?>
						<span class="et-tag et-tag-csok"><?php eterna_e( 'CSOK Plusz / Otthon Start', 'Subsidy eligible' ); ?></span>
					<?php endif; ?>
				</div>
				<h1><?php echo esc_html( eterna_title( $id ) ); ?></h1>
				<p class="et-single-loc"><?php echo esc_html( eterna_location( $id, true ) ); ?></p>
			</div>
			<div class="et-single-price">
				<strong><?php echo esc_html( eterna_format_price( $id ) ); ?></strong>
				<?php
				$ar  = (float) eterna_get( $id, 'ar' );
				$ter = (float) eterna_get( $id, 'alapterulet' );
				if ( $ar && $ter && 'elado' === eterna_get( $id, 'ugylet' ) ) {
					echo '<span>' . esc_html( eterna_num( $ar / $ter ) . ( $en ? ' HUF/m²' : ' Ft/m²' ) ) . '</span>';
				}
				?>
				<div class="et-single-actions">
					<?php echo eterna_fav_button( $id, 'et-fav-inline' ); // phpcs:ignore ?>
					<?php echo eterna_share_box( $id, eterna_txt( 'eterna_share_text' ) ); // phpcs:ignore ?>
					<span class="et-ref"><?php eterna_e( 'Azonosító:', 'Ref.:' ); ?> <?php echo esc_html( eterna_ref( $id ) ); ?></span>
				</div>
			</div>
		</header>

		<?php if ( $imgs ) : ?>
			<div class="et-gallery-main et-gallery-n<?php echo esc_attr( min( 5, count( $imgs ) ) ); ?>">
				<?php foreach ( array_slice( $imgs, 0, 5 ) as $i => $img ) : ?>
					<a href="<?php echo esc_url( wp_get_attachment_image_url( $img, 'full' ) ); ?>" data-et-full="<?php echo esc_url( wp_get_attachment_image_url( $img, 'large' ) ); ?>" class="et-g-item et-g-<?php echo esc_attr( $i ); ?>">
						<?php
						echo wp_get_attachment_image(
							$img,
							0 === $i ? 'large' : 'medium_large',
							false,
							0 === $i
								? array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 640px) 100vw, (max-width: 1240px) 50vw, 610px', 'alt' => esc_attr( eterna_title( $id ) ) )
								: array( 'loading' => 'lazy', 'sizes' => '(max-width: 640px) 50vw, 300px', 'alt' => esc_attr( eterna_title( $id ) . ' – ' . ( $i + 1 ) ) )
						);
						?>
						<?php if ( 4 === $i && count( $imgs ) > 5 ) : ?>
							<span class="et-g-more">+<?php echo esc_html( count( $imgs ) - 5 ); ?> <?php eterna_e( 'kép', 'photos' ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
				<?php foreach ( array_slice( $imgs, 5 ) as $img ) : ?>
					<span hidden data-et-full="<?php echo esc_url( wp_get_attachment_image_url( $img, 'large' ) ); ?>"></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="et-single-grid">
			<div class="et-single-main">
				<?php
				$key = array(
					array( 'alapterulet', eterna_t( 'Alapterület', 'Floor area' ), ' m²' ),
					array( 'szobak', eterna_t( 'Szobák', 'Rooms' ), '' ),
					array( 'telek', eterna_t( 'Telek', 'Plot' ), ' m²' ),
					array( 'furdo', eterna_t( 'Fürdőszoba', 'Bathrooms' ), '' ),
				);
				$shown = array();
				foreach ( $key as $k ) {
					$v = eterna_get( $id, $k[0] );
					if ( '' !== $v && '0' !== $v ) {
						if ( 'szobak' === $k[0] && eterna_get( $id, 'felszobak' ) ) {
							$v .= ' + ' . eterna_get( $id, 'felszobak' ) . ' ' . eterna_t( 'fél', 'half' );
						} else {
							$v = eterna_num( $v );
						}
						$shown[] = array( $k[1], $v . $k[2] );
					}
				}
				foreach ( array( 'emelet', 'allapot' ) as $sel ) {
					if ( eterna_get( $id, $sel ) && count( $shown ) < 5 ) {
						$shown[] = array( 'emelet' === $sel ? eterna_t( 'Emelet', 'Floor' ) : eterna_t( 'Állapot', 'Condition' ), eterna_option_label( $sel, eterna_get( $id, $sel ) ) );
					}
				}
				?>
				<?php if ( $shown ) : ?>
					<ul class="et-keyfacts">
						<?php foreach ( $shown as $s ) : ?>
							<li><span><?php echo esc_html( $s[0] ); ?></span><strong><?php echo esc_html( $s[1] ); ?></strong></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<section class="et-box">
					<h2><?php eterna_e( 'Leírás', 'Description' ); ?></h2>
					<div class="et-desc"><?php echo wp_kses_post( $desc ); ?></div>
				</section>

				<section class="et-box">
					<h2><?php eterna_e( 'Részletes adatok', 'Details' ); ?></h2>
					<dl class="et-details">
						<?php
						$skip = array( 'ar', 'lat', 'lng', 'cim', 'cim_lathato', 'cim_en', 'leiras_en', 'kiemelt', 'statusz', 'megye', 'kerulet', 'telepules', 'csok' );
						foreach ( eterna_fields() as $k => $f ) {
							if ( in_array( $k, $skip, true ) ) {
								continue;
							}
							$v = eterna_get( $id, $k );
							if ( '' === $v || ( 'number' === $f['type'] && ! (float) $v ) ) {
								continue;
							}
							if ( 'checkbox' === $f['type'] ) {
								$v = eterna_t( 'Igen', 'Yes' );
							} elseif ( 'select' === $f['type'] ) {
								$v = eterna_option_label( $k, $v );
							} elseif ( 'number' === $f['type'] ) {
								$v = 'epites_eve' === $k ? $v : eterna_num( $v ) . ( isset( $f['unit'] ) ? ' ' . $f['unit'] : '' );
							}
							$label = $en ? $f['en'] : preg_replace( '/\s*\((m²|Ft)\)$/u', '', isset( $f['front'] ) ? $f['front'] : $f['label'] );
							$label = preg_replace( '/\s*\((m²|HUF)\)$/u', '', $label );
							echo '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $v ) . '</dd></div>';
						}
						echo '<div><dt>' . esc_html( eterna_t( 'Helyszín', 'Location' ) ) . '</dt><dd>' . esc_html( eterna_location( $id, true ) ) . '</dd></div>';
						echo '<div><dt>' . esc_html( eterna_t( 'Azonosító', 'Reference' ) ) . '</dt><dd>' . esc_html( eterna_ref( $id ) ) . '</dd></div>';
						?>
					</dl>
				</section>

				<?php if ( '' !== $lat && '' !== $lng ) : ?>
					<section class="et-box">
						<h2><?php eterna_e( 'Elhelyezkedés', 'Location' ); ?></h2>
						<?php
						echo eterna_map( array( array( 'lat' => (float) $lat, 'lng' => (float) $lng, 'title' => eterna_title( $id ), 'price' => '', 'loc' => '', 'url' => '', 'img' => '' ) ), 380, true ); // phpcs:ignore
						if ( ! eterna_get( $id, 'cim_lathato' ) ) {
							echo '<p class="et-note">' . esc_html( eterna_t( 'A térkép a környéket mutatja; a pontos címet érdeklődés esetén adjuk meg.', 'The map shows the area; the exact address is provided on request.' ) ) . '</p>';
						}
						?>
					</section>
				<?php endif; ?>
			</div>

			<aside class="et-single-side" id="kapcsolat">
				<div class="et-box et-contact-box">
					<h2><?php echo esc_html( eterna_txt( 'eterna_contact_title' ) ); ?></h2>
					<?php echo eterna_agent_card( $agent, true ); // phpcs:ignore ?>
					<?php
					$a = eterna_agent_data( $agent );
					if ( $a && $a['phone'] ) :
						?>
						<a class="et-btn et-btn-primary et-btn-block et-call" href="<?php echo esc_attr( eterna_tel_href( $a['phone'] ) ); ?>"><?php eterna_e( 'Hívás', 'Call' ); ?>: <?php echo esc_html( $a['phone'] ); ?></a>
					<?php endif; ?>
					<?php echo eterna_inquiry_form( $id, $agent ); // phpcs:ignore ?>
				</div>
			</aside>
		</div>

		<?php
		$similar = get_posts(
			array(
				'post_type'      => 'ingatlan',
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'fields'         => 'ids',
				'post__not_in'   => array( $id ),
				'meta_query'     => array( // phpcs:ignore
					array( 'key' => '_et_ugylet', 'value' => eterna_get( $id, 'ugylet' ) ),
					array( 'key' => '_et_tipus', 'value' => eterna_get( $id, 'tipus' ) ),
					array(
						'relation' => 'OR',
						array( 'key' => '_et_statusz', 'value' => array( 'eladva', 'kiadva' ), 'compare' => 'NOT IN' ),
						array( 'key' => '_et_statusz', 'compare' => 'NOT EXISTS' ),
					),
				),
			)
		);
		if ( $similar ) :
			?>
			<section class="et-similar">
				<h2><?php echo esc_html( eterna_txt( 'eterna_similar_title' ) ); ?></h2>
				<?php echo eterna_cards( $similar, 3 ); // phpcs:ignore ?>
			</section>
		<?php endif; ?>
	</div>
	<?php
endwhile;
get_footer();
