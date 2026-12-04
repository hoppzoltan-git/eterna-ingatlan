/* Eterna téma – mobilmenü, rendezés. */
( function () {
	var b = document.querySelector( '.et-burger' ), n = document.getElementById( 'et-nav' );
	if ( b && n ) {
		b.addEventListener( 'click', function () {
			var hd = document.querySelector( '.et-header' );
			if ( hd ) {
				n.style.top = hd.getBoundingClientRect().bottom + 'px';
			}
			var open = n.classList.toggle( 'is-open' );
			b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			document.body.classList.toggle( 'et-nav-open', open );
		} );
	}
	document.querySelectorAll( '.et-autosubmit' ).forEach( function ( s ) {
		s.addEventListener( 'change', function () {
			s.form.submit();
		} );
	} );
	/* Üres keresőmezők ne kerüljenek a címbe. */
	document.querySelectorAll( 'form.et-search' ).forEach( function ( f ) {
		f.addEventListener( 'submit', function () {
			f.querySelectorAll( 'input, select' ).forEach( function ( i ) {
				if ( ( i.type === 'radio' || i.type === 'checkbox' ) ? ( i.checked && ! i.value ) : ! i.value ) {
					i.disabled = true;
				}
			} );
		} );
	} );
	var h = document.querySelector( '.et-header' );
	if ( h ) {
		window.addEventListener( 'scroll', function () {
			h.classList.toggle( 'is-scrolled', window.scrollY > 40 );
		}, { passive: true } );
	}
	/* Vissza az oldal tetejére – finoman görgetve. */
	var top = document.querySelector( '.et-totop' );
	if ( top ) {
		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var toggle = function () {
			top.classList.toggle( 'is-visible', window.scrollY > 600 );
		};
		window.addEventListener( 'scroll', toggle, { passive: true } );
		toggle();
		top.addEventListener( 'click', function () {
			window.scrollTo( { top: 0, behavior: reduce ? 'auto' : 'smooth' } );
			var skip = document.querySelector( '.et-logo a' );
			if ( skip ) {
				skip.focus( { preventScroll: true } );
			}
		} );
	}
}() );
