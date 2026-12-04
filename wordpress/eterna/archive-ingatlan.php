<?php
/**
 * Ingatlanok listája szűrővel, rendezéssel, térképpel.
 */
get_header();
global $wp_query;
$p      = eterna_search_params();
$total  = (int) $wp_query->found_posts;
$is_map = 'terkep' === $p['nezet'];
$title  = eterna_t( 'Ingatlanok', 'Properties' );
if ( 'elado' === $p['ugylet'] ) {
	$title = eterna_t( 'Eladó ingatlanok', 'Properties for sale' );
} elseif ( 'kiado' === $p['ugylet'] ) {
	$title = eterna_t( 'Kiadó ingatlanok', 'Properties for rent' );
}
if ( $p['telepules'] ) {
	$title .= ' – ' . $p['telepules'];
}
$view_url = function ( $v ) {
	return add_query_arg( 'nezet', $v ? $v : false, remove_query_arg( 'paged', eterna_switch_url( eterna_lang() ) ) );
};
?>
<div class="et-pagehead"><div class="et-wrap">
	<h1><?php echo esc_html( $title ); ?></h1>
	<p class="et-pagehead-sub"><?php echo esc_html( sprintf( eterna_t( '%d találat', '%d results' ), $total ) ); ?></p>
</div></div>

<div class="et-wrap et-section et-listing">
	<?php eterna_edit_pill( current_user_can( 'edit_ingatlanok' ) ? admin_url( 'edit.php?post_type=ingatlan' ) : '', eterna_t( 'Ingatlanok kezelése', 'Manage properties' ), 'et-edit-inline et-edit-wide' ); ?>
	<aside class="et-listing-side">
		<details class="et-filter-toggle" open>
			<summary><?php eterna_e( 'Szűrés', 'Filter' ); ?></summary>
			<?php echo eterna_search_form( 'side' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><a class="et-reset" href="<?php echo esc_url( eterna_url( get_post_type_archive_link( 'ingatlan' ) ) ); ?>"><?php eterna_e( 'Szűrők törlése', 'Clear filters' ); ?></a></p>
		</details>
	</aside>
	<div class="et-listing-main">
		<div class="et-toolbar">
			<div class="et-viewtoggle">
				<a href="<?php echo esc_url( $view_url( '' ) ); ?>" class="<?php echo $is_map ? '' : 'is-active'; ?>"><?php eterna_e( 'Lista', 'List' ); ?></a>
				<a href="<?php echo esc_url( $view_url( 'terkep' ) ); ?>" class="<?php echo $is_map ? 'is-active' : ''; ?>"><?php eterna_e( 'Térkép', 'Map' ); ?></a>
			</div>
			<form method="get" class="et-sort">
				<?php
				foreach ( $p as $k => $v ) {
					if ( 'rendezes' === $k ) {
						continue;
					}
					foreach ( (array) $v as $vv ) {
						if ( '' !== $vv && 0 !== $vv ) {
							echo '<input type="hidden" name="' . esc_attr( is_array( $v ) ? $k . '[]' : $k ) . '" value="' . esc_attr( $vv ) . '">';
						}
					}
				}
				if ( 'en' === eterna_lang() ) {
					echo '<input type="hidden" name="lang" value="en">';
				}
				?>
				<label><?php eterna_e( 'Rendezés:', 'Sort:' ); ?>
					<select name="rendezes" class="et-autosubmit">
						<option value=""><?php eterna_e( 'Legújabb elöl', 'Newest first' ); ?></option>
						<option value="ar_fel" <?php selected( $p['rendezes'], 'ar_fel' ); ?>><?php eterna_e( 'Legolcsóbb elöl', 'Price: low to high' ); ?></option>
						<option value="ar_le" <?php selected( $p['rendezes'], 'ar_le' ); ?>><?php eterna_e( 'Legdrágább elöl', 'Price: high to low' ); ?></option>
						<option value="terulet" <?php selected( $p['rendezes'], 'terulet' ); ?>><?php eterna_e( 'Legnagyobb elöl', 'Largest first' ); ?></option>
					</select>
				</label>
				<noscript><button class="et-btn"><?php eterna_e( 'Rendezés', 'Sort' ); ?></button></noscript>
			</form>
		</div>

		<?php
		if ( $is_map ) {
			$map = eterna_map( eterna_map_points_for_current_search(), 520 );
			echo $map ? $map : '<p class="et-empty">' . esc_html( eterna_t( 'A találatok között nincs térképen megjelölt ingatlan.', 'None of the results are marked on the map.' ) ) . '</p>'; // phpcs:ignore
		}
		echo '<h2 class="et-sr">' . esc_html( eterna_t( 'Találatok', 'Results' ) ) . '</h2>';
		$ids = wp_list_pluck( $wp_query->posts, 'ID' );
		echo eterna_cards( $ids, 2 ); // phpcs:ignore WordPress.Security.EscapeOutput
		the_posts_pagination( array( 'prev_text' => '‹', 'next_text' => '›', 'mid_size' => 1 ) );
		?>
	</div>
</div>
<?php
get_footer();
