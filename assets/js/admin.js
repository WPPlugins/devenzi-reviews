/* Devenzi Reviews app page: test and save the Google key, choose how reviews stay current (saves at once),
   the uninstall switch, the cost estimate and deleting a widget (asked at the button). */
( function ( wp ) {
	var __ = wp.i18n.__;
	var _n = wp.i18n._n;
	var sprintf = wp.i18n.sprintf;
	var A = window.devenziReviewsAdmin || { settings: {}, locale: 'en' };
	var root = document.querySelector( '.dza' );
	if ( ! root ) {
		return;
	}
	function $( sel ) {
		return root.querySelector( sel );
	}
	function esc( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
	function money( n ) {
		try {
			return new Intl.NumberFormat( A.locale, { style: 'currency', currency: 'USD', maximumFractionDigits: 0 } ).format( n );
		} catch ( e ) {
			return '$' + Math.round( n );
		}
	}
	function count( n ) {
		try {
			return new Intl.NumberFormat( A.locale ).format( n );
		} catch ( e ) {
			return String( n );
		}
	}
	var toastTimer;
	// A dark toast at the bottom; with an action ("Undo") it stays a little longer.
	function toast( text, action, run ) {
		var t = document.getElementById( 'dza-toast' );
		t.innerHTML = '<span>' + esc( text ) + '</span>' + ( action ? '<button type="button" class="dza-toast-do">' + esc( action ) + '</button>' : '' );
		if ( action ) {
			t.querySelector( 'button' ).addEventListener( 'click', function () {
				t.classList.remove( 'is-on' );
				run();
			} );
		}
		t.classList.add( 'is-on' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			t.classList.remove( 'is-on' );
		}, action ? 7000 : 2600 );
	}
	function hint( kind, title, text ) {
		return '<div class="dz-hint dz-hint--' + kind + '"><span class="dz-hint-ic">' + ( 'warn' === kind ? '!' : '✓' ) + '</span><div><b>' + esc( title ) + '</b><p>' + esc( text ) + '</p></div></div>';
	}
	function settings( data ) {
		return wp.apiFetch( { path: '/devenzi-reviews/v1/settings', method: 'POST', data: data } );
	}

	/* Key. */
	var input = $( '#dza-key-input' );
	var msg = $( '#dza-key-msg' );
	function keyState( has ) {
		var st = $( '#dza-key-state' );
		st.className = 'dz-state ' + ( has ? 'is-good' : 'is-warn' );
		st.textContent = has ? __( 'Connected', 'devenzi-reviews' ) : __( 'Not connected yet', 'devenzi-reviews' );
		$( '#dza-key-test' ).disabled = ! has;
		$( '#dza-key-remove' ).disabled = ! has;
	}
	function testKey( key ) {
		msg.innerHTML = '<div class="dz-shimmer" style="height:58px"></div>';
		return wp.apiFetch( { path: '/devenzi-reviews/v1/settings/test', method: 'POST', data: { key: key } } );
	}
	if ( input ) {
		$( '#dza-key-save' ).addEventListener( 'click', function () {
			var key = input.value.trim();
			if ( ! key ) {
				input.focus();
				msg.innerHTML = hint( 'warn', __( 'No key yet', 'devenzi-reviews' ), __( 'Paste the key from step 4 into the field.', 'devenzi-reviews' ) );
				return;
			}
			testKey( key ).then( function () {
				return settings( { key: key } );
			} ).then( function ( s ) {
				input.value = '';
				input.placeholder = sprintf( __( 'Saved: %s – paste a new one to replace it', 'devenzi-reviews' ), s.keyHint );
				keyState( true );
				msg.innerHTML = hint( 'good', __( 'Google answers – the key works', 'devenzi-reviews' ), __( 'You can now search for your business in the studio.', 'devenzi-reviews' ) );
			} ).catch( function ( err ) {
				msg.innerHTML = hint( 'warn', err && 'devenzi_reviews_key_format' === err.code ? __( 'This key does not look right', 'devenzi-reviews' ) : __( 'Google did not accept the key', 'devenzi-reviews' ), err && err.message ? err.message : __( 'Google could not be reached.', 'devenzi-reviews' ) );
			} );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				$( '#dza-key-save' ).click();
			}
		} );
		$( '#dza-key-test' ).addEventListener( 'click', function () {
			testKey( '' ).then( function () {
				msg.innerHTML = hint( 'good', __( 'Google answers – the key works', 'devenzi-reviews' ), __( 'Nothing to do.', 'devenzi-reviews' ) );
			} ).catch( function ( err ) {
				msg.innerHTML = hint( 'warn', __( 'The saved key does not work', 'devenzi-reviews' ), err && err.message ? err.message : __( 'Google could not be reached.', 'devenzi-reviews' ) );
			} );
		} );
		$( '#dza-key-remove' ).addEventListener( 'click', function () {
			settings( { key: '' } ).then( function () {
				input.placeholder = 'AIza…';
				keyState( false );
				msg.innerHTML = '';
				toast( __( 'Key removed', 'devenzi-reviews' ) );
			} ).catch( failed );
		} );
	}

	/* How reviews stay current. */
	root.querySelectorAll( '[data-storage]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var mode = b.dataset.storage;
			root.querySelectorAll( '[data-storage]' ).forEach( function ( o ) {
				o.setAttribute( 'aria-checked', o === b ? 'true' : 'false' );
			} );
			settings( { storage: mode } ).then( function () {
				toast( 'live' === mode ? __( 'Reviews now come live from Google – nothing is kept', 'devenzi-reviews' ) : __( 'Reviews are now fetched once a day', 'devenzi-reviews' ) );
			} ).catch( failed );
		} );
	} );

	/* What "live" would cost: the first 1,000 fetches a month are free, then $25 per 1,000. */
	var views = $( '#dza-views' );
	function calc() {
		var v = Math.max( 0, parseInt( views.value, 10 ) || 0 );
		var paid = Math.max( 0, v - 1000 );
		var cost = paid / 1000 * 25;
		$( '#dza-calc-out' ).innerHTML = cost > 0
			? sprintf( __( 'Live: about %1$s a month (%2$s fetches over the free 1,000). Once a day: free.', 'devenzi-reviews' ), '<b>' + esc( money( cost ) ) + '</b>', esc( count( paid ) ) )
			: '<b>' + esc( __( 'Live: free', 'devenzi-reviews' ) ) + '</b> ' + esc( __( '– within the 1,000 free fetches a month. Each extra language counts once more.', 'devenzi-reviews' ) );
	}
	if ( views ) {
		views.addEventListener( 'input', calc );
		calc();
	}

	/* Uninstall switch. */
	var remove = $( '#dza-remove' );
	if ( remove ) {
		remove.closest( '.dz-opt' ).addEventListener( 'click', function () {
			var on = 'true' !== remove.getAttribute( 'aria-checked' );
			remove.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			remove.closest( '.dz-opt' ).classList.toggle( 'is-on', on );
			settings( { remove: on } ).then( function () {
				toast( on ? __( 'Widgets are deleted with the plugin', 'devenzi-reviews' ) : __( 'Widgets stay when the plugin is deleted', 'devenzi-reviews' ) );
			} ).catch( failed );
		} );
	}

	/* "Update now" on the last tile of the overview: every Google widget at once. */
	var all = $( '[data-refresh-all]' );
	if ( all ) {
		all.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			if ( all.classList.contains( 'is-busy' ) ) {
				return;
			}
			all.classList.add( 'is-busy' );
			all.setAttribute( 'aria-busy', 'true' );
			wp.apiFetch( { path: '/devenzi-reviews/v1/refresh', method: 'POST' } ).then( function ( res ) {
				toast( res.failed
					/* translators: 1: places, 2: places without an answer */
					? sprintf( __( 'Updated %1$d places – Google did not answer for %2$d, the last reviews stay.', 'devenzi-reviews' ), res.places, res.failed )
					/* translators: %d: number of places */
					: sprintf( _n( 'Updated – %d place fetched anew.', 'Updated – %d places fetched anew.', res.places, 'devenzi-reviews' ), res.places ) );
				var num = all.querySelector( '.dz-num' );
				if ( num ) {
					num.textContent = __( 'just now', 'devenzi-reviews' );
				}
			} ).catch( function ( err ) {
				toast( err && err.message ? err.message : __( 'Google could not be reached.', 'devenzi-reviews' ) );
			} ).then( function () {
				all.classList.remove( 'is-busy' );
				all.removeAttribute( 'aria-busy' );
			} );
		} );
	}

	/* "Get more reviews": QR code, copy, download, a card to print. */
	document.querySelectorAll( '[data-collect]' ).forEach( function ( row ) {
		var link = row.dataset.link;
		var name = row.dataset.name;
		var box = row.querySelector( '[data-qr]' );
		if ( box && window.devenziQrSvg ) {
			box.innerHTML = window.devenziQrSvg( link );
		}
		row.querySelector( '[data-collect-copy]' ).addEventListener( 'click', function () {
			var field = row.querySelector( 'input' );
			( navigator.clipboard ? navigator.clipboard.writeText( link ) : Promise.reject() ).catch( function () {
				field.select();
				document.execCommand( 'copy' );
			} ).then( function () {
				toast( __( 'Link copied', 'devenzi-reviews' ) );
			} );
		} );
		row.querySelector( '[data-collect-svg]' ).addEventListener( 'click', function () {
			var a = document.createElement( 'a' );
			a.href = URL.createObjectURL( new Blob( [ window.devenziQrSvg( link, 600 ) ], { type: 'image/svg+xml' } ) );
			a.download = ( name || 'review' ).replace( /[^\w\u00C0-\u024F-]+/g, '-' ).toLowerCase() + '-qr.svg';
			document.body.appendChild( a );
			a.click();
			a.remove();
		} );
		row.querySelector( '[data-collect-print]' ).addEventListener( 'click', function () {
			var w = window.open( '', '_blank' );
			if ( ! w ) {
				toast( __( 'Allow pop-ups for this page to print the card.', 'devenzi-reviews' ) );
				return;
			}
			var e = function ( s ) {
				return String( s ).replace( /[&<>"]/g, function ( c ) {
					return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ];
				} );
			};
			w.document.write( '<!doctype html><html><head><meta charset="utf-8"><title>' + e( name ) + '</title><style>' +
				'@page{size:A6;margin:0}body{margin:0;font-family:system-ui,sans-serif;color:#111}' +
				'.c{width:105mm;height:148mm;box-sizing:border-box;padding:12mm 10mm;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:5mm}' +
				'h1{margin:0;font-size:20pt;line-height:1.2}p{margin:0;font-size:11pt;color:#444}.n{font-weight:700;color:#111}svg{width:62mm;height:62mm}small{font-size:8pt;color:#666;word-break:break-all}' +
				'</style></head><body><div class="c"><h1>' + e( __( 'How was it?', 'devenzi-reviews' ) ) + '</h1><p>' + e( __( 'Tell others – leave us a review on Google.', 'devenzi-reviews' ) ) + '</p>' +
				window.devenziQrSvg( link ) + '<p class="n">' + e( name ) + '</p><small>' + e( __( 'Scan the code with your phone camera.', 'devenzi-reviews' ) ) + '</small></div>' +
				'<script>window.onload=function(){window.print()}<\/script></body></html>' );
			w.document.close();
		} );
	} );

	/* Two clicks for privacy. */
	var consent = $( '#dza-consent' );
	if ( consent ) {
		consent.closest( '.dz-opt' ).addEventListener( 'click', function () {
			var on = 'true' !== consent.getAttribute( 'aria-checked' );
			consent.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			consent.closest( '.dz-opt' ).classList.toggle( 'is-on', on );
			settings( { consent: on } ).then( function () {
				toast( on ? __( 'Visitors now see the reviews after a click', 'devenzi-reviews' ) : __( 'The reviews show at once again', 'devenzi-reviews' ) );
			} ).catch( failed );
		} );
	}

	/* Delete a widget: asked at the button (unless switched off), goes to the trash, "Undo" in the toast. */
	var ask = null;
	var askFirst = !! ( A.settings && A.settings.askDelete );
	function closeAsk() {
		if ( ask ) {
			ask.remove();
			ask = null;
		}
	}
	function trash( id, name ) {
		var card = root.querySelector( '[data-widget="' + id + '"]' );
		var parent = card ? card.parentNode : null;
		var next = card ? card.nextSibling : null;
		wp.apiFetch( { path: '/devenzi-reviews/v1/widgets/' + id, method: 'DELETE' } ).then( function () {
			if ( card ) {
				card.remove();
			}
			toast( sprintf( __( '"%s" moved to the trash', 'devenzi-reviews' ), name || __( '(no name)', 'devenzi-reviews' ) ), __( 'Undo', 'devenzi-reviews' ), function () {
				wp.apiFetch( { path: '/devenzi-reviews/v1/widgets/' + id + '/restore', method: 'POST' } ).then( function () {
					if ( card && parent ) {
						parent.insertBefore( card, next );
						card.classList.add( 'is-back' );
					}
					toast( __( 'Back again', 'devenzi-reviews' ) );
				} ).catch( failed );
			} );
		} ).catch( failed );
	}
	// A request that did not go through: say why, in the toast.
	function failed( err ) {
		toast( err && err.message ? err.message : __( 'That did not work – please try again.', 'devenzi-reviews' ) );
	}
	root.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( '[data-trash]' );
		if ( ask && ! e.target.closest( '.dza-ask' ) && ! t ) {
			closeAsk();
		}
		if ( ! t ) {
			return;
		}
		closeAsk();
		if ( ! askFirst ) {
			trash( t.dataset.trash, t.dataset.name );
			return;
		}
		ask = document.createElement( 'div' );
		ask.className = 'dza-ask dz-ui';
		ask.setAttribute( 'role', 'dialog' );
		ask.innerHTML = '<b>' + esc( sprintf( __( 'Delete "%s"?', 'devenzi-reviews' ), t.dataset.name || __( '(no name)', 'devenzi-reviews' ) ) ) + '</b>' +
			'<p>' + esc( __( 'Pages that show it show nothing there any more. It stays in the trash for 30 days.', 'devenzi-reviews' ) ) + '</p>' +
			'<button type="button" class="dz-chip dza-ask-never" aria-pressed="false">' + esc( __( "Don't ask again", 'devenzi-reviews' ) ) + '</button>' +
			'<div><button type="button" class="dz-btn dz-btn--s" data-ask="no">' + esc( __( 'Keep', 'devenzi-reviews' ) ) + '</button><button type="button" class="dz-btn dz-btn--s is-danger" data-ask="yes">' + esc( __( 'Delete', 'devenzi-reviews' ) ) + '</button></div>';
		document.body.appendChild( ask );
		var r = t.getBoundingClientRect();
		ask.style.top = ( window.scrollY + r.bottom + 8 ) + 'px';
		ask.style.left = Math.max( 12, window.scrollX + r.right - 300 ) + 'px';
		ask.querySelector( '[data-ask="yes"]' ).focus();
		ask.addEventListener( 'click', function ( ev ) {
			var never = ev.target.closest( '.dza-ask-never' );
			if ( never ) {
				never.setAttribute( 'aria-pressed', 'true' === never.getAttribute( 'aria-pressed' ) ? 'false' : 'true' );
				return;
			}
			var a = ev.target.closest( '[data-ask]' );
			if ( ! a ) {
				return;
			}
			if ( 'yes' === a.dataset.ask ) {
				if ( 'true' === ask.querySelector( '.dza-ask-never' ).getAttribute( 'aria-pressed' ) ) {
					askFirst = false;
					wp.apiFetch( { path: '/devenzi-reviews/v1/me', method: 'POST', data: { ask_delete: false } } ).catch( failed );
				}
				trash( t.dataset.trash, t.dataset.name );
			}
			closeAsk();
		} );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			closeAsk();
		}
	} );

	/* Your settings: ask before deleting. */
	var askSwitch = $( '#dza-ask' );
	if ( askSwitch ) {
		askSwitch.closest( '.dz-opt' ).addEventListener( 'click', function () {
			var on = 'true' !== askSwitch.getAttribute( 'aria-checked' );
			askSwitch.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			askSwitch.closest( '.dz-opt' ).classList.toggle( 'is-on', on );
			wp.apiFetch( { path: '/devenzi-reviews/v1/me', method: 'POST', data: { ask_delete: on } } ).then( function () {
				toast( on ? __( 'You will be asked before deleting', 'devenzi-reviews' ) : __( 'Widgets go straight to the trash', 'devenzi-reviews' ) );
			} ).catch( function ( err ) {
				askSwitch.setAttribute( 'aria-checked', on ? 'false' : 'true' );
				askSwitch.closest( '.dz-opt' ).classList.toggle( 'is-on', ! on );
				failed( err );
			} );
		} );
	}

	/* Move to another website: save a file; read one, show what comes, then take it over with one click. */
	var exp = $( '#dza-export' );
	if ( exp ) {
		exp.addEventListener( 'click', function () {
			wp.apiFetch( { path: '/devenzi-reviews/v1/export' } ).then( function ( data ) {
				var blob = new Blob( [ JSON.stringify( data, null, 1 ) ], { type: 'application/json' } );
				var a = document.createElement( 'a' );
				a.href = URL.createObjectURL( blob );
				a.download = 'devenzi-reviews-' + new Date().toISOString().slice( 0, 10 ) + '.json';
				document.body.appendChild( a );
				a.click();
				a.remove();
				setTimeout( function () {
					URL.revokeObjectURL( a.href );
				}, 2000 );
				toast( sprintf( _n( '%d widget saved in the file', '%d widgets saved in the file', data.widgets.length, 'devenzi-reviews' ), data.widgets.length ) );
			} ).catch( failed );
		} );
	}
	var file = $( '#dza-import-file' );
	var preview = $( '#dza-import-preview' );
	if ( file ) {
		file.addEventListener( 'change', function () {
			var f = file.files && file.files[ 0 ];
			file.value = '';
			if ( ! f ) {
				return;
			}
			f.text().then( function ( text ) {
				var data;
				try {
					data = JSON.parse( text );
				} catch ( err ) {
					data = null;
				}
				preview.hidden = false;
				if ( ! data || 'devenzi-reviews' !== data.plugin || ! Array.isArray( data.widgets ) ) {
					preview.innerHTML = hint( 'warn', __( 'This file does not fit', 'devenzi-reviews' ), __( 'Choose a file saved here with "Save as a file".', 'devenzi-reviews' ) );
					return;
				}
				var modes = { daily: __( 'Once a day', 'devenzi-reviews' ), live: __( 'Live with every page view', 'devenzi-reviews' ) };
				preview.innerHTML = '<b>' + esc( sprintf( _n( '%d widget comes in', '%d widgets come in', data.widgets.length, 'devenzi-reviews' ), data.widgets.length ) ) + '</b>' +
					'<ul>' + data.widgets.slice( 0, 8 ).map( function ( w ) {
						return '<li>' + esc( w.title || __( '(no name)', 'devenzi-reviews' ) ) + ' <small>' + esc( ( w.config && w.config.place_name ) || '' ) + '</small></li>';
					} ).join( '' ) + ( data.widgets.length > 8 ? '<li><small>' + esc( sprintf( __( 'and %d more', 'devenzi-reviews' ), data.widgets.length - 8 ) ) + '</small></li>' : '' ) + '</ul>' +
					'<p>' + esc( __( 'They are added next to your widgets – nothing here is replaced. They get new numbers, so place them on the pages of this site again.', 'devenzi-reviews' ) ) + '</p>' +
					( data.storage && modes[ data.storage ] ? '<p>' + esc( sprintf( __( 'Keeping reviews current becomes: %s', 'devenzi-reviews' ), modes[ data.storage ] ) ) + '</p>' : '' ) +
					'<div class="dza-import-do"><button type="button" class="dz-btn dz-btn--s" data-import="no">' + esc( __( 'Cancel', 'devenzi-reviews' ) ) + '</button><button type="button" class="dz-btn dz-btn--main dz-btn--s" data-import="yes">' + esc( __( 'Import', 'devenzi-reviews' ) ) + '</button></div>';
				preview.querySelector( '[data-import="no"]' ).addEventListener( 'click', function () {
					preview.hidden = true;
				} );
				preview.querySelector( '[data-import="yes"]' ).addEventListener( 'click', function () {
					wp.apiFetch( { path: '/devenzi-reviews/v1/import', method: 'POST', data: { data: data } } ).then( function ( res ) {
						preview.innerHTML = hint( 'good', sprintf( _n( '%d widget imported', '%d widgets imported', res.made.length, 'devenzi-reviews' ), res.made.length ), __( 'You find them in the overview.', 'devenzi-reviews' ) );
					} ).catch( function ( err ) {
						preview.innerHTML = hint( 'warn', __( 'The import did not work', 'devenzi-reviews' ), err && err.message ? err.message : '' );
					} );
				} );
			} );
		} );
	}

	/* The slim head slides in once the tabs are out of view (not on phones). */
	var bar = $( '.dza-sticky' );
	var tabs = $( '.dza-tabs--main' );
	if ( bar && tabs && window.IntersectionObserver ) {
		new IntersectionObserver( function ( entries ) {
			var show = ! entries[ 0 ].isIntersecting && entries[ 0 ].boundingClientRect.top < 0;
			bar.classList.toggle( 'is-on', show );
			bar.inert = ! show;
		}, { rootMargin: '-40px 0px 0px 0px' } ).observe( tabs );
	}
}( window.wp ) );
