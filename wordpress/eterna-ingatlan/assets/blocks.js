/* Eterna Ingatlan – blokkok a szerkesztőben (build nélkül). */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement,
		reg = wp.blocks.registerBlockType,
		SSR = wp.serverSideRender,
		IC = wp.blockEditor.InspectorControls,
		useBlockProps = wp.blockEditor.useBlockProps,
		C = wp.components;

	function preview( name, props, note ) {
		return el(
			'div',
			useBlockProps( { className: 'et-editor-block' } ),
			note ? el( 'div', { className: 'et-editor-note' }, note ) : null,
			el( C.Disabled, null, el( SSR, { block: name, attributes: props.attributes } ) )
		);
	}

	reg( 'eterna/kereso', {
		apiVersion: 2,
		title: 'Ingatlankereső',
		description: 'Kereső űrlap: eladó/kiadó, típus, település, ár, méret.',
		icon: 'search',
		category: 'eterna',
		keywords: [ 'kereső', 'szűrő', 'search' ],
		edit: function ( p ) {
			return preview( 'eterna/kereso', p );
		},
		save: function () {
			return null;
		}
	} );

	reg( 'eterna/ingatlanok', {
		apiVersion: 2,
		title: 'Ingatlanok (kiemelt / legújabb)',
		description: 'Ingatlankártyák rácsban. Jobb oldalt beállíthatod, hány darab és milyen legyen.',
		icon: 'admin-home',
		category: 'eterna',
		keywords: [ 'kiemelt', 'ingatlan', 'lista' ],
		attributes: {
			db: { type: 'number', default: 6 },
			csakKiemelt: { type: 'boolean', default: true },
			ugylet: { type: 'string', default: '' },
			gomb: { type: 'boolean', default: true }
		},
		edit: function ( p ) {
			var a = p.attributes, set = p.setAttributes;
			return el(
				wp.element.Fragment,
				null,
				el(
					IC,
					null,
					el(
						C.PanelBody,
						{ title: 'Beállítások', initialOpen: true },
						el( C.RangeControl, { label: 'Hány ingatlan?', value: a.db, min: 1, max: 24, onChange: function ( v ) { set( { db: v } ); } } ),
						el( C.ToggleControl, { label: 'Elsősorban a kiemelt ingatlanok', help: 'Ha nincs elég kiemelt, a legújabbakkal egészíti ki.', checked: a.csakKiemelt, onChange: function ( v ) { set( { csakKiemelt: v } ); } } ),
						el( C.SelectControl, {
							label: 'Melyik ingatlanok?',
							value: a.ugylet,
							options: [ { label: 'Eladók és kiadók', value: '' }, { label: 'Csak eladók', value: 'elado' }, { label: 'Csak kiadók', value: 'kiado' } ],
							onChange: function ( v ) { set( { ugylet: v } ); }
						} ),
						el( C.ToggleControl, { label: '„További ingatlanok” gomb alatta', checked: a.gomb, onChange: function ( v ) { set( { gomb: v } ); } } )
					)
				),
				preview( 'eterna/ingatlanok', p )
			);
		},
		save: function () {
			return null;
		}
	} );

	reg( 'eterna/munkatarsak', {
		apiVersion: 2,
		title: 'Munkatársaink',
		description: 'A munkatársak fotóval, telefonszámmal. Az adatokat mindenki a saját profiljában adja meg.',
		icon: 'groups',
		category: 'eterna',
		keywords: [ 'csapat', 'ügynök', 'munkatárs' ],
		edit: function ( p ) {
			return preview( 'eterna/munkatarsak', p );
		},
		save: function () {
			return null;
		}
	} );

	reg( 'eterna/kedvencek', {
		apiVersion: 2,
		title: 'Kedvenceim',
		description: 'A látogató által szívvel megjelölt ingatlanok listája.',
		icon: 'heart',
		category: 'eterna',
		edit: function ( p ) {
			return preview( 'eterna/kedvencek', p, 'Itt jelennek meg a látogató kedvenc ingatlanjai (a szerkesztőben üres).' );
		},
		save: function () {
			return null;
		}
	} );

	reg( 'eterna/terkep', {
		apiVersion: 2,
		title: 'Ingatlanok térképen',
		description: 'Az összes aktív ingatlan egy térképen.',
		icon: 'location-alt',
		category: 'eterna',
		attributes: { magassag: { type: 'number', default: 480 } },
		edit: function ( p ) {
			return el(
				wp.element.Fragment,
				null,
				el( IC, null, el( C.PanelBody, { title: 'Beállítások' }, el( C.RangeControl, { label: 'Magasság (képpont)', value: p.attributes.magassag, min: 250, max: 900, step: 10, onChange: function ( v ) { p.setAttributes( { magassag: v } ); } } ) ) ),
				preview( 'eterna/terkep', p, 'A térkép a weboldalon jelenik meg.' )
			);
		},
		save: function () {
			return null;
		}
	} );

	reg( 'eterna/kapcsolat', {
		apiVersion: 2,
		title: 'Kapcsolatfelvételi űrlap',
		description: 'Az üzenetek az „Érdeklődések” menübe és e-mailben érkeznek.',
		icon: 'email-alt',
		category: 'eterna',
		keywords: [ 'űrlap', 'kapcsolat', 'contact' ],
		edit: function ( p ) {
			return preview( 'eterna/kapcsolat', p );
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
