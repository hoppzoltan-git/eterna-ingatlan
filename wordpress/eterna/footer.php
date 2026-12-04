<?php
/**
 * Lábléc.
 */
$phone = eterna_opt( 'eterna_phone' );
$email = eterna_opt( 'eterna_email' );
$addr  = eterna_opt( 'eterna_address' );
$about = 'en' === eterna_lang() ? eterna_opt( 'eterna_about_en' ) : eterna_opt( 'eterna_about' );
$towns = function_exists( 'eterna_used_towns' ) ? array_slice( eterna_used_towns(), 0, 8 ) : array();
?>
</main>
<footer class="et-footer">
	<div class="et-wrap et-footer-grid">
		<div class="et-footer-col">
			<div class="et-footer-name"><?php bloginfo( 'name' ); ?></div>
			<?php if ( $about ) : ?>
				<p><?php echo esc_html( $about ); ?></p>
			<?php endif; ?>
			<div class="et-social">
				<?php foreach ( array( 'eterna_facebook' => 'Facebook', 'eterna_instagram' => 'Instagram', 'eterna_youtube' => 'YouTube' ) as $k => $label ) : ?>
					<?php if ( eterna_opt( $k ) ) : ?>
						<a href="<?php echo esc_url( eterna_opt( $k ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $label ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="et-footer-col">
			<h3><?php eterna_e( 'Elérhetőség', 'Contact' ); ?></h3>
			<ul class="et-contact-list">
				<?php if ( $addr ) : ?>
					<li><?php echo esc_html( $addr ); ?></li>
				<?php endif; ?>
				<?php if ( $phone ) : ?>
					<li><a href="<?php echo esc_attr( eterna_tel_href( $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li>
				<?php endif; ?>
				<?php if ( $email ) : ?>
					<li><a href="mailto:<?php echo esc_attr( antispambot( $email ) ); ?>"><?php echo esc_html( antispambot( $email ) ); ?></a></li>
				<?php endif; ?>
			</ul>
		</div>
		<div class="et-footer-col">
			<h3><?php eterna_e( 'Oldaltérkép', 'Sitemap' ); ?></h3>
			<?php
			if ( has_nav_menu( 'lablec' ) ) {
				wp_nav_menu( array( 'theme_location' => 'lablec', 'container' => false, 'menu_class' => 'et-footer-menu', 'depth' => 1 ) );
			} else {
				eterna_nav_menu( 'et-footer-menu' );
			}
			?>
		</div>
		<?php if ( $towns && eterna_has_plugin() ) : ?>
			<div class="et-footer-col">
				<h3><?php eterna_e( 'Népszerű települések', 'Popular towns' ); ?></h3>
				<ul class="et-footer-menu">
					<?php foreach ( $towns as $t ) : ?>
						<li><a href="<?php echo esc_url( eterna_url( add_query_arg( 'telepules', rawurlencode( $t ), get_post_type_archive_link( 'ingatlan' ) ) ) ); ?>"><?php echo esc_html( $t ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
	<div class="et-footer-bottom">
		<div class="et-wrap">
			<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></span>
			<?php if ( get_privacy_policy_url() ) : ?>
				<a href="<?php echo esc_url( eterna_url( get_privacy_policy_url() ) ); ?>"><?php eterna_e( 'Adatkezelési tájékoztató', 'Privacy policy' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
