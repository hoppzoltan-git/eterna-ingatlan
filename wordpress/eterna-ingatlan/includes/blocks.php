<?php
/**
 * Blokkok a WordPress szerkesztőhöz: bármelyik oldalba beszúrhatók a „+” gombbal.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'block_categories_all', function ( $cats ) {
	array_unshift( $cats, array( 'slug' => 'eterna', 'title' => 'Eterna Ingatlan' ) );
	return $cats;
} );

add_action( 'init', function () {
	wp_register_script(
		'eterna-blocks',
		ETERNA_URL . 'assets/blocks.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
		ETERNA_VERSION,
		true
	);

	$blocks = array(
		'kereso'     => array(
			'render'     => function () {
				return '<div class="et-block et-block-kereso">' . eterna_search_form( 'hero' ) . '</div>';
			},
			'attributes' => array(),
		),
		'ingatlanok' => array(
			'render'     => function ( $a ) {
				$ids  = eterna_featured_ids( max( 1, (int) $a['db'] ), ! empty( $a['csakKiemelt'] ), $a['ugylet'] );
				$more = $a['gomb'] ? '<p class="et-more"><a class="et-btn et-btn-outline" href="' . esc_url( eterna_url( get_post_type_archive_link( ETERNA_PT ) ) ) . '">' . esc_html( eterna_t( 'További ingatlanok', 'More properties' ) ) . '</a></p>' : '';
				return '<div class="et-block et-block-ingatlanok">' . eterna_cards( $ids, 3 ) . $more . '</div>';
			},
			'attributes' => array(
				'db'          => array( 'type' => 'number', 'default' => 6 ),
				'csakKiemelt' => array( 'type' => 'boolean', 'default' => true ),
				'ugylet'      => array( 'type' => 'string', 'default' => '' ),
				'gomb'        => array( 'type' => 'boolean', 'default' => true ),
			),
		),
		'munkatarsak' => array(
			'render'     => function () {
				$out = '<div class="et-block et-agents">';
				foreach ( eterna_agents() as $u ) {
					$out .= eterna_agent_card( $u->ID );
				}
				return $out . '</div>';
			},
			'attributes' => array(),
		),
		'kedvencek'  => array(
			'render'     => function () {
				return '<div class="et-block" id="et-favorites"><p class="et-empty">…</p></div>';
			},
			'attributes' => array(),
		),
		'terkep'     => array(
			'render'     => function ( $a ) {
				$ids = get_posts(
					array(
						'post_type'      => ETERNA_PT,
						'post_status'    => 'publish',
						'posts_per_page' => 500,
						'fields'         => 'ids',
						'meta_query'     => eterna_build_meta_query( array_fill_keys( array_keys( eterna_search_params() ), '' ) ), // phpcs:ignore
					)
				);
				$map = eterna_map( eterna_map_points( $ids ), max( 250, (int) $a['magassag'] ) );
				return '<div class="et-block et-block-terkep">' . ( $map ? $map : '<p class="et-empty">' . esc_html( eterna_t( 'Még nincs térképen megjelölt ingatlan.', 'No properties on the map yet.' ) ) . '</p>' ) . '</div>';
			},
			'attributes' => array(
				'magassag' => array( 'type' => 'number', 'default' => 480 ),
			),
		),
		'kapcsolat'  => array(
			'render'     => function () {
				return '<div class="et-block et-block-kapcsolat" id="kapcsolat">' . eterna_inquiry_form( 0, 0 ) . '</div>';
			},
			'attributes' => array(),
		),
	);

	foreach ( $blocks as $name => $b ) {
		register_block_type(
			'eterna/' . $name,
			array(
				'editor_script'   => 'eterna-blocks',
				'render_callback' => $b['render'],
				'attributes'      => $b['attributes'],
			)
		);
	}
} );
