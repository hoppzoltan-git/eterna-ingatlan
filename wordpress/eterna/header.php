<?php
/**
 * Fejléc. Minden szövege a „Weboldal beállításai” oldalon módosítható.
 */
$phone    = eterna_opt( 'eterna_phone' );
$hours    = eterna_txt( 'eterna_hours' );
$favs     = eterna_opt( 'eterna_show_favs' ) ? eterna_favorites_url() : '';
$cta_text = eterna_txt( 'eterna_cta_text' );
$cta_link = eterna_opt( 'eterna_cta_link' );
if ( $cta_link ) {
	$cta_href = ( 0 === strpos( $cta_link, '/' ) ) ? eterna_url( home_url( $cta_link ) ) : $cta_link;
} else {
	$cta_href = $phone ? eterna_tel_href( $phone ) : '';
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text skip-link" href="#tartalom"><?php eterna_e( 'Ugrás a tartalomra', 'Skip to content' ); ?></a>

<?php if ( eterna_opt( 'eterna_show_topbar' ) ) : ?>
<div class="et-topbar">
	<div class="et-wrap">
		<div class="et-topbar-left">
			<?php if ( $phone ) : ?>
				<a href="<?php echo esc_attr( eterna_tel_href( $phone ) ); ?>" class="et-top-phone"><svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path fill="currentColor" d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg><?php echo esc_html( $phone ); ?></a>
			<?php endif; ?>
			<?php if ( $hours ) : ?>
				<span class="et-top-hours"><?php echo esc_html( $hours ); ?></span>
			<?php endif; ?>
		</div>
		<div class="et-topbar-right">
			<?php if ( $favs ) : ?>
				<a class="et-top-favs" href="<?php echo esc_url( $favs ); ?>"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M12 21s-7.5-4.6-10-9.3C.4 8.4 2.3 4.5 6 4.1c2.1-.2 3.9.9 6 3.1 2.1-2.2 3.9-3.3 6-3.1 3.7.4 5.6 4.3 4 7.6C19.5 16.4 12 21 12 21z"/></svg><span class="et-fav-label"><?php eterna_e( 'Kedvencek', 'Favourites' ); ?></span> <span class="et-fav-count">0</span></a>
			<?php endif; ?>
			<?php if ( function_exists( 'eterna_switch_url' ) && eterna_opt( 'eterna_show_lang' ) ) : ?>
				<span class="et-lang">
					<a href="<?php echo esc_url( eterna_switch_url( 'hu' ) ); ?>" class="<?php echo 'hu' === eterna_lang() ? 'is-active' : ''; ?>" hreflang="hu" lang="hu" title="Magyar">HU</a>
					<a href="<?php echo esc_url( eterna_switch_url( 'en' ) ); ?>" class="<?php echo 'en' === eterna_lang() ? 'is-active' : ''; ?>" hreflang="en" lang="en" title="English">EN</a>
				</span>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php endif; ?>

<header class="et-header">
	<div class="et-wrap et-header-inner">
		<div class="et-logo">
			<?php
			$logo_id = (int) get_theme_mod( 'custom_logo' );
			if ( $logo_id && wp_attachment_is_image( $logo_id ) ) {
				echo '<a href="' . esc_url( eterna_url( home_url( '/' ) ) ) . '" rel="home">' . wp_get_attachment_image( $logo_id, 'medium', false, array( 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '260px' ) ) . '</a>';
			} else {
				echo '<a class="et-logo-text" href="' . esc_url( eterna_url( home_url( '/' ) ) ) . '" rel="home"><span class="et-logo-mark" aria-hidden="true">' . esc_html( mb_substr( get_bloginfo( 'name' ), 0, 1 ) ) . '</span>' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
			}
			?>
		</div>
		<button class="et-burger" aria-controls="et-nav" aria-expanded="false" aria-label="<?php eterna_e( 'Menü', 'Menu' ); ?>"><span></span><span></span><span></span></button>
		<nav id="et-nav" class="et-nav" aria-label="<?php eterna_e( 'Főmenü', 'Main menu' ); ?>">
			<?php eterna_nav_menu(); ?>
			<?php if ( $cta_text && $cta_href ) : ?>
				<a class="et-btn et-btn-primary et-nav-cta" href="<?php echo esc_attr( $cta_href ); ?>"><?php echo esc_html( $cta_text ); ?></a>
			<?php endif; ?>
		</nav>
		<?php eterna_edit_pill( eterna_settings_url( 'header' ), eterna_t( 'Fejléc', 'Header' ), 'et-edit-header' ); ?>
	</div>
</header>
<main id="tartalom" class="et-main">
