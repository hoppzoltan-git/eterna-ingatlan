<?php
/**
 * Munkatárs adatlapja és az ingatlanjai.
 */
get_header();
global $wp_query;
$uid = get_queried_object_id();
$a   = eterna_has_plugin() ? eterna_agent_data( $uid ) : null;
?>
<div class="et-pagehead et-pagehead-agent"><div class="et-wrap">
	<?php if ( $a ) : ?>
		<div class="et-agent-hero">
			<div class="et-agent-photo et-agent-photo-lg">
				<?php if ( $a['photo'] ) : ?>
					<img src="<?php echo esc_url( $a['photo'] ); ?>" alt="<?php echo esc_attr( $a['name'] ); ?>">
				<?php else : ?>
					<span class="et-agent-initials"><?php echo esc_html( mb_substr( $a['name'], 0, 1 ) ); ?></span>
				<?php endif; ?>
			</div>
			<div>
				<h1><?php echo esc_html( $a['name'] ); ?></h1>
				<?php if ( $a['title'] ) : ?>
					<p class="et-pagehead-sub"><?php echo esc_html( $a['title'] ); ?></p>
				<?php endif; ?>
				<p class="et-agent-links">
					<?php if ( $a['phone'] ) : ?>
						<a class="et-btn et-btn-primary" href="<?php echo esc_attr( eterna_tel_href( $a['phone'] ) ); ?>"><?php echo esc_html( $a['phone'] ); ?></a>
					<?php endif; ?>
					<a class="et-btn et-btn-light" href="mailto:<?php echo esc_attr( antispambot( $a['email'] ) ); ?>"><?php echo esc_html( antispambot( $a['email'] ) ); ?></a>
				</p>
				<?php if ( $a['langs'] ) : ?>
					<p class="et-pagehead-sub"><?php eterna_e( 'Beszélt nyelvek:', 'Languages:' ); ?> <?php echo esc_html( $a['langs'] ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	<?php else : ?>
		<h1><?php the_archive_title(); ?></h1>
	<?php endif; ?>
</div></div>

<div class="et-wrap et-section et-single-grid">
	<?php eterna_edit_pill( current_user_can( 'edit_user', $uid ) ? ( get_current_user_id() === $uid ? admin_url( 'profile.php' ) : get_edit_user_link( $uid ) ) : '', eterna_t( 'Adatlap szerkesztése', 'Edit profile' ), 'et-edit-inline et-edit-wide' ); ?>
	<div class="et-single-main">
		<?php if ( $a && $a['bio'] ) : ?>
			<section class="et-box"><h2><?php eterna_e( 'Bemutatkozás', 'About me' ); ?></h2><div class="et-desc"><?php echo wp_kses_post( wpautop( $a['bio'] ) ); ?></div></section>
		<?php endif; ?>
		<h2 class="et-h2"><?php echo esc_html( sprintf( eterna_t( 'Ingatlanjaim (%d)', 'My properties (%d)' ), (int) $wp_query->found_posts ) ); ?></h2>
		<?php
		if ( eterna_has_plugin() ) {
			echo eterna_cards( wp_list_pluck( $wp_query->posts, 'ID' ), 2 ); // phpcs:ignore
		}
		the_posts_pagination( array( 'prev_text' => '‹', 'next_text' => '›' ) );
		?>
	</div>
	<aside class="et-single-side" id="kapcsolat">
		<div class="et-box et-contact-box">
			<h2><?php eterna_e( 'Írjon nekem', 'Contact me' ); ?></h2>
			<?php
			if ( eterna_has_plugin() ) {
				echo eterna_inquiry_form( 0, $uid ); // phpcs:ignore
			}
			?>
		</div>
	</aside>
</div>
<?php
get_footer();
