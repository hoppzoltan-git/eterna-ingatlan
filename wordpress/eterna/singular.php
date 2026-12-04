<?php
/**
 * Oldal és bejegyzés. Angol nézetben az oldal angol párját mutatja, ha van.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$src_id = ( is_page() && function_exists( 'eterna_lang_page_id' ) ) ? eterna_lang_page_id( get_the_ID() ) : get_the_ID();
	if ( $src_id !== get_the_ID() ) {
		$GLOBALS['post'] = get_post( $src_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $GLOBALS['post'] );
	}
	$is_front = is_front_page();
	?>
	<?php if ( ! $is_front ) : ?>
		<div class="et-pagehead"><div class="et-wrap">
			<h1><?php the_title(); ?></h1>
			<?php if ( is_singular( 'post' ) ) : ?>
				<div class="et-meta"><?php echo esc_html( get_the_date() ); ?></div>
			<?php endif; ?>
		</div></div>
	<?php endif; ?>
	<?php eterna_edit_pill( current_user_can( 'edit_post', get_the_ID() ) ? get_edit_post_link( get_the_ID() ) : '', $is_front ? eterna_t( 'Főoldal szerkesztése', 'Edit home page' ) : eterna_t( 'Oldal szerkesztése', 'Edit page' ), 'et-edit-inline et-edit-page' ); ?>
	<article <?php post_class( 'et-content' . ( $is_front ? ' et-content-front' : '' ) ); ?>>
		<?php if ( is_singular( 'post' ) && has_post_thumbnail() ) : ?>
			<figure class="et-featured"><?php the_post_thumbnail( 'large' ); ?></figure>
		<?php endif; ?>
		<?php the_content(); ?>
	</article>
	<?php
	wp_reset_postdata();
endwhile;
get_footer();
