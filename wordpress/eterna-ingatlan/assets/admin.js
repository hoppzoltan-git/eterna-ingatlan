/* Eterna Ingatlan – ingatlan-űrlap: galéria, térkép, kerület, árelőnézet. */
( function ( $ ) {
	'use strict';

	/* ---------- Galéria ---------- */
	var $list = $( '#et-gallery' ),
		$input = $( '#et_galeria' ),
		frame;

	function syncGallery() {
		var ids = $list.children( 'li' ).map( function () {
			return $( this ).data( 'id' );
		} ).get();
		$input.val( ids.join( ',' ) );
		$list.children( 'li' ).removeClass( 'et-cover' ).first().addClass( 'et-cover' );
	}

	$list.sortable( { update: syncGallery, tolerance: 'pointer' } );
	syncGallery();

	$( '#et-add-photos' ).on( 'click', function ( e ) {
		e.preventDefault();
		if ( ! frame ) {
			frame = wp.media( {
				title: 'Fényképek kiválasztása',
				button: { text: 'Hozzáadás a hirdetéshez' },
				library: { type: 'image' },
				multiple: 'add'
			} );
			frame.on( 'select', function () {
				var existing = $input.val().split( ',' );
				frame.state().get( 'selection' ).each( function ( att ) {
					var a = att.toJSON();
					if ( existing.indexOf( String( a.id ) ) !== -1 ) {
						return;
					}
					var url = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
					$list.append( '<li data-id="' + a.id + '"><img src="' + url + '" alt=""><button type="button" class="et-remove" title="Kép törlése">×</button></li>' );
				} );
				syncGallery();
			} );
		}
		frame.open();
	} );

	$list.on( 'click', '.et-remove', function () {
		$( this ).closest( 'li' ).remove();
		syncGallery();
	} );

	/* ---------- Kerület csak Budapestnél ---------- */
	function toggleDistrict() {
		var bp = $( '#et_megye' ).val() === 'budapest';
		$( '.et-field-kerulet' ).toggle( bp );
		if ( bp && ! $( '#et_telepules' ).val() ) {
			$( '#et_telepules' ).val( 'Budapest' );
		}
	}
	$( '#et_megye' ).on( 'change', toggleDistrict );
	toggleDistrict();

	/* ---------- Ár előnézet ---------- */
	function pricePreview() {
		var raw = String( $( '#et_ar' ).val() || '' ).replace( /[^0-9]/g, '' ),
			kiado = $( '#et_ugylet' ).val() === 'kiado',
			txt = '';
		if ( raw ) {
			txt = 'A weboldalon így jelenik meg: ' + Number( raw ).toLocaleString( 'hu-HU' ) + ( kiado ? ' Ft/hó' : ' Ft' );
		}
		$( '.et-price-preview' ).text( txt );
	}
	$( '#et_ar, #et_ugylet' ).on( 'input change', pricePreview );
	pricePreview();

	/* ---------- Térkép ---------- */
	var mapEl = document.getElementById( 'et-map' );
	if ( ! mapEl || typeof L === 'undefined' ) {
		return;
	}
	L.Icon.Default.imagePath = mapEl.dataset.icons || ( ( window.etLeafletImg ) || '' );
	var lat = parseFloat( $( '#et_lat' ).val() ),
		lng = parseFloat( $( '#et_lng' ).val() ),
		has = ! isNaN( lat ) && ! isNaN( lng ),
		map = L.map( mapEl ).setView( has ? [ lat, lng ] : [ 47.16, 19.5 ], has ? 16 : 7 ),
		marker = null;

	L.tileLayer( 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
		maxZoom: 19,
		attribution: '&copy; OpenStreetMap'
	} ).addTo( map );

	function setMarker( latlng, zoom ) {
		if ( ! marker ) {
			marker = L.marker( latlng, { draggable: true } ).addTo( map );
			marker.on( 'dragend', function () {
				save( marker.getLatLng() );
			} );
		} else {
			marker.setLatLng( latlng );
		}
		save( latlng );
		if ( zoom ) {
			map.setView( latlng, zoom );
		}
	}
	function save( ll ) {
		$( '#et_lat' ).val( ll.lat.toFixed( 7 ) );
		$( '#et_lng' ).val( ll.lng.toFixed( 7 ) );
	}
	if ( has ) {
		setMarker( L.latLng( lat, lng ) );
	}
	map.on( 'click', function ( e ) {
		setMarker( e.latlng );
		$( '#et-geocode-msg' ).text( 'A jelölő áthelyezve. Ne felejtsd el elmenteni az ingatlant!' );
	} );
	// A rejtett / később megjelenő térkép méretének frissítése.
	setTimeout( function () {
		map.invalidateSize();
	}, 400 );

	$( '#et-geocode' ).on( 'click', function () {
		var parts = [ $( '#et_cim' ).val(), $( '#et_telepules' ).val() ];
		var kerulet = $( '#et_kerulet' ).val();
		if ( kerulet && $( '#et_megye' ).val() === 'budapest' ) {
			parts.push( kerulet + '. kerület' );
		}
		var q = parts.filter( Boolean ).join( ', ' );
		var $msg = $( '#et-geocode-msg' );
		if ( ! $( '#et_telepules' ).val() ) {
			$msg.text( 'Előbb add meg legalább a települést.' );
			return;
		}
		$msg.text( 'Keresés…' );
		$.getJSON( 'https://nominatim.openstreetmap.org/search', {
			format: 'json',
			limit: 1,
			countrycodes: 'hu',
			q: q
		} ).done( function ( r ) {
			if ( r && r.length ) {
				setMarker( L.latLng( parseFloat( r[ 0 ].lat ), parseFloat( r[ 0 ].lon ) ), $( '#et_cim' ).val() ? 17 : 13 );
				$msg.text( 'Megvan! Ha nem pontos, kattints a térképen a jó helyre.' );
			} else {
				$msg.text( 'Nem találtam ezt a címet. Kattints a térképen az ingatlan helyére.' );
			}
		} ).fail( function () {
			$msg.text( 'A keresés most nem sikerült. Kattints a térképen az ingatlan helyére.' );
		} );
	} );
}( jQuery ) );
