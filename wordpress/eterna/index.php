<?php
/**
 * Általános sablon (blog, keresés, archívumok).
 */
get_header();
?>
<div class="et-pagehead"><div class="et-wrap"><h1>
	<?php
	if ( is_search() ) {
		/* translators: %s: keresett szó */
		echo esc_html( sprintf( eterna_t( 'Keresés: %s', 'Search: %s' ), get_search_query() ) );
	} elseif ( is_archive() ) {
		echo wp_kses_post( get_the_archive_title() );
	} elseif ( is_home() && get_option( 'page_for_posts' ) ) {
		echo esc_html( get_the_title( get_option( 'page_for_posts' ) ) );
	} else {
		eterna_e( 'Hírek', 'News' );
	}
	?>
</h1></div></div>
<div class="et-wrap et-section">
	<?php if ( have_posts() ) : ?>
		<div class="et-posts">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'et-post-card' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a href="<?php the_permalink(); ?>" class="et-post-img"><?php the_post_thumbnail( 'medium_large' ); ?></a>
					<?php endif; ?>
					<div class="et-post-body">
						<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="et-meta"><?php echo esc_html( get_the_date() ); ?></div>
						<?php the_excerpt(); ?>
					</div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'prev_text' => '‹', 'next_text' => '›' ) ); ?>
	<?php else : ?>
		<p class="et-empty"><?php eterna_e( 'Nincs találat.', 'Nothing found.' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
