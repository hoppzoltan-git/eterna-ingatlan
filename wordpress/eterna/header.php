<?php
/**
 * Fejléc.
 */
$phone = eterna_opt( 'eterna_phone' );
$hours = 'en' === eterna_lang() ? eterna_opt( 'eterna_hours_en' ) : eterna_opt( 'eterna_hours' );
$favs  = eterna_favorites_url();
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
			<?php if ( function_exists( 'eterna_switch_url' ) ) : ?>
				<span class="et-lang">
					<a href="<?php echo esc_url( eterna_switch_url( 'hu' ) ); ?>" class="<?php echo 'hu' === eterna_lang() ? 'is-active' : ''; ?>" hreflang="hu" lang="hu">HU</a>
					<a href="<?php echo esc_url( eterna_switch_url( 'en' ) ); ?>" class="<?php echo 'en' === eterna_lang() ? 'is-active' : ''; ?>" hreflang="en" lang="en">EN</a>
				</span>
			<?php endif; ?>
		</div>
	</div>
</div>

<header class="et-header">
	<div class="et-wrap et-header-inner">
		<div class="et-logo">
			<?php
			if ( has_custom_logo() ) {
				$logo_id = get_theme_mod( 'custom_logo' );
				echo '<a href="' . esc_url( eterna_url( home_url( '/' ) ) ) . '" rel="home">' . wp_get_attachment_image( $logo_id, 'full', false, array( 'alt' => get_bloginfo( 'name' ) ) ) . '</a>';
			} else {
				echo '<a class="et-logo-text" href="' . esc_url( eterna_url( home_url( '/' ) ) ) . '" rel="home"><span class="et-logo-mark">' . esc_html( mb_substr( get_bloginfo( 'name' ), 0, 1 ) ) . '</span>' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
			}
			?>
		</div>
		<button class="et-burger" aria-controls="et-nav" aria-expanded="false" aria-label="<?php eterna_e( 'Menü', 'Menu' ); ?>"><span></span><span></span><span></span></button>
		<nav id="et-nav" class="et-nav" aria-label="<?php eterna_e( 'Főmenü', 'Main menu' ); ?>">
			<?php eterna_nav_menu(); ?>
			<?php if ( $phone ) : ?>
				<a class="et-btn et-btn-primary et-nav-cta" href="<?php echo esc_attr( eterna_tel_href( $phone ) ); ?>"><?php eterna_e( 'Hívjon minket', 'Call us' ); ?></a>
			<?php endif; ?>
		</nav>
	</div>
</header>
<main id="tartalom" class="et-main">
