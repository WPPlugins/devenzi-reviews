/* Devenzi Reviews on the page: "Read more" for long reviews, previous/next for the carousel and – only when switched
   on – moving on by itself, with a pause button (WCAG 2.2.2). Without this script every review is fully readable.
   Two clicks for privacy (when the site switches it on): the reviews wait in a <template> until the visitor clicks
   "Show the reviews" or a cookie banner gives consent for "marketing" (WP Consent API); other banners can call
   window.devenziReviews.consent() or dispatch the event "devenzi-reviews-consent". */
( function () {
	var __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : function ( s ) {
		return s;
	};
	var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function readMore( root ) {
		root.querySelectorAll( '.dzr-text--short, .dzr-text--medium' ).forEach( function ( text ) {
			var next = text.nextElementSibling;
			if ( next && next.classList.contains( 'dzr-read' ) ) {
				next.remove();
			}
			text.classList.remove( 'is-open' );
			if ( text.scrollHeight - text.clientHeight < 4 ) {
				return;
			}
			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'dzr-read';
			btn.textContent = __( 'Read more', 'devenzi-reviews' );
			btn.setAttribute( 'aria-expanded', 'false' );
			btn.addEventListener( 'click', function () {
				var open = text.classList.toggle( 'is-open' );
				btn.textContent = open ? __( 'Show less', 'devenzi-reviews' ) : __( 'Read more', 'devenzi-reviews' );
				btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
			text.after( btn );
		} );
	}

	function carousel( root ) {
		var track = root.querySelector( '.dzr-track' );
		var nav = root.querySelector( '.dzr-nav' );
		if ( ! track || ! nav ) {
			return;
		}
		var prev = nav.querySelector( '[data-dzr="prev"]' );
		var next = nav.querySelector( '[data-dzr="next"]' );
		var pause = nav.querySelector( '[data-dzr="pause"]' );
		function step() {
			var card = track.querySelector( '.dzr-card' );
			var gap = parseFloat( getComputedStyle( track ).columnGap ) || 16;
			return card ? card.getBoundingClientRect().width + gap : track.clientWidth;
		}
		function update() {
			var max = track.scrollWidth - track.clientWidth - 2;
			nav.hidden = max <= 0;
			prev.disabled = track.scrollLeft <= 2;
			next.disabled = track.scrollLeft >= max;
		}
		function go( dir ) {
			var max = track.scrollWidth - track.clientWidth - 2;
			var to = track.scrollLeft + dir * step();
			if ( dir > 0 && track.scrollLeft >= max ) {
				to = 0;
			}
			track.scrollTo( { left: to, behavior: still ? 'auto' : 'smooth' } );
		}
		prev.addEventListener( 'click', function () {
			go( -1 );
		} );
		next.addEventListener( 'click', function () {
			go( 1 );
		} );
		// The first visible card stays first when the width changes (Safari re-snaps to the end otherwise).
		var first = 0;
		var width = track.clientWidth;
		var holdUntil = 0;
		function target() {
			return Math.min( first * step(), track.scrollWidth - track.clientWidth );
		}
		function keepFirst() {
			// Safari snaps again a moment after the resize: for a short while every jump goes back.
			holdUntil = Date.now() + 500;
			track.scrollLeft = target();
		}
		track.addEventListener( 'scroll', function () {
			// Safari scrolls before the resize is reported: a new width means this scroll is the re-snap.
			if ( track.clientWidth !== width ) {
				width = track.clientWidth;
				keepFirst();
			} else if ( Date.now() < holdUntil ) {
				if ( Math.abs( track.scrollLeft - target() ) > 2 ) {
					track.scrollLeft = target();
				}
			} else {
				first = Math.round( track.scrollLeft / step() );
			}
			update();
		}, { passive: true } );
		track.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) {
				e.preventDefault();
				go( 'ArrowRight' === e.key ? 1 : -1 );
			}
		} );
		if ( window.ResizeObserver ) {
			new ResizeObserver( function () {
				if ( track.clientWidth !== width ) {
					width = track.clientWidth;
					keepFirst();
				}
				update();
			} ).observe( track );
		}
		update();
		if ( ! pause || still ) {
			if ( pause ) {
				pause.remove();
			}
			return;
		}
		var timer = null;
		var stopped = false;
		var hold = false;
		function run() {
			clearInterval( timer );
			timer = stopped ? null : setInterval( function () {
				if ( ! hold && ! document.hidden ) {
					go( 1 );
				}
			}, 6000 );
		}
		pause.addEventListener( 'click', function () {
			stopped = ! stopped;
			pause.setAttribute( 'aria-pressed', stopped ? 'true' : 'false' );
			pause.setAttribute( 'aria-label', stopped ? __( 'Play', 'devenzi-reviews' ) : __( 'Pause', 'devenzi-reviews' ) );
			var icon = pause.querySelector( 'path' );
			if ( icon ) {
				icon.setAttribute( 'd', stopped ? 'M8 5l11 7-11 7z' : 'M9 5v14M15 5v14' );
			}
			run();
		} );
		// Someone reading or using the keyboard holds it still.
		root.addEventListener( 'mouseenter', function () {
			hold = true;
		} );
		root.addEventListener( 'mouseleave', function () {
			hold = false;
		} );
		root.addEventListener( 'focusin', function () {
			hold = true;
		} );
		root.addEventListener( 'focusout', function () {
			hold = false;
		} );
		run();
	}

	function start( scope ) {
		( scope || document ).querySelectorAll( '.dzr:not(.dzr-js)' ).forEach( function ( root ) {
			root.classList.add( 'dzr-js' );
			readMore( root );
			if ( root.classList.contains( 'dzr--carousel' ) ) {
				carousel( root );
			}
		} );
	}

	/* ---------- Two clicks ---------- */

	var KEEP = 'devenzi-reviews-consent';
	function agreed() {
		try {
			if ( '1' === window.localStorage.getItem( KEEP ) ) {
				return true;
			}
		} catch ( e ) {}
		return 'function' === typeof window.wp_has_consent && window.wp_has_consent( 'marketing' );
	}
	// Every waiting widget on the page shows its reviews; focus goes to the reviews of the one that was clicked.
	function reveal( clicked ) {
		document.querySelectorAll( '[data-dzr-gate]' ).forEach( function ( gate ) {
			var tpl = gate.querySelector( 'template' );
			var root = gate.closest( '.dzr' );
			if ( ! tpl ) {
				return;
			}
			var had = gate === clicked;
			gate.replaceWith( tpl.content.cloneNode( true ) );
			if ( root ) {
				root.classList.remove( 'dzr-js' );
				start( root.parentNode );
				if ( had ) {
					var to = root.querySelector( '.dzr-track[tabindex], .dzr-card a, .dzr-card' );
					if ( to ) {
						if ( ! to.hasAttribute( 'tabindex' ) && 'A' !== to.tagName ) {
							to.setAttribute( 'tabindex', '-1' );
						}
						to.focus();
					}
				}
			}
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '[data-dzr="consent"]' );
		if ( ! btn ) {
			return;
		}
		var keep = btn.closest( '[data-dzr-gate]' ).querySelector( '[data-dzr="keep"]' );
		if ( keep && keep.checked ) {
			try {
				window.localStorage.setItem( KEEP, '1' );
			} catch ( err ) {}
		}
		reveal( btn.closest( '[data-dzr-gate]' ) );
	} );
	document.addEventListener( 'wp_listen_for_consent_change', function ( e ) {
		if ( e.detail && 'allow' === e.detail.marketing ) {
			reveal( null );
		}
	} );
	document.addEventListener( 'devenzi-reviews-consent', function () {
		reveal( null );
	} );

	function boot() {
		if ( document.querySelector( '[data-dzr-gate]' ) && agreed() ) {
			reveal( null );
		}
		start();
	}

	window.devenziReviews = {
		start: start,
		readMore: readMore,
		consent: function () {
			reveal( null );
		},
	};
	// Elementor draws its elements again while editing (and in popups): start them when they appear.
	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', function () {
			if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
				window.elementorFrontend.hooks.addAction( 'frontend/element_ready/devenzi-reviews.default', function ( $scope ) {
					boot();
					start( $scope[ 0 ] );
				} );
			}
		} );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
