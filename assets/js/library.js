/* Devenzi Reviews – "All reviews": every review the widgets show now, with search and filters (stars, language,
   place, widget, hidden). A review can be hidden per widget; only its id is kept. Reads /library, which uses what is
   kept from the daily update – in "live" mode Google is only asked after a click. */
( function ( wp ) {
	var box = document.getElementById( 'dza-lib' );
	if ( ! box ) {
		return;
	}
	var __ = wp.i18n.__;
	var _n = wp.i18n._n;
	var sprintf = wp.i18n.sprintf;
	var A = window.devenziReviewsAdmin || {};
	var LANGS = A.langs || {};
	var list = document.getElementById( 'dza-lib-list' );
	var filters = document.getElementById( 'dza-lib-filters' );
	var countEl = document.getElementById( 'dza-lib-count' );
	var q = document.getElementById( 'dza-lib-q' );
	var state = { places: [], f: { stars: [], lang: [], place: [], widget: [], hidden: false, q: '' }, open: {}, expand: {} };

	function esc( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
	function num( n ) {
		try {
			return new Intl.NumberFormat( A.locale ).format( n );
		} catch ( e ) {
			return String( n );
		}
	}
	// "2 weeks ago" in the admin's language: Google's own words come in the language the review was fetched in.
	function ago( r ) {
		var secs = ( Date.now() / 1000 ) - ( r.time || 0 );
		if ( ! r.time || ! window.Intl || ! Intl.RelativeTimeFormat ) {
			return r.relative || '';
		}
		var steps = [ [ 'year', 31536000 ], [ 'month', 2592000 ], [ 'week', 604800 ], [ 'day', 86400 ], [ 'hour', 3600 ] ];
		try {
			var f = new Intl.RelativeTimeFormat( A.locale, { numeric: 'auto' } );
			for ( var i = 0; i < steps.length; i++ ) {
				if ( secs >= steps[ i ][ 1 ] ) {
					return f.format( -Math.floor( secs / steps[ i ][ 1 ] ), steps[ i ][ 0 ] );
				}
			}
			return f.format( 0, 'hour' );
		} catch ( e ) {
			return r.relative || '';
		}
	}
	var ICON = {
		eye: '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>',
		off: '<path d="M3 3l18 18"/><path d="M10.6 5.6A9.6 9.6 0 0 1 12 5.5C18 5.5 21.5 12 21.5 12a17 17 0 0 1-3.3 4.1M6.2 7.4A17 17 0 0 0 2.5 12S6 18.5 12 18.5c1.6 0 3-.4 4.2-1"/>',
		pin: '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		globe: '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.6 3.5 5.5 3.5 8.5s-1 5.9-3.5 8.5c-2.5-2.6-3.5-5.5-3.5-8.5s1-5.9 3.5-8.5z"/>',
	};
	function ic( n ) {
		return '<svg class="dz-i" viewBox="0 0 24 24" aria-hidden="true">' + ( ICON[ n ] || '' ) + '</svg>';
	}
	function stars( n ) {
		var out = '';
		for ( var i = 1; i <= 5; i++ ) {
			out += '<span class="' + ( i <= n ? 'is-on' : '' ) + '">★</span>';
		}
		return '<span class="dza-lib-stars" role="img" aria-label="' + esc( sprintf( __( '%s out of 5 stars', 'devenzi-reviews' ), n ) ) + '">' + out + '</span>';
	}
	function hint( kind, title, text, action ) {
		return '<div class="dz-hint' + ( kind ? ' dz-hint--' + kind : '' ) + '"><span class="dz-hint-ic">' + ( 'warn' === kind ? '!' : 'i' ) + '</span><div><b>' + esc( title ) + '</b><p>' + esc( text ) + '</p>' + ( action ? '<div class="dz-hint-do">' + action + '</div>' : '' ) + '</div></div>';
	}

	/* All reviews in one list, each with its place and the widgets that could show it. */
	function rows() {
		var out = [];
		state.places.forEach( function ( p ) {
			p.reviews.forEach( function ( r ) {
				var widgets = p.widgets.filter( function ( w ) {
					// A widget shows a review only in the languages it asks for (translated ones count by their shown language).
					return w.langs.indexOf( r.lang ) >= 0 || w.langs.indexOf( ( r.original_lang || '' ).slice( 0, 2 ) ) >= 0 || 'demo' === p.source;
				} );
				out.push( { r: r, p: p, widgets: widgets.length ? widgets : p.widgets } );
			} );
		} );
		return out;
	}
	function hiddenIn( row ) {
		return row.widgets.filter( function ( w ) {
			return w.hidden.indexOf( row.r.id ) >= 0;
		} );
	}
	function matches( row ) {
		var f = state.f;
		var r = row.r;
		if ( f.stars.length && f.stars.indexOf( String( r.rating ) ) < 0 ) {
			return false;
		}
		if ( f.lang.length && f.lang.indexOf( ( r.original_lang || r.lang || '' ).slice( 0, 2 ) ) < 0 ) {
			return false;
		}
		if ( f.place.length && f.place.indexOf( row.p.key ) < 0 ) {
			return false;
		}
		if ( f.widget.length && ! row.widgets.some( function ( w ) {
			return f.widget.indexOf( String( w.id ) ) >= 0;
		} ) ) {
			return false;
		}
		if ( f.hidden && ! hiddenIn( row ).length ) {
			return false;
		}
		if ( f.q ) {
			var hay = ( r.text + ' ' + r.original_text + ' ' + ( r.author && r.author.name ) ).toLowerCase();
			if ( hay.indexOf( f.q.toLowerCase() ) < 0 ) {
				return false;
			}
		}
		return true;
	}

	function chips( group, label, options ) {
		if ( options.length < 2 && 'stars' !== group ) {
			return '';
		}
		return '<div class="dza-lib-group" role="group" aria-label="' + esc( label ) + '"><span class="dza-lib-label">' + esc( label ) + '</span>' + options.map( function ( o ) {
			var on = state.f[ group ].indexOf( o[ 0 ] ) >= 0;
			return '<button type="button" class="dz-chip" data-f="' + group + '" data-v="' + esc( o[ 0 ] ) + '" aria-pressed="' + on + '">' + o[ 1 ] + '<i class="dz-num">' + num( o[ 2 ] ) + '</i></button>';
		} ).join( '' ) + '</div>';
	}
	function drawFilters( all ) {
		var count = function ( test ) {
			return all.filter( test ).length;
		};
		var langs = {};
		all.forEach( function ( row ) {
			langs[ ( row.r.original_lang || row.r.lang || '' ).slice( 0, 2 ) ] = true;
		} );
		var widgets = {};
		state.places.forEach( function ( p ) {
			p.widgets.forEach( function ( w ) {
				widgets[ w.id ] = w.title;
			} );
		} );
		var hiddenCount = count( function ( row ) {
			return hiddenIn( row ).length > 0;
		} );
		filters.innerHTML =
			chips( 'stars', __( 'Stars', 'devenzi-reviews' ), [ '5', '4', '3', '2', '1' ].map( function ( s ) {
				return [ s, esc( s ) + ' ★', count( function ( row ) {
					return String( row.r.rating ) === s;
				} ) ];
			} ) ) +
			chips( 'lang', __( 'Language', 'devenzi-reviews' ), Object.keys( langs ).filter( Boolean ).map( function ( l ) {
				return [ l, esc( LANGS[ l ] || l.toUpperCase() ), count( function ( row ) {
					return ( row.r.original_lang || row.r.lang || '' ).slice( 0, 2 ) === l;
				} ) ];
			} ) ) +
			chips( 'place', __( 'Place', 'devenzi-reviews' ), state.places.map( function ( p ) {
				return [ p.key, ic( 'pin' ) + esc( p.name ), p.reviews.length ];
			} ) ) +
			chips( 'widget', __( 'Widget', 'devenzi-reviews' ), Object.keys( widgets ).map( function ( id ) {
				return [ id, esc( widgets[ id ] ), count( function ( row ) {
					return row.widgets.some( function ( w ) {
						return String( w.id ) === id;
					} );
				} ) ];
			} ) ) +
			( hiddenCount ? '<div class="dza-lib-group"><button type="button" class="dz-chip" data-f="hidden" aria-pressed="' + state.f.hidden + '">' + ic( 'off' ) + esc( __( 'Only hidden ones', 'devenzi-reviews' ) ) + '<i class="dz-num">' + num( hiddenCount ) + '</i></button></div>' : '' );
	}

	function drawRow( row ) {
		var r = row.r;
		var a = r.author || {};
		var name = a.name || __( 'Google user', 'devenzi-reviews' );
		var avatar = a.photo
			? '<img class="dza-lib-av" src="' + esc( a.photo ) + '" alt="" width="36" height="36" loading="lazy" referrerpolicy="no-referrer">'
			: '<span class="dza-lib-av is-letter">' + esc( name.charAt( 0 ).toUpperCase() ) + '</span>';
		var lang = ( r.original_lang || r.lang || '' ).slice( 0, 2 );
		var hidden = hiddenIn( row );
		var all = hidden.length === row.widgets.length;
		var open = state.open[ r.id ];
		return '<article class="dza-lib-row' + ( all ? ' is-hidden' : '' ) + '" data-review="' + esc( r.id ) + '">' +
			'<div class="dza-lib-who">' + avatar + '<div><b>' + esc( name ) + '</b><span class="dza-lib-sub">' + stars( r.rating ) + ( ago( r ) ? ' · ' + esc( ago( r ) ) : '' ) + '</span></div></div>' +
			'<div class="dza-lib-body"><p class="dza-lib-text' + ( open ? ' is-open' : '' ) + '" lang="' + esc( r.lang ) + '">' + esc( r.text ) + '</p>' +
				'<div class="dza-lib-facts"><span>' + ic( 'pin' ) + esc( row.p.name ) + '</span><span>' + ic( 'globe' ) + esc( LANGS[ lang ] || lang.toUpperCase() ) + ( r.translated ? ' · ' + esc( __( 'translated by Google', 'devenzi-reviews' ) ) : '' ) + '</span>' +
				( r.text.length > 180 ? '<button type="button" class="dza-lib-more" data-more>' + esc( open ? __( 'Show less', 'devenzi-reviews' ) : __( 'Read more', 'devenzi-reviews' ) ) + '</button>' : '' ) + '</div></div>' +
			'<div class="dza-lib-hide"><span class="dza-lib-label">' + esc( __( 'Hidden in', 'devenzi-reviews' ) ) + '</span>' + chipsOf( row ).map( function ( w ) {
				var on = w.hidden.indexOf( r.id ) >= 0;
				return '<button type="button" class="dz-chip dza-lib-w" data-hide="' + w.id + '" aria-pressed="' + on + '" title="' + esc( on ? __( 'Hidden in this widget – click to show again', 'devenzi-reviews' ) : __( 'Shown in this widget – click to hide', 'devenzi-reviews' ) ) + '">' + ic( on ? 'off' : 'eye' ) + esc( w.title ) + '</button>';
			} ).join( '' ) + ( chipsOf( row ).length < row.widgets.length ? '<button type="button" class="dz-chip" data-expand>' + esc( sprintf( __( '+%d more', 'devenzi-reviews' ), row.widgets.length - chipsOf( row ).length ) ) + '</button>' : '' ) + '</div>' +
		'</article>';
	}

	// Many widgets on one place: the ones where it is hidden first, four at most until the row is opened.
	function chipsOf( row ) {
		if ( row.widgets.length <= 4 || state.expand[ row.r.id ] ) {
			return row.widgets;
		}
		var hid = hiddenIn( row );
		var rest = row.widgets.filter( function ( w ) {
			return hid.indexOf( w ) < 0;
		} );
		return hid.concat( rest ).slice( 0, Math.max( 4, hid.length ) );
	}

	function draw() {
		var all = rows();
		var shown = all.filter( matches );
		drawFilters( all );
		var hidden = all.filter( function ( row ) {
			return hiddenIn( row ).length;
		} ).length;
		countEl.textContent = sprintf( _n( '%s review', '%s reviews', all.length, 'devenzi-reviews' ), num( all.length ) ) + ( hidden ? ' · ' + sprintf( _n( '%s hidden', '%s hidden', hidden, 'devenzi-reviews' ), num( hidden ) ) : '' );
		if ( ! state.places.length ) {
			list.innerHTML = hint( '', __( 'No reviews yet', 'devenzi-reviews' ), __( 'Make a widget in the studio – its reviews appear here.', 'devenzi-reviews' ), '<a class="dz-btn dz-btn--main dz-btn--s" href="' + esc( A.studio ) + '">' + esc( __( 'Open the studio', 'devenzi-reviews' ) ) + '</a>' );
			return;
		}
		var errors = state.places.filter( function ( p ) {
			return p.error;
		} ).map( function ( p ) {
			return hint( 'warn', p.name, p.error );
		} ).join( '' );
		list.innerHTML = errors + ( shown.length ? shown.map( drawRow ).join( '' ) : hint( '', __( 'Nothing matches', 'devenzi-reviews' ), __( 'Loosen a filter or the search.', 'devenzi-reviews' ) ) );
	}

	function load( fetch ) {
		wp.apiFetch( { path: '/devenzi-reviews/v1/library' + ( fetch ? '?load=1' : '' ) } ).then( function ( res ) {
			state.places = res.places;
			if ( res.needLoad ) {
				list.innerHTML = hint( '', __( 'Reviews come live from Google here', 'devenzi-reviews' ),
					sprintf( _n( 'Nothing is kept in "live" mode, so the list asks Google now – %d request.', 'Nothing is kept in "live" mode, so the list asks Google now – %d requests.', res.fetches, 'devenzi-reviews' ), res.fetches ),
					'<button type="button" class="dz-btn dz-btn--main dz-btn--s" data-load>' + esc( __( 'Load the reviews', 'devenzi-reviews' ) ) + '</button>' );
				filters.innerHTML = '';
				countEl.textContent = '';
				return;
			}
			draw();
		} ).catch( function ( err ) {
			list.innerHTML = hint( 'warn', __( 'The list could not be loaded', 'devenzi-reviews' ), err && err.message ? err.message : '' );
		} );
	}

	box.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( 'button' );
		if ( ! t ) {
			return;
		}
		if ( t.hasAttribute( 'data-load' ) ) {
			list.innerHTML = '<div class="dz-shimmer" style="height:96px"></div><div class="dz-shimmer" style="height:96px"></div>';
			load( true );
		} else if ( t.dataset.f ) {
			if ( 'hidden' === t.dataset.f ) {
				state.f.hidden = ! state.f.hidden;
			} else {
				var arr = state.f[ t.dataset.f ];
				var i = arr.indexOf( t.dataset.v );
				if ( i >= 0 ) {
					arr.splice( i, 1 );
				} else {
					arr.push( t.dataset.v );
				}
			}
			draw();
		} else if ( t.hasAttribute( 'data-expand' ) ) {
			state.expand[ t.closest( '[data-review]' ).dataset.review ] = true;
			draw();
		} else if ( t.hasAttribute( 'data-more' ) ) {
			var id = t.closest( '[data-review]' ).dataset.review;
			state.open[ id ] = ! state.open[ id ];
			draw();
		} else if ( t.dataset.hide ) {
			var review = t.closest( '[data-review]' ).dataset.review;
			var wid = parseInt( t.dataset.hide, 10 );
			var hide = 'true' !== t.getAttribute( 'aria-pressed' );
			t.disabled = true;
			wp.apiFetch( { path: '/devenzi-reviews/v1/widgets/' + wid + '/hide', method: 'POST', data: { review: review, hidden: hide } } ).then( function ( res ) {
				var title = '';
				state.places.forEach( function ( p ) {
					p.widgets.forEach( function ( w ) {
						if ( w.id === wid ) {
							w.hidden = res.hidden;
							title = w.title;
						}
					} );
				} );
				draw();
				var toast = document.getElementById( 'dza-toast' );
				if ( toast ) {
					toast.textContent = hide
						? sprintf( __( 'Hidden in "%s" – the widget now says that you selected', 'devenzi-reviews' ), title )
						: sprintf( __( 'Shown again in "%s"', 'devenzi-reviews' ), title );
					toast.classList.add( 'is-on' );
					setTimeout( function () {
						toast.classList.remove( 'is-on' );
					}, 2800 );
				}
			} ).catch( function () {
				t.disabled = false;
			} );
		}
	} );
	var timer;
	q.addEventListener( 'input', function () {
		clearTimeout( timer );
		timer = setTimeout( function () {
			state.f.q = q.value.trim();
			draw();
		}, 150 );
	} );

	load( false );
}( window.wp ) );
