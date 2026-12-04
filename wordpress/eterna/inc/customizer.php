<?php
/**
 * Megjelenés → Testreszabás → „Iroda adatai”: telefon, e-mail, cím, nyitvatartás, közösségi oldalak.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eterna_contact_fields() {
	return array(
		'eterna_phone'    => array( 'Telefonszám', '+36 (30) 734 6747', 'text' ),
		'eterna_email'    => array( 'E-mail cím', 'eternaingatlan@gmail.com', 'text' ),
		'eterna_address'  => array( 'Cím', '7630 Pécs, Mohácsi út 16.', 'text' ),
		'eterna_hours'    => array( 'Nyitvatartás (magyarul)', 'H–V 8:00–20:00, egyeztetett időpontban', 'text' ),
		'eterna_hours_en' => array( 'Nyitvatartás (angolul)', 'Mon–Sun 8:00–20:00, by appointment', 'text' ),
		'eterna_about'    => array( 'Rövid bemutatkozás a láblécben (magyarul)', 'Gyors eladás, jó ár, biztonságos ügyintézés – Pécsen és környékén.', 'textarea' ),
		'eterna_about_en' => array( 'Rövid bemutatkozás a láblécben (angolul)', 'Fast sale, good price, secure administration – in Pécs and the surrounding area.', 'textarea' ),
		'eterna_facebook' => array( 'Facebook oldal címe', '', 'url' ),
		'eterna_instagram' => array( 'Instagram oldal címe', '', 'url' ),
		'eterna_youtube'  => array( 'YouTube csatorna címe', '', 'url' ),
	);
}

function eterna_opt( $key ) {
	$f = eterna_contact_fields();
	return get_theme_mod( $key, isset( $f[ $key ] ) ? $f[ $key ][1] : '' );
}

add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section(
		'eterna_contact',
		array(
			'title'       => 'Iroda adatai (telefon, cím…)',
			'priority'    => 25,
			'description' => 'Ezek jelennek meg a weboldal tetején és alján.',
		)
	);
	foreach ( eterna_contact_fields() as $key => $f ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $f[1],
				'sanitize_callback' => 'url' === $f[2] ? 'esc_url_raw' : ( 'textarea' === $f[2] ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
			)
		);
		$wp_customize->add_control( $key, array( 'label' => $f[0], 'section' => 'eterna_contact', 'type' => 'url' === $f[2] ? 'url' : $f[2] ) );
	}
	$wp_customize->add_setting( 'eterna_color', array( 'default' => '#01b1d7', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'eterna_color', array( 'label' => 'Fő szín', 'section' => 'eterna_contact' ) ) );
} );
