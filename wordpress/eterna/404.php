<?php
get_header();
?>
<div class="et-wrap et-section et-404">
	<h1>404</h1>
	<p><?php eterna_e( 'Ez az oldal nem található. Lehet, hogy az ingatlant időközben eladták.', 'This page could not be found. The property may have been sold in the meantime.' ); ?></p>
	<p>
		<a class="et-btn et-btn-primary" href="<?php echo esc_url( eterna_url( home_url( '/' ) ) ); ?>"><?php eterna_e( 'Vissza a főoldalra', 'Back to home page' ); ?></a>
		<?php if ( eterna_has_plugin() ) : ?>
			<a class="et-btn et-btn-outline" href="<?php echo esc_url( eterna_url( get_post_type_archive_link( 'ingatlan' ) ) ); ?>"><?php eterna_e( 'Összes ingatlan', 'All properties' ); ?></a>
		<?php endif; ?>
	</p>
</div>
<?php
get_footer();
