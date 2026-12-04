/* Bemutató oldal: keresés, rendezés és űrlapok szerver nélkül. */
( function () {
	'use strict';
	var en = document.documentElement.lang === 'en';

	// Űrlapküldés helyett tájékoztatás.
	document.querySelectorAll( 'form[data-demo-form]' ).forEach( function ( f ) {
		f.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var m = document.createElement( 'div' );
			m.className = 'demo-msg';
			m.textContent = en ? 'Demo site: messages are sent on the live website.' : 'Bemutató oldal: az üzenetküldés az éles weboldalon működik.';
			f.parentNode.insertBefore( m, f );
		} );
	} );

	// Kereső: a paramétereket a lista oldalnak adjuk át (#…).
	document.querySelectorAll( 'form.et-search' ).forEach( function ( f ) {
		f.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var p = new URLSearchParams();
			new FormData( f ).forEach( function ( v, k ) {
				v = String( v ).replace( /[\s ]/g, k.indexOf( 'ar_' ) === 0 ? '' : ' ' ).trim();
				if ( v && k !== 'lang' ) {
					if ( k === 'cimke[]' ) {
						p.append( k, v );
					} else {
						p.set( k, v );
					}
				}
			} );
			var target = ( f.getAttribute( 'action' ) || '' ).split( '#' )[ 0 ];
			var here = location.pathname.replace( /index\.html$/, '' );
			var dest = new URL( target, location.href );
			if ( dest.pathname.replace( /index\.html$/, '' ) === here ) {
				location.hash = p.toString();
			} else {
				location.href = target + ( p.toString() ? '#' + p.toString() : '' );
			}
		} );
	} );

	var list = document.querySelector( '.et-listing-main .et-cards' );
	if ( ! list ) {
		return;
	}
	var cards = Array.prototype.slice.call( list.querySelectorAll( '.et-card' ) );
	var original = cards.slice();
	var sub = document.querySelector( '.et-pagehead-sub' );

	function num( v ) {
		return Number( String( v || '' ).replace( /\D/g, '' ) ) || 0;
	}
	function apply() {
		var p = new URLSearchParams( location.hash.replace( /^#/, '' ) );
		var form = document.querySelector( '.et-search-side' );
		if ( form ) {
			p.forEach( function ( v, k ) {
				var el = form.querySelector( '[name="' + k + '"]' );
				if ( ! el ) {
					return;
				}
				if ( k === 'cimke[]' ) {
					var cb = form.querySelector( '[name="cimke[]"][value="' + v + '"]' );
					if ( cb ) {
						cb.checked = true;
					}
				} else if ( el.type === 'radio' ) {
					var r = form.querySelector( '[name="' + k + '"][value="' + v + '"]' );
					if ( r ) {
						r.checked = true;
					}
				} else if ( el.type === 'checkbox' ) {
					el.checked = true;
				} else {
					el.value = k.indexOf( 'ar_' ) === 0 ? Number( v ).toLocaleString( 'hu-HU' ) : v;
				}
			} );
		}
		var q = ( p.get( 'q' ) || '' ).toLowerCase(), n = 0;
		cards.forEach( function ( c ) {
			var d = c.dataset, ok = true;
			[ 'ugylet', 'tipus', 'megye', 'telepules' ].forEach( function ( k ) {
				if ( p.get( k ) && d[ k ] !== p.get( k ) ) {
					ok = false;
				}
			} );
			if ( p.get( 'ar_min' ) && num( d.ar ) < num( p.get( 'ar_min' ) ) ) ok = false;
			if ( p.get( 'ar_max' ) && num( d.ar ) > num( p.get( 'ar_max' ) ) ) ok = false;
			if ( p.get( 'ter_min' ) && num( d.terulet ) < num( p.get( 'ter_min' ) ) ) ok = false;
			if ( p.get( 'ter_max' ) && num( d.terulet ) > num( p.get( 'ter_max' ) ) ) ok = false;
			if ( p.get( 'szoba_min' ) && num( d.szoba ) < num( p.get( 'szoba_min' ) ) ) ok = false;
			var tags = ( d.cimkek || '' ).split( ' ' );
			p.getAll( 'cimke[]' ).forEach( function ( t ) {
				if ( tags.indexOf( t ) === -1 ) ok = false;
			} );
			if ( q && c.textContent.toLowerCase().indexOf( q ) === -1 ) ok = false;
			c.style.display = ok ? '' : 'none';
			if ( ok ) {
				n++;
			}
		} );
		if ( sub ) {
			sub.textContent = n + ( en ? ' results' : ' találat' );
		}
		var empty = document.getElementById( 'demo-empty' );
		if ( ! n && ! empty ) {
			empty = document.createElement( 'p' );
			empty.id = 'demo-empty';
			empty.className = 'et-empty';
			empty.textContent = en ? 'There are no properties matching your criteria at the moment.' : 'Jelenleg nincs a feltételeknek megfelelő ingatlan.';
			list.parentNode.insertBefore( empty, list.nextSibling );
		} else if ( n && empty ) {
			empty.remove();
		}
	}
	window.addEventListener( 'hashchange', apply );
	apply();

	// Rendezés helyben.
	var sel = document.querySelector( '.et-sort select' );
	if ( sel ) {
		var fresh = sel.cloneNode( true );
		sel.parentNode.replaceChild( fresh, sel );
		fresh.addEventListener( 'change', function () {
			var v = fresh.value, sorted = original.slice();
			if ( v === 'ar_fel' ) sorted.sort( function ( a, b ) { return num( a.dataset.ar ) - num( b.dataset.ar ); } );
			if ( v === 'ar_le' ) sorted.sort( function ( a, b ) { return num( b.dataset.ar ) - num( a.dataset.ar ); } );
			if ( v === 'terulet' ) sorted.sort( function ( a, b ) { return num( b.dataset.terulet ) - num( a.dataset.terulet ); } );
			sorted.forEach( function ( c ) {
				list.appendChild( c );
			} );
		} );
	}
}() );
