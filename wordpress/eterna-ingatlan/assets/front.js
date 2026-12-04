/* Eterna Ingatlan – weboldal: kedvencek, térképek, galéria. */
( function () {
	'use strict';
	var C = window.ETERNA || { i18n: {} };
	var KEY = 'eterna_favs';

	/* ---------- Kedvencek ---------- */
	function getFavs() {
		try {
			var v = JSON.parse( window.localStorage.getItem( KEY ) || '[]' );
			return Array.isArray( v ) ? v.map( Number ).filter( Boolean ) : [];
		} catch ( e ) {
			return [];
		}
	}
	function setFavs( list ) {
		try {
			window.localStorage.setItem( KEY, JSON.stringify( list ) );
		} catch ( e ) {}
		refreshFavs();
	}
	function refreshFavs() {
		var favs = getFavs();
		document.querySelectorAll( '.et-fav' ).forEach( function ( b ) {
			var on = favs.indexOf( Number( b.dataset.id ) ) !== -1;
			b.classList.toggle( 'is-on', on );
			var label = on ? C.i18n.remove : C.i18n.add;
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			b.setAttribute( 'title', label );
			b.setAttribute( 'aria-label', label );
		} );
		document.querySelectorAll( '.et-fav-count' ).forEach( function ( el ) {
			el.textContent = favs.length;
			el.classList.toggle( 'has', favs.length > 0 );
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.et-fav' );
		if ( ! b ) {
			return;
		}
		e.preventDefault();
		var id = Number( b.dataset.id ), favs = getFavs(), i = favs.indexOf( id );
		if ( i === -1 ) {
			favs.push( id );
		} else {
			favs.splice( i, 1 );
		}
		setFavs( favs );
		var box = b.closest( '#et-favorites' );
		if ( box && i !== -1 ) {
			var card = b.closest( '.et-card' );
			if ( card ) {
				card.remove();
			}
			if ( ! getFavs().length ) {
				box.innerHTML = '<p class="et-empty">' + C.i18n.empty + '</p>';
			}
		}
	} );

	function loadFavPage() {
		var box = document.getElementById( 'et-favorites' );
		if ( ! box ) {
			return;
		}
		var favs = getFavs();
		if ( ! favs.length ) {
			box.innerHTML = '<p class="et-empty">' + C.i18n.empty + '</p>';
			return;
		}
		var url = C.rest + 'cards?ids=' + favs.join( ',' ) + ( C.lang === 'en' ? '&lang=en' : '' );
		var req = C.staticCards
			? fetch( C.staticCards ).then( function ( r ) {
				return r.json();
			} ).then( function ( map ) {
				var ids = favs.filter( function ( id ) {
					return map[ id ];
				} );
				return { ids: ids, html: ids.length ? '<div class="et-cards et-cols-3">' + ids.map( function ( id ) {
					return map[ id ];
				} ).join( '' ) + '</div>' : '' };
			} )
			: fetch( url ).then( function ( r ) {
				return r.json();
			} );
		req.then( function ( d ) {
			// Ami időközben törlődött, azt kivesszük a kedvencek közül is.
			setFavs( ( d.ids || [] ).map( Number ) );
			box.innerHTML = d.html || '<p class="et-empty">' + C.i18n.empty + '</p>';
			refreshFavs();
		} ).catch( function () {
			box.innerHTML = '<p class="et-empty">' + C.i18n.empty + '</p>';
		} );
	}

	/* ---------- Térképek ---------- */
	function esc( s ) {
		return String( s || '' ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
	/* A térkép-könyvtár (Leaflet) csak akkor töltődik le, ha egy térkép a képernyő közelébe ér. */
	var leafletLoading = null;
	function loadLeaflet() {
		if ( typeof L !== 'undefined' ) {
			return Promise.resolve();
		}
		if ( leafletLoading ) {
			return leafletLoading;
		}
		leafletLoading = new Promise( function ( resolve, reject ) {
			var css = document.createElement( 'link' );
			css.rel = 'stylesheet';
			css.href = C.leaflet.css;
			document.head.appendChild( css );
			var js = document.createElement( 'script' );
			js.src = C.leaflet.js;
			js.onload = resolve;
			js.onerror = reject;
			document.head.appendChild( js );
		} );
		return leafletLoading;
	}
	function initMaps() {
		var maps = document.querySelectorAll( '.et-map' );
		if ( ! maps.length || ! C.leaflet ) {
			if ( maps.length && typeof L !== 'undefined' ) {
				drawMaps();
			}
			return;
		}
		var go = function () {
			loadLeaflet().then( drawMaps );
		};
		if ( ! ( 'IntersectionObserver' in window ) ) {
			go();
			return;
		}
		var io = new IntersectionObserver( function ( entries ) {
			if ( entries.some( function ( e ) {
				return e.isIntersecting;
			} ) ) {
				io.disconnect();
				go();
			}
		}, { rootMargin: '400px' } );
		maps.forEach( function ( m ) {
			io.observe( m );
		} );
	}
	function drawMaps() {
		document.querySelectorAll( '.et-map' ).forEach( function ( el ) {
			if ( el._etMap ) {
				return;
			}
			var pts;
			try {
				pts = JSON.parse( el.dataset.points || '[]' );
			} catch ( e ) {
				pts = [];
			}
			if ( ! pts.length ) {
				return;
			}
			var single = el.classList.contains( 'et-map-single' );
			var map = L.map( el, { scrollWheelZoom: false } );
			el._etMap = map;
			L.tileLayer( 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
				maxZoom: 19,
				attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
			} ).addTo( map );
			var icon = L.divIcon( { className: 'et-pin', html: '<span></span>', iconSize: [ 30, 40 ], iconAnchor: [ 15, 40 ], popupAnchor: [ 0, -36 ] } );
			var bounds = [];
			pts.forEach( function ( p ) {
				var m = L.marker( [ p.lat, p.lng ], { icon: icon } ).addTo( map );
				bounds.push( [ p.lat, p.lng ] );
				if ( ! single ) {
					m.bindPopup(
						'<a class="et-pop" href="' + esc( p.url ) + '">' +
						( p.img ? '<img src="' + esc( p.img ) + '" alt="">' : '' ) +
						'<strong>' + esc( p.price ) + '</strong><span>' + esc( p.title ) + '</span><small>' + esc( p.loc ) + '</small></a>'
					);
				}
			} );
			if ( single || bounds.length === 1 ) {
				map.setView( bounds[ 0 ], single ? 15 : 14 );
			} else {
				map.fitBounds( bounds, { padding: [ 30, 30 ], maxZoom: 15 } );
			}
			setTimeout( function () {
				map.invalidateSize();
			}, 300 );
		} );
	}

	/* ---------- Galéria + nagyító ---------- */
	function initGallery() {
		var g = document.querySelector( '.et-gallery-main' );
		if ( ! g ) {
			return;
		}
		var items = Array.prototype.slice.call( document.querySelectorAll( '[data-et-full]' ) );
		var urls = [];
		items.forEach( function ( it ) {
			if ( urls.indexOf( it.dataset.etFull ) === -1 ) {
				urls.push( it.dataset.etFull );
			}
		} );
		if ( ! urls.length ) {
			return;
		}
		var idx = 0, box, img, counter;
		function show( i ) {
			idx = ( i + urls.length ) % urls.length;
			img.src = urls[ idx ];
			counter.textContent = ( idx + 1 ) + ' / ' + urls.length;
		}
		function open( i ) {
			if ( ! box ) {
				box = document.createElement( 'div' );
				box.className = 'et-lightbox';
				box.innerHTML = '<button class="et-lb-close" aria-label="Bezárás">×</button><button class="et-lb-prev" aria-label="Előző">‹</button><img alt=""><button class="et-lb-next" aria-label="Következő">›</button><div class="et-lb-count"></div>';
				document.body.appendChild( box );
				img = box.querySelector( 'img' );
				counter = box.querySelector( '.et-lb-count' );
				box.querySelector( '.et-lb-close' ).onclick = close;
				box.querySelector( '.et-lb-prev' ).onclick = function () { show( idx - 1 ); };
				box.querySelector( '.et-lb-next' ).onclick = function () { show( idx + 1 ); };
				box.addEventListener( 'click', function ( e ) {
					if ( e.target === box ) {
						close();
					}
				} );
				var sx = null;
				box.addEventListener( 'touchstart', function ( e ) { sx = e.touches[ 0 ].clientX; }, { passive: true } );
				box.addEventListener( 'touchend', function ( e ) {
					if ( sx === null ) {
						return;
					}
					var dx = e.changedTouches[ 0 ].clientX - sx;
					if ( Math.abs( dx ) > 40 ) {
						show( idx + ( dx < 0 ? 1 : -1 ) );
					}
					sx = null;
				} );
			}
			show( i );
			box.classList.add( 'open' );
			document.body.style.overflow = 'hidden';
		}
		function close() {
			box.classList.remove( 'open' );
			document.body.style.overflow = '';
		}
		document.addEventListener( 'keydown', function ( e ) {
			if ( ! box || ! box.classList.contains( 'open' ) ) {
				return;
			}
			if ( e.key === 'Escape' ) {
				close();
			} else if ( e.key === 'ArrowLeft' ) {
				show( idx - 1 );
			} else if ( e.key === 'ArrowRight' ) {
				show( idx + 1 );
			}
		} );
		items.forEach( function ( it ) {
			it.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				open( urls.indexOf( it.dataset.etFull ) );
			} );
		} );
	}

	/* ---------- Küldés (megosztás) ---------- */
	function initShare() {
		var isMobile = /Android|iPhone|iPad|iPod/i.test( navigator.userAgent );
		document.querySelectorAll( '.et-share' ).forEach( function ( box ) {
			var btn = box.querySelector( '.et-share-btn' ),
				menu = box.querySelector( '.et-share-menu' ),
				note = box.querySelector( '.et-share-note' ),
				url = box.dataset.url,
				title = box.dataset.title;
			function close() {
				menu.hidden = true;
				btn.setAttribute( 'aria-expanded', 'false' );
			}
			function copy( msg ) {
				var done = function () {
					note.textContent = msg || C.i18n.copied;
				};
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( url ).then( done, function () {
						window.prompt( '', url );
					} );
				} else {
					window.prompt( '', url );
				}
				done();
			}
			btn.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				var open = menu.hidden;
				menu.hidden = ! open;
				btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				note.textContent = '';
				if ( open ) {
					var first = menu.querySelector( 'a, button:not([hidden])' );
					if ( first ) {
						first.focus();
					}
				}
			} );
			var native = box.querySelector( '.et-share-native' );
			if ( native && navigator.share ) {
				native.hidden = false;
				native.addEventListener( 'click', function () {
					navigator.share( { title: title, url: url } ).catch( function () {} );
				} );
			}
			box.querySelector( '.et-share-copy' ).addEventListener( 'click', function () {
				copy();
			} );
			// Számítógépen a Messenger-hivatkozás nem nyílik meg: a linket kimásoljuk, és megnyitjuk a Messengert.
			var m = box.querySelector( '[data-et-messenger]' );
			if ( m && ! isMobile ) {
				m.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					copy( C.i18n.msgr );
					window.open( 'https://www.messenger.com/', '_blank', 'noopener' );
				} );
			}
			// Viber és SMS csak telefonon értelmes: számítógépen elrejtjük.
			if ( ! isMobile ) {
				box.querySelectorAll( 'a[href^="sms:"], a[href^="viber:"]' ).forEach( function ( a ) {
					a.hidden = true;
					a.style.display = 'none';
				} );
			}
			document.addEventListener( 'click', function ( e ) {
				if ( ! box.contains( e.target ) ) {
					close();
				}
			} );
			box.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Escape' ) {
					close();
					btn.focus();
				}
			} );
		} );
	}

	/* ---------- Ár mezők: ezres tagolás gépelés közben ---------- */
	function initNumberInputs() {
		document.querySelectorAll( '.et-search input[name^="ar_"]' ).forEach( function ( inp ) {
			inp.addEventListener( 'input', function () {
				var d = inp.value.replace( /\D/g, '' );
				inp.value = d ? Number( d ).toLocaleString( 'hu-HU' ) : '';
			} );
		} );
	}

	function ready( fn ) {
		if ( document.readyState !== 'loading' ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}
	ready( function () {
		refreshFavs();
		loadFavPage();
		initMaps();
		initGallery();
		initNumberInputs();
		initShare();
	} );
	window.eternaInitMaps = initMaps;
}() );
