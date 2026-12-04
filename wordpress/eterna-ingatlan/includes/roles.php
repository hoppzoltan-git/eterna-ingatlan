<?php
/**
 * „Ingatlanos” szerepkör és a leegyszerűsített admin menü.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eterna_add_roles() {
	$own = array(
		'read'                        => true,
		'upload_files'                => true,
		'edit_ingatlanok'             => true,
		'publish_ingatlanok'          => true,
		'edit_published_ingatlanok'   => true,
		'delete_ingatlanok'           => true,
		'delete_published_ingatlanok' => true,
		'eterna_hivolista'            => true,
		'eterna_erdeklodes'           => true,
		'eterna_naptar'               => true,
		'eterna_dokumentumok'         => true,
	);
	remove_role( 'ingatlanos' );
	add_role( 'ingatlanos', 'Ingatlanos', $own );

	$all = array_merge(
		$own,
		array(
			'edit_others_ingatlanok'   => true,
			'delete_others_ingatlanok' => true,
			'read_private_ingatlanok'  => true,
			'edit_private_ingatlanok'  => true,
			'delete_private_ingatlanok' => true,
			'eterna_hivolista_admin'   => true,
			'eterna_statisztika'       => true,
		)
	);
	foreach ( array( 'administrator', 'editor' ) as $r ) {
		$role = get_role( $r );
		if ( $role ) {
			foreach ( $all as $cap => $grant ) {
				$role->add_cap( $cap, $grant );
			}
		}
	}
}

/** Igaz, ha a bejelentkezett felhasználó „csak” ingatlanos (nem admin). */
function eterna_is_agent_only() {
	return is_user_logged_in() && ! current_user_can( 'manage_options' ) && in_array( 'ingatlanos', (array) wp_get_current_user()->roles, true );
}

/* Az ingatlanosok menüjéből minden felesleges eltűnik. */
add_action( 'admin_menu', function () {
	if ( ! eterna_is_agent_only() ) {
		return;
	}
	remove_menu_page( 'edit.php' );
	remove_menu_page( 'edit-comments.php' );
	remove_menu_page( 'tools.php' );
	remove_submenu_page( 'index.php', 'update-core.php' );
	remove_submenu_page( 'index.php', 'index.php' );
}, 999 );

/* Felső sáv egyszerűsítése. */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! eterna_is_agent_only() ) {
		return;
	}
	foreach ( array( 'wp-logo', 'comments', 'new-post', 'new-media', 'new-page', 'updates', 'search', 'customize' ) as $node ) {
		$bar->remove_node( $node );
	}
}, 999 );

/* Profiloldal: felesleges beállítások elrejtése az ingatlanosok elől. */
add_action( 'admin_head-profile.php', function () {
	if ( ! eterna_is_agent_only() ) {
		return;
	}
	echo '<style>.user-rich-editing-wrap,.user-syntax-highlighting-wrap,.user-admin-color-wrap,.user-comment-shortcuts-wrap,.user-admin-bar-front-wrap,.user-language-wrap,.user-url-wrap,.user-description-wrap,#application-passwords-section,.user-sessions-wrap,.user-profile-picture{display:none}</style>';
} );

/* Kevesebb zavaró figyelmeztetés az ingatlanosoknak. */
add_action( 'admin_head', function () {
	if ( eterna_is_agent_only() ) {
		remove_all_actions( 'admin_notices_update' );
		echo '<style>#footer-thankyou,#footer-upgrade,.update-nag,#contextual-help-link-wrap{display:none!important}</style>';
	}
} );

add_filter( 'admin_footer_text', function () {
	return 'Eterna Ingatlan – kezelőfelület. Elakadtál? Nézd meg a kezelési útmutatót, vagy szólj az adminisztrátornak.';
} );
