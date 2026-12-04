<?php
/**
 * Plugin Name:       Eterna Ingatlan – ingatlankezelő
 * Description:       Egyszerű, magyar nyelvű ingatlankezelés: ingatlanok, munkatársak, kedvencek, térkép, kereső, érdeklődések és hívólista.
 * Version:           1.2.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Eterna Ingatlan
 * License:           GPL-2.0-or-later
 * Text Domain:       eterna-ingatlan
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ETERNA_VERSION', '1.2.0' );
define( 'ETERNA_FILE', __FILE__ );
define( 'ETERNA_DIR', plugin_dir_path( __FILE__ ) );
define( 'ETERNA_URL', plugin_dir_url( __FILE__ ) );

require_once ETERNA_DIR . 'includes/helpers.php';
require_once ETERNA_DIR . 'includes/lang.php';
require_once ETERNA_DIR . 'includes/post-type.php';
require_once ETERNA_DIR . 'includes/tags.php';
require_once ETERNA_DIR . 'includes/admin-ui.php';
require_once ETERNA_DIR . 'includes/roles.php';
require_once ETERNA_DIR . 'includes/agents.php';
require_once ETERNA_DIR . 'includes/calls.php';
require_once ETERNA_DIR . 'includes/documents.php';
require_once ETERNA_DIR . 'includes/viewings.php';
require_once ETERNA_DIR . 'includes/stats.php';
require_once ETERNA_DIR . 'includes/inquiries.php';
require_once ETERNA_DIR . 'includes/search.php';
require_once ETERNA_DIR . 'includes/render.php';
require_once ETERNA_DIR . 'includes/blocks.php';
require_once ETERNA_DIR . 'includes/compat.php';

register_activation_hook( __FILE__, 'eterna_activate' );
function eterna_activate() {
	eterna_register_post_types();
	eterna_add_roles();
	eterna_calls_install_table();
	eterna_docs_install_table();
	eterna_viewings_install_table();
	eterna_stats_install();
	eterna_tags_migrate();
	eterna_agents_rewrite();
	flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/* Ha a bővítmény frissül, a tábla és a jogosultságok is frissüljenek. */
add_action( 'admin_init', function () {
	if ( get_option( 'eterna_db_version' ) !== ETERNA_VERSION ) {
		eterna_add_roles();
		eterna_calls_install_table();
		eterna_docs_install_table();
		eterna_viewings_install_table();
		eterna_stats_install();
		eterna_tags_migrate();
		update_option( 'eterna_db_version', ETERNA_VERSION );
		flush_rewrite_rules();
	}
} );
