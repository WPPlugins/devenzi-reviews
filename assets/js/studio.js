/* Devenzi Reviews studio. The preview on the left is the real widget (rendered by the server with the same code as
   on the page); the panel on the right changes it. Saves itself shortly after every change; Ctrl+Z / Ctrl+Shift+Z
   undo and redo, Ctrl+S saves at once. The reviews stay in this page while it is open – the server keeps nothing. */
( function ( wp ) {
	var __ = wp.i18n.__;
	var _n = wp.i18n._n;
	var sprintf = wp.i18n.sprintf;
	var S = window.devenziReviewsStudio;
	var root = document.getElementById( 'dzr-studio' );
	if ( ! S || ! root ) {
		return;
	}

	var state = {
		id: S.id,
		title: S.title,
		config: Object.assign( {}, S.defaults, S.config ),
		settings: S.settings,
		data: null,
		dataKey: '',
		error: null,
		tiles: null,
		tab: 'place',
		device: 'desktop',
		results: null,
		searching: false,
		searchError: null,
		samples: [],
		probe: null,
		probing: false,
		preloaded: null,
	};
	var MAX_LANGS = 8;
	var undo = [];
	var redo = [];

	var ICONS = {
		back: '<path d="M15 5l-7 7 7 7"/>',
		star: '<path d="M12 2.6l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.4 6.1 20.7l1.3-6.6L2.5 9.5l6.6-.8z"/>',
		store: '<path d="M4 10v9a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-9"/><path d="M3 10l2-6h14l2 6"/><path d="M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M10 20v-5h4v5"/>',
		layout: '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
		brush: '<path d="M14 4l6 6-8.5 8.5a3 3 0 0 1-2.1.9H6v-3.4a3 3 0 0 1 .9-2.1z"/><path d="M12 6l6 6"/>',
		list: '<path d="M8 6h12M8 12h12M8 18h12"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>',
		search: '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>',
		globe: '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.6 3.5 5.5 3.5 8.5s-1 5.9-3.5 8.5c-2.5-2.6-3.5-5.5-3.5-8.5s1-5.9 3.5-8.5z"/>',
		pin: '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		tack: '<path d="M9 4h6l-1 5 3 3H7l3-3z"/><path d="M12 12v8"/>',
		desktop: '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
		phone: '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
		code: '<path d="M8 7l-5 5 5 5M16 7l5 5-5 5"/>',
		copy: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
		check: '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		key: '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3M15 8l2 2"/>',
		head: '<rect x="3" y="4" width="18" height="6" rx="1.5"/><path d="M3 15h18M3 19h12"/>',
		clock: '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		pen: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M14 6l4 4"/>',
		play: '<path d="M7 5l12 7-12 7z"/>',
		count: '<path d="M5 7h14M5 12h14M5 17h9"/>',
		sort: '<path d="M7 4v16M4 17l3 3 3-3M14 6h7M14 11h5M14 16h3"/>',
		text: '<path d="M4 6h16M4 10h16M4 14h10"/>',
		palette: '<path d="M12 3a9 9 0 1 0 0 18c1.2 0 1.8-.9 1.4-1.9-.5-1.2.3-2.6 1.6-2.6H17a4 4 0 0 0 4-4c0-5-4-9.5-9-9.5z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="15" cy="7.5" r="1"/>',
		card: '<rect x="4" y="5" width="16" height="14" rx="3"/>',
		corner: '<path d="M5 19V10a5 5 0 0 1 5-5h9"/>',
		shadow: '<rect x="4" y="4" width="13" height="13" rx="2"/><path d="M20 8v10a2 2 0 0 1-2 2H8"/>',
		place: '<path d="M4 20h16"/><path d="M6 20V9l6-5 6 5v11"/>',
		info: '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8h.01"/>',
		eyeoff: '<path d="M3 3l18 18"/><path d="M10.6 5.6A9.6 9.6 0 0 1 12 5.5C18 5.5 21.5 12 21.5 12a17 17 0 0 1-3.3 4.1M6.2 7.4A17 17 0 0 0 2.5 12S6 18.5 12 18.5c1.6 0 3-.4 4.2-1"/>',
		eye: '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>',
	};
	function ic( name, cls ) {
		return '<svg class="dz-i' + ( cls ? ' ' + cls : '' ) + '" viewBox="0 0 24 24" aria-hidden="true">' + ( ICONS[ name ] || '' ) + '</svg>';
	}
	function esc( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
	// "3 hours ago" in the user's language.
	function ago( stamp ) {
		var s = Math.max( 0, Date.now() / 1000 - stamp );
		var steps = [ [ 60, 'second', 1 ], [ 3600, 'minute', 60 ], [ 86400, 'hour', 3600 ], [ Infinity, 'day', 86400 ] ];
		for ( var i = 0; i < steps.length; i++ ) {
			if ( s < steps[ i ][ 0 ] ) {
				try {
					return new Intl.RelativeTimeFormat( S.locale, { numeric: 'auto' } ).format( -Math.round( s / steps[ i ][ 2 ] ), steps[ i ][ 1 ] );
				} catch ( e ) {
					return '';
				}
			}
		}
		return '';
	}
	function num( n, digits ) {
		try {
			return new Intl.NumberFormat( S.locale, { minimumFractionDigits: digits || 0, maximumFractionDigits: digits || 0 } ).format( n );
		} catch ( e ) {
			return String( n );
		}
	}
	function $( sel, scope ) {
		return ( scope || root ).querySelector( sel );
	}
	function $$( sel, scope ) {
		return Array.prototype.slice.call( ( scope || root ).querySelectorAll( sel ) );
	}

	/* ---------- Frame ---------- */

	root.innerHTML =
		'<div class="st-left">' +
			'<div class="st-bar">' +
				'<div class="st-head">' +
					'<a class="dz-btn dz-btn--quiet dz-btn--icon st-back" href="' + esc( S.back ) + '" aria-label="' + esc( __( 'Back to the overview', 'devenzi-reviews' ) ) + '">' + ic( 'back' ) + '</a>' +
					'<span class="st-tile">' + ic( 'star' ) + '</span>' +
					'<input class="st-name" id="st-name" value="' + esc( state.title ) + '" aria-label="' + esc( __( 'Name of the widget', 'devenzi-reviews' ) ) + '">' +
					'<span class="dz-state is-good" id="st-state">' + esc( state.id ? __( 'All changes saved', 'devenzi-reviews' ) : __( 'Not saved yet', 'devenzi-reviews' ) ) + '</span>' +
				'</div>' +
				'<div class="st-views">' +
					'<div class="dz-seg" role="group" aria-label="' + esc( __( 'Preview width', 'devenzi-reviews' ) ) + '">' +
						'<button type="button" data-device="desktop" aria-pressed="true">' + ic( 'desktop' ) + esc( __( 'Desktop', 'devenzi-reviews' ) ) + '</button>' +
						'<button type="button" data-device="phone" aria-pressed="false">' + ic( 'phone' ) + esc( __( 'Phone', 'devenzi-reviews' ) ) + '</button>' +
					'</div>' +
					'<div class="st-embed-wrap">' +
						'<button type="button" class="dz-btn dz-btn--main" id="st-embed" aria-expanded="false">' + ic( 'code' ) + esc( __( 'Embed', 'devenzi-reviews' ) ) + '</button>' +
						'<div class="st-pop" id="st-pop" hidden></div>' +
					'</div>' +
				'</div>' +
			'</div>' +
			'<div class="st-stage dz-scroll">' +
				'<div class="st-frame" id="st-frame">' +
					'<div class="st-page-line is-title"></div><div class="st-page-line"></div><div class="st-page-line" style="width:86%"></div><div class="st-page-gap"></div>' +
					'<div class="st-preview" id="st-preview"></div>' +
					'<div class="st-hl" id="st-hl" hidden><span></span></div>' +
					'<div class="st-ebar" id="st-ebar" role="toolbar" hidden></div>' +
					'<div class="st-page-gap"></div><div class="st-page-line"></div><div class="st-page-line" style="width:72%"></div>' +
				'</div>' +
			'</div>' +
		'</div>' +
		'<aside class="st-panel" aria-label="' + esc( __( 'Settings', 'devenzi-reviews' ) ) + '">' +
			'<div class="st-phead">' + ic( 'brush' ) + '<div><b>' + esc( __( 'Your reviews widget', 'devenzi-reviews' ) ) + '</b><small>' + esc( __( 'Every change shows on the left at once', 'devenzi-reviews' ) ) + '</small></div></div>' +
			'<div class="st-pbody">' +
				'<div class="st-rail" role="tablist" aria-orientation="vertical">' +
					rail( 'place', 'store', __( 'Business', 'devenzi-reviews' ) ) +
					rail( 'layout', 'layout', __( 'Layout', 'devenzi-reviews' ) ) +
					rail( 'style', 'palette', __( 'Style', 'devenzi-reviews' ) ) +
					rail( 'content', 'list', __( 'Content', 'devenzi-reviews' ) ) +
				'</div>' +
				'<div class="st-content dz-scroll" id="st-content" role="tabpanel"></div>' +
			'</div>' +
		'</aside>' +
		'<div class="dz-toast" id="st-toast" role="status"></div>';

	function rail( tab, icon, label ) {
		return '<button type="button" role="tab" data-tab="' + tab + '" aria-selected="' + ( state.tab === tab ) + '" aria-label="' + esc( label ) + '">' + ic( icon ) + '<span>' + esc( label ) + '</span></button>';
	}

	/* ---------- Panes ---------- */

	function head( icon, title, line ) {
		return '<div class="dz-sh">' + ic( icon ) + '<div><b>' + esc( title ) + '</b><small>' + esc( line ) + '</small></div></div>';
	}
	function sub( icon, title, aside ) {
		return '<div class="dz-sub">' + ic( icon ) + esc( title ) + ( aside ? '<span class="dz-sub-aside">' + esc( aside ) + '</span>' : '' ) + '</div>';
	}
	function seg( key, options ) {
		return '<div class="dz-seg" role="group">' + options.map( function ( o ) {
			return '<button type="button" data-set="' + key + '" data-value="' + esc( o[ 0 ] ) + '" aria-pressed="false">' + ( o[ 2 ] ? ic( o[ 2 ] ) : '' ) + esc( o[ 1 ] ) + '</button>';
		} ).join( '' ) + '</div>';
	}
	function opt( key, icon, title, line ) {
		return '<div class="dz-opt" data-opt="' + key + '">' +
			'<span class="dz-opt-ic">' + ic( icon ) + '</span>' +
			'<span class="dz-opt-text"><b>' + esc( title ) + '</b><small>' + esc( line ) + '</small></span>' +
			'<button type="button" class="dz-switch" role="switch" data-toggle="' + key + '" aria-checked="false" aria-label="' + esc( title ) + '"></button>' +
		'</div>';
	}
	function hint( kind, title, text, actions ) {
		return '<div class="dz-hint' + ( kind ? ' dz-hint--' + kind : '' ) + '"><span class="dz-hint-ic">' + ( 'warn' === kind ? '!' : ( 'good' === kind ? ic( 'check' ) : 'i' ) ) + '</span><div><b>' + esc( title ) + '</b><p>' + esc( text ) + '</p>' + ( actions ? '<div class="dz-hint-do">' + actions + '</div>' : '' ) + '</div></div>';
	}

	function panePlace() {
		var c = state.config;
		var p = state.data && state.data.place;
		var demo = 'demo' === c.source;
		var html = '<div class="st-sec">' + head( 'store', __( 'Your business', 'devenzi-reviews' ), __( 'Whose Google reviews appear', 'devenzi-reviews' ) );
		html += '<div class="st-place"><span class="st-place-ic' + ( demo ? ' is-demo' : '' ) + '">' + ic( demo ? 'star' : 'pin' ) + '</span><div class="st-place-text"><b>' + esc( p ? p.name : c.place_name ) + '</b><small>' + esc( p ? p.address : '' ) + '</small></div></div>';
		html += '<div class="st-place-meta">';
		if ( demo ) {
			html += '<span class="dz-pill dz-pill--warn">' + esc( __( 'Sample reviews', 'devenzi-reviews' ) ) + '</span>';
		} else {
			html += '<span class="dz-pill dz-pill--good">' + ic( 'check' ) + esc( __( 'Google', 'devenzi-reviews' ) ) + '</span>';
		}
		if ( p ) {
			html += '<span class="dz-pill dz-num">★ ' + esc( num( p.rating, 1 ) ) + ' · ' + esc( sprintf( _n( '%s review', '%s reviews', p.count, 'devenzi-reviews' ), num( p.count ) ) ) + '</span>';
			html += '<span class="dz-pill dz-num">' + esc( sprintf( _n( '%d delivered', '%d delivered', state.data.reviews.length, 'devenzi-reviews' ), state.data.reviews.length ) ) + '</span>';
		}
		html += '</div>';
		if ( p && ! demo && 'live' !== state.settings.storage && state.data.fetched ) {
			html += '<div class="st-fresh"><small>' + esc( sprintf(
				/* translators: %s: time like "3 hours ago" */
				__( 'Fetched from Google %s', 'devenzi-reviews' ), ago( state.data.fetched ) ) ) + '</small>' +
				'<button type="button" class="dz-btn dz-btn--s dz-btn--quiet" data-refresh>' + ic( 'clock' ) + esc( sprintf(
					/* translators: %d: number of fetches */
					_n( 'Update now (%d fetch)', 'Update now (%d fetches)', c.langs.length, 'devenzi-reviews' ), c.langs.length ) ) + '</button></div>';
		}
		if ( state.error ) {
			var fix = state.settings.canManage && /key|denied/.test( state.error.code || '' ) ? '<a class="dz-btn dz-btn--s" href="' + esc( S.setup ) + '" target="_blank" rel="noopener">' + ic( 'key' ) + esc( __( 'Open the Google settings', 'devenzi-reviews' ) ) + '</a>' : '';
			html += '<div class="st-error">' + hint( 'warn', __( 'Google did not deliver', 'devenzi-reviews' ), state.error.message, fix ) + '</div>';
		}
		html += sub( 'search', __( 'Find your business', 'devenzi-reviews' ) );
		if ( state.settings.hasKey ) {
			html += '<div class="dz-field">' + ic( 'search' ) + '<input class="dz-input" id="st-search" type="search" autocomplete="off" placeholder="' + esc( __( 'Name and town, e.g. Café Lindenblatt Berlin', 'devenzi-reviews' ) ) + '"></div>';
			html += '<div class="st-results" id="st-results"></div>';
		} else {
			html += hint( '', __( 'Real reviews need a Google key', 'devenzi-reviews' ),
				__( 'Google gives its reviews to your own API key. Setting it up takes about five minutes; the first 1,000 fetches a month are free.', 'devenzi-reviews' ),
				state.settings.canManage
					? '<a class="dz-btn dz-btn--main dz-btn--s" href="' + esc( S.setup ) + '" target="_blank" rel="noopener">' + ic( 'key' ) + esc( __( 'Connect Google', 'devenzi-reviews' ) ) + '</a>'
					: '' );
		}
		html += sub( 'star', __( 'Try it with samples', 'devenzi-reviews' ) );
		html += '<div class="st-results">' + state.samples.map( function ( s ) {
			var on = 'demo' === c.source && c.place === s.id;
			return '<button type="button" class="st-result' + ( on ? ' is-on' : '' ) + '" data-pick="demo" data-id="' + esc( s.id ) + '" data-name="' + esc( s.name ) + '"><span class="st-result-ic">' + ic( on ? 'check' : 'star' ) + '</span><span><b>' + esc( s.name ) + '</b><small>' + esc( s.address ) + '</small></span></button>';
		} ).join( '' ) + '</div>';
		html += '</div>';

		html += '<div class="st-sec st-langs">' + langsPart() + '</div>';
		return html;
	}

	/* Languages: found by trying the common ones when a business is chosen; each can be switched off again. */
	function langsPart() {
		var c = state.config;
		var counts = langCounts();
		var site = S.languages[ S.siteLang ] || S.siteLang;
		var html = head( 'globe', __( 'Languages', 'devenzi-reviews' ), __( 'Google sends up to 5 reviews written in each language', 'devenzi-reviews' ) );
		if ( state.probing ) {
			html += '<div class="st-langs-busy"><div class="dz-shimmer"></div><small>' + esc( sprintf(
				/* translators: %d: number of languages */
				__( 'Looking for reviews in %d languages …', 'devenzi-reviews' ), S.probe.length ) ) + '</small></div>';
		}
		html += '<div class="dz-chips">' + Object.keys( S.languages ).map( function ( code ) {
			var n = counts && 'number' === typeof counts[ code ] ? counts[ code ] : null;
			return '<button type="button" class="dz-chip' + ( 0 === n ? ' is-empty' : '' ) + '" data-lang="' + code + '" aria-pressed="false">' + esc( S.languages[ code ] ) + ( null !== n ? '<i class="dz-num">' + n + '</i>' : '' ) + '</button>';
		} ).join( '' ) + '</div>';
		html += '<p class="st-langs-note" id="st-langs-note"></p>';
		html += '<p class="st-langs-note" id="st-langs-rare" hidden></p>';
		if ( ! state.probing ) {
			html += '<button type="button" class="dz-btn dz-btn--s dz-btn--quiet st-probe" data-probe>' + ic( 'search' ) + esc( 'places' === c.source
				? sprintf(
					/* translators: %d: number of fetches */
					__( 'Find the languages again (%d fetches)', 'devenzi-reviews' ), S.probe.length )
				: __( 'Find the languages again', 'devenzi-reviews' ) ) + '</button>';
		}
		html += sub( 'text', __( 'Reviews in other languages', 'devenzi-reviews' ) ) + seg( 'foreign', [
			[ 'mark', __( 'All languages', 'devenzi-reviews' ) ],
			[ 'page', __( 'Page language only', 'devenzi-reviews' ) ],
		] );
		html += '<p class="st-langs-note" id="st-foreign-why"></p>';
		html += '<div id="st-foreign-hint" hidden>' + hint( '', sprintf(
			/* translators: %s: language name */
			__( '%s is not switched on', 'devenzi-reviews' ), site ), sprintf(
			/* translators: %s: language name */
			__( 'Your site is in %s. Until that language is on, the widget shows all languages.', 'devenzi-reviews' ), site ) ) + '</div>';
		return html;
	}

	/* Reviews written in each language: from the language search, else from what was delivered (chosen ones only). */
	function langCounts() {
		var c = state.config;
		if ( state.probe && state.probe.key === c.source + '|' + c.place ) {
			return state.probe.counts;
		}
		if ( ! state.data || ! state.data.reviews ) {
			return null;
		}
		var out = {};
		c.langs.forEach( function ( l ) {
			out[ l ] = 0;
		} );
		state.data.reviews.forEach( function ( r ) {
			var l = ( r.original_lang || r.lang || '' ).slice( 0, 2 ).toLowerCase();
			if ( ! r.translated && l in out ) {
				out[ l ]++;
			}
		} );
		return out;
	}

	function paneLayout() {
		var c = state.config;
		var tiles = [
			[ 'carousel', __( 'Carousel', 'devenzi-reviews' ), __( 'One row to browse', 'devenzi-reviews' ) ],
			[ 'grid', __( 'Grid', 'devenzi-reviews' ), __( 'All at a glance', 'devenzi-reviews' ) ],
			[ 'list', __( 'List', 'devenzi-reviews' ), __( 'One below the other, room for text', 'devenzi-reviews' ) ],
			[ 'badge', __( 'Badge', 'devenzi-reviews' ), __( 'The rating, small', 'devenzi-reviews' ) ],
		];
		var html = '<div class="st-sec">' + head( 'layout', __( 'Layout', 'devenzi-reviews' ), __( 'How the reviews sit on your page', 'devenzi-reviews' ) );
		html += '<div class="st-tiles">' + tiles.map( function ( t ) {
			return '<button type="button" class="dz-tile" data-set="layout" data-value="' + t[ 0 ] + '" aria-pressed="false"><span class="st-mini st-mini--' + t[ 0 ] + '"><span class="st-mini-in" data-tile="' + t[ 0 ] + '" inert></span></span><b>' + esc( t[ 1 ] ) + '</b><small>' + esc( t[ 2 ] ) + '</small></button>';
		} ).join( '' ) + '</div>';
		if ( 'badge' === c.layout ) {
			html += '<div class="st-more">' + sub( 'pin', __( 'Where the badge sits', 'devenzi-reviews' ) ) + seg( 'float', [
				[ 'inline', __( 'In the content', 'devenzi-reviews' ) ],
				[ 'left', __( 'Bottom left', 'devenzi-reviews' ) ],
				[ 'right', __( 'Bottom right', 'devenzi-reviews' ) ],
			] ) + '</div>';
		}
		if ( 'carousel' === c.layout ) {
			html += '<div class="st-more">' + sub( 'play', __( 'Movement', 'devenzi-reviews' ) ) + '<div class="dz-opts">' + opt( 'autoplay', 'play', __( 'Move on by itself', 'devenzi-reviews' ), __( 'Every 6 seconds, with a pause button for visitors', 'devenzi-reviews' ) ) + '</div></div>';
		}
		html += '</div>';
		return html;
	}

	var COLORS = [ '', '#1a73e8', '#0f9d8a', '#2f9e44', '#e8590c', '#c2255c', '#7048e8' ];

	// What each style brings along; the fine controls below change it afterwards.
	var SKINS = {
		classic: [ __( 'Cards with a breath of shadow', 'devenzi-reviews' ), { card: 'light', radius: 'm', shadow: 'soft', stars: 'gold' } ],
		minimal: [ __( 'Only type and air', 'devenzi-reviews' ), { card: 'plain', radius: 's', shadow: 'none', stars: 'gold' } ],
		bubble: [ __( 'Each review a speech bubble', 'devenzi-reviews' ), { card: 'light', radius: 'l', shadow: 'soft', stars: 'gold' } ],
		quote: [ __( 'Big quotes, serif type', 'devenzi-reviews' ), { card: 'light', radius: 's', shadow: 'soft', stars: 'gold' } ],
		glass: [ __( 'Frosted glass on your colour', 'devenzi-reviews' ), { card: 'light', radius: 'l', shadow: 'soft', stars: 'gold' } ],
		night: [ __( 'A dark stage, shining stars', 'devenzi-reviews' ), { card: 'light', radius: 'm', shadow: 'none', stars: 'gold' } ],
		polaroid: [ __( 'Little prints with the picture', 'devenzi-reviews' ), { card: 'light', radius: 's', shadow: 'float', stars: 'gold' } ],
		tinted: [ __( 'Surfaces in your colour', 'devenzi-reviews' ), { card: 'light', radius: 'l', shadow: 'none', stars: 'accent' } ],
	};

	function paneStyle() {
		var html = '<div class="st-sec">' + head( 'palette', __( 'Style', 'devenzi-reviews' ), __( 'Pick a look, then fine-tune it below', 'devenzi-reviews' ) );
		html += '<div class="st-tiles st-tiles--skins">' + Object.keys( SKINS ).map( function ( k ) {
			return '<button type="button" class="dz-tile" data-skin="' + k + '" data-set="skin" data-value="' + k + '" aria-pressed="false"><span class="st-mini st-mini--skin st-mini--' + esc( state.config.layout ) + '"><span class="st-mini-in" data-skintile="' + k + '" inert></span></span><b>' + esc( S.skins[ k ] || k ) + '</b><small>' + esc( SKINS[ k ][ 0 ] ) + '</small></button>';
		} ).join( '' ) + '</div>';
		html += '</div><div class="st-sec">' + head( 'brush', __( 'Fine-tune', 'devenzi-reviews' ), __( 'Your colour and the details of the style', 'devenzi-reviews' ) );
		html += sub( 'palette', __( 'Colour of buttons and links', 'devenzi-reviews' ) );
		html += '<div class="dz-swatches">' + COLORS.map( function ( col ) {
			var label = col ? col : __( 'Neutral', 'devenzi-reviews' );
			return '<button type="button" class="dz-swatch" style="--c:' + ( col || '#1f2937' ) + '" data-set="accent" data-value="' + col + '" aria-pressed="false" aria-label="' + esc( label ) + '" title="' + esc( label ) + '"></button>';
		} ).join( '' ) + '<span class="dz-swatch dz-swatch--rainbow" id="st-own" title="' + esc( __( 'Your own colour', 'devenzi-reviews' ) ) + '"><input type="color" id="st-color" aria-label="' + esc( __( 'Your own colour', 'devenzi-reviews' ) ) + '"></span></div>';
		html += sub( 'card', __( 'Cards', 'devenzi-reviews' ) ) + seg( 'card', [ [ 'light', __( 'Light', 'devenzi-reviews' ) ], [ 'dark', __( 'Dark', 'devenzi-reviews' ) ], [ 'plain', __( 'No surface', 'devenzi-reviews' ) ] ] );
		html += sub( 'corner', __( 'Corners', 'devenzi-reviews' ) ) + seg( 'radius', [ [ 's', __( 'Square', 'devenzi-reviews' ) ], [ 'm', __( 'Round', 'devenzi-reviews' ) ], [ 'l', __( 'Very round', 'devenzi-reviews' ) ] ] );
		html += sub( 'shadow', __( 'Shadow', 'devenzi-reviews' ) ) + seg( 'shadow', [ [ 'none', __( 'None', 'devenzi-reviews' ) ], [ 'soft', __( 'A breath', 'devenzi-reviews' ) ], [ 'float', __( 'Floating', 'devenzi-reviews' ) ] ] );
		html += sub( 'star', __( 'Stars', 'devenzi-reviews' ) ) + seg( 'stars', [ [ 'gold', __( 'Gold', 'devenzi-reviews' ) ], [ 'accent', __( 'In your colour', 'devenzi-reviews' ) ] ] );
		html += '</div>';
		return html;
	}

	function paneContent() {
		var html = '<div class="st-sec">' + head( 'list', __( 'Content', 'devenzi-reviews' ), __( 'Which reviews, in which order', 'devenzi-reviews' ) );
		html += sub( 'count', __( 'How many', 'devenzi-reviews' ) ) + seg( 'count', [ [ '3', '3' ], [ '5', '5' ], [ '10', '10' ], [ '50', __( 'All', 'devenzi-reviews' ) ] ] );
		html += sub( 'star', __( 'At least', 'devenzi-reviews' ) ) + seg( 'min_rating', [ [ '0', __( 'All ratings', 'devenzi-reviews' ) ], [ '4', __( '4 stars', 'devenzi-reviews' ) ], [ '5', __( '5 stars', 'devenzi-reviews' ) ] ] );
		html += sub( 'sort', __( 'Order', 'devenzi-reviews' ) ) + seg( 'order', [ [ 'source', __( 'As Google sorts', 'devenzi-reviews' ) ], [ 'newest', __( 'Newest', 'devenzi-reviews' ) ], [ 'best', __( 'Best', 'devenzi-reviews' ) ], [ 'random', __( 'Random', 'devenzi-reviews' ) ] ] );
		html += sub( 'text', __( 'Length of the text', 'devenzi-reviews' ) ) + seg( 'text', [ [ 'short', __( 'Short', 'devenzi-reviews' ) ], [ 'medium', __( 'Medium', 'devenzi-reviews' ) ], [ 'full', __( 'Full', 'devenzi-reviews' ) ] ] );
		html += sub( 'head', __( 'Show', 'devenzi-reviews' ) ) + '<div class="dz-opts">' +
			opt( 'head', 'head', __( 'Rating on top', 'devenzi-reviews' ), __( 'Average, number of reviews and the name', 'devenzi-reviews' ) ) +
			opt( 'date', 'clock', __( 'Date', 'devenzi-reviews' ), __( 'When each review was written', 'devenzi-reviews' ) ) +
			opt( 'write', 'pen', __( '"Write a review" button', 'devenzi-reviews' ), __( 'Leads visitors straight to Google', 'devenzi-reviews' ) ) +
			opt( 'summary', 'star', __( 'Google\'s AI summary', 'devenzi-reviews' ), __( 'Shown when Google sends one – not yet for every country', 'devenzi-reviews' ) ) +
		'</div>';
		html += pinnedPart();
		html += hiddenPart();
		if ( state.settings.consent ) {
			html += '<div class="st-gate-note">' + hint( '', __( 'On your page: after a click', 'devenzi-reviews' ),
				__( 'Privacy is set to two clicks: visitors see rating and name at once, the reviews with the pictures after a click or the consent in your cookie banner.', 'devenzi-reviews' ),
				state.settings.canManage ? '<a class="dz-btn dz-btn--s" href="' + esc( S.privacy ) + '" target="_blank" rel="noopener">' + esc( __( 'Privacy settings', 'devenzi-reviews' ) ) + '</a>' : '' ) + '</div>';
		}
		html += '<div class="st-rules">' + hint( 'good', __( 'What Google asks for is built in', 'devenzi-reviews' ), __( 'You cannot switch these off:', 'devenzi-reviews' ) ) +
			'<ul>' + [
				__( 'Author with photo, name and a link to their profile', 'devenzi-reviews' ),
				__( 'A note how the reviews were chosen and sorted', 'devenzi-reviews' ),
				__( 'A note on reviews Google translated, with the original', 'devenzi-reviews' ),
				__( 'Links to all reviews on Google and "Google Maps" as the source', 'devenzi-reviews' ),
			].map( function ( t ) {
				return '<li>' + ic( 'check' ) + esc( t ) + '</li>';
			} ).join( '' ) + '</ul></div>';
		html += '</div>';
		return html;
	}

	// Reviews put first in this widget, in that order; taken back with one click.
	function pinnedPart() {
		var ids = state.config.pinned || [];
		if ( ! ids.length ) {
			return '';
		}
		var known = ( state.data && state.data.reviews ) || [];
		var html = '<div class="st-hidden">' + sub( 'tack', __( 'Put first', 'devenzi-reviews' ), String( ids.length ) ) +
			'<p class="st-hidden-why">' + esc( __( 'They come before all others, whatever the order. Visitors see the note "put first by the site owner".', 'devenzi-reviews' ) ) + '</p>';
		html += ids.map( function ( id ) {
			var r = known.filter( function ( x ) {
				return x.id === id;
			} )[ 0 ];
			return '<div class="st-hidden-row"><span>' + ( r
				? '<b>' + esc( ( r.author && r.author.name ) || __( 'Google user', 'devenzi-reviews' ) ) + '</b> · ' + '★'.repeat( r.rating ) + '<small>' + esc( r.text.slice( 0, 90 ) ) + ( r.text.length > 90 ? '…' : '' ) + '</small>'
				: '<small>' + esc( __( 'Not delivered by Google right now.', 'devenzi-reviews' ) ) + '</small>' ) + '</span>' +
				'<button type="button" class="dz-btn dz-btn--s" data-unpin="' + esc( id ) + '">' + ic( 'tack' ) + esc( __( 'Do not put first', 'devenzi-reviews' ) ) + '</button></div>';
		} ).join( '' );
		return html + '</div>';
	}

	// Reviews hidden in this widget: shown again with one click. Only their ids are kept.
	function hiddenPart() {
		var ids = state.config.hidden || [];
		if ( ! ids.length ) {
			return '';
		}
		var known = ( state.data && state.data.reviews ) || [];
		var here = known.filter( function ( r ) {
			return ids.indexOf( r.id ) >= 0;
		} );
		var gone = ids.length - here.length;
		var html = '<div class="st-hidden">' + sub( 'eyeoff', __( 'Hidden reviews', 'devenzi-reviews' ), String( ids.length ) ) +
			'<p class="st-hidden-why">' + esc( __( 'Visitors see the note "Selected by the site owner" as long as one of them is hidden.', 'devenzi-reviews' ) ) + '</p>';
		html += here.map( function ( r ) {
			return '<div class="st-hidden-row"><span><b>' + esc( ( r.author && r.author.name ) || __( 'Google user', 'devenzi-reviews' ) ) + '</b> · ' + '★'.repeat( r.rating ) + '<small>' + esc( r.text.slice( 0, 90 ) ) + ( r.text.length > 90 ? '…' : '' ) + '</small></span>' +
				'<button type="button" class="dz-btn dz-btn--s" data-unhide="' + esc( r.id ) + '">' + ic( 'eye' ) + esc( __( 'Show again', 'devenzi-reviews' ) ) + '</button></div>';
		} ).join( '' );
		if ( gone > 0 ) {
			html += '<div class="st-hidden-row"><span><small>' + esc( sprintf( _n( '%d more is not delivered by Google right now.', '%d more are not delivered by Google right now.', gone, 'devenzi-reviews' ), gone ) ) + '</small></span>' +
				'<button type="button" class="dz-btn dz-btn--s dz-btn--quiet" data-unhide-gone>' + esc( __( 'Forget', 'devenzi-reviews' ) ) + '</button></div>';
		}
		return html + '</div>';
	}

	function renderPane() {
		var focus = document.activeElement && root.contains( document.activeElement ) ? document.activeElement : null;
		var key = focus && focus.dataset ? focus.dataset.set + '|' + focus.dataset.value : '';
		var pane = { place: panePlace, layout: paneLayout, style: paneStyle, content: paneContent }[ state.tab ];
		$( '#st-content' ).innerHTML = pane();
		$$( '.st-rail [data-tab]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-selected', b.dataset.tab === state.tab ? 'true' : 'false' );
		} );
		sync();
		fillTiles();
		if ( key ) {
			var again = $( '[data-set="' + key.split( '|' )[ 0 ] + '"][data-value="' + key.split( '|' )[ 1 ] + '"]' );
			if ( again ) {
				again.focus();
			}
		}
		if ( 'place' === state.tab && state.results ) {
			showResults();
		}
	}

	/* Pressed states follow the settings. */
	function sync() {
		var c = state.config;
		$$( '[data-set]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', String( c[ b.dataset.set ] ) === b.dataset.value ? 'true' : 'false' );
		} );
		$$( '[data-toggle]' ).forEach( function ( b ) {
			var on = !! c[ b.dataset.toggle ];
			var row = b.closest( '.dz-opt' );
			if ( row ) {
				b.setAttribute( 'aria-checked', on ? 'true' : 'false' );
				row.classList.toggle( 'is-on', on );
			} else {
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			}
		} );
		$$( '[data-lang]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', c.langs.indexOf( b.dataset.lang ) >= 0 ? 'true' : 'false' );
		} );
		var own = $( '#st-own' );
		if ( own ) {
			var custom = c.accent && COLORS.indexOf( c.accent ) < 0;
			own.setAttribute( 'aria-pressed', custom ? 'true' : 'false' );
			own.style.boxShadow = custom ? '0 0 0 3px #fff, 0 0 0 5px var(--dz-ink)' : '';
			$( '#st-color' ).value = c.accent || '#1f2937';
		}
		var note = $( '#st-langs-note' );
		if ( note ) {
			var n = c.langs.length;
			var counts = langCounts();
			var sum = 0;
			var month = 0;
			var rare = [];
			c.langs.forEach( function ( l ) {
				var known = counts && 'number' === typeof counts[ l ];
				sum = null !== sum && known ? sum + counts[ l ] : null;
				// A language with fewer than S.rare reviews is asked once a week, the others every day.
				if ( known && counts[ l ] < S.rare ) {
					rare.push( S.languages[ l ] || l );
					month += S.perMonth[ 1 ];
				} else {
					month += S.perMonth[ 0 ];
				}
			} );
			month = Math.round( month );
			var daily = 'demo' !== c.source && 'live' !== state.settings.storage;
			note.textContent = [
				/* translators: %d: number of languages */
				sprintf( _n( '%d language', '%d languages', n, 'devenzi-reviews' ), n ),
				null !== sum
					/* translators: %d: number of reviews */
					? sprintf( _n( '%d review', '%d reviews', sum, 'devenzi-reviews' ), sum )
					/* translators: %d: number of reviews */
					: sprintf( __( 'up to %d reviews', 'devenzi-reviews' ), n * 5 ),
				'demo' === c.source
					? __( 'samples, no fetches', 'devenzi-reviews' )
					: 'live' === state.settings.storage
					/* translators: %d: number of fetches */
					? sprintf( _n( '%d fetch per page view', '%d fetches per page view', n, 'devenzi-reviews' ), n )
					/* translators: %s: number of fetches */
					: sprintf( _n( 'about %s fetch a month', 'about %s fetches a month', month, 'devenzi-reviews' ), num( month ) ),
			].join( ' · ' );
			var why = $( '#st-langs-rare' );
			why.hidden = ! ( daily && rare.length );
			why.textContent = rare.length ? sprintf(
				/* translators: 1: language names, 2: number of reviews (3) */
				_n( '%1$s has fewer than %2$d reviews, so it is updated once a week – about 4 instead of 30 fetches a month. New reviews rarely come in there.', '%1$s have fewer than %2$d reviews each, so they are updated once a week – about 4 instead of 30 fetches a month each. New reviews rarely come in there.', rare.length, 'devenzi-reviews' ),
				rare.join( ', ' ), S.rare
			) : '';
		}
		var why = $( '#st-foreign-why' );
		if ( why ) {
			why.textContent = 'page' === c.foreign
				? __( 'Visitors see only reviews in the language of the page they are on – on multilingual sites, each page its own.', 'devenzi-reviews' )
				: __( 'A review in another language than the page carries a quiet mark like FR.', 'devenzi-reviews' );
		}
		var fh = $( '#st-foreign-hint' );
		if ( fh ) {
			fh.hidden = ! ( 'page' === c.foreign && c.langs.indexOf( S.siteLang ) < 0 );
		}
	}

	/* ---------- Data and preview ---------- */

	function dataKey() {
		var c = state.config;
		return c.source + '|' + c.place + '|' + c.langs.join( ',' );
	}

	var dataSeq = 0;
	function loadData( fresh ) {
		var key = dataKey();
		var mine = ++dataSeq;
		state.dataKey = key;
		state.data = null;
		state.error = null;
		var c = state.config;
		var pre = state.preloaded;
		state.preloaded = null;
		// The language search already brought these reviews.
		var ask = pre && pre.key === key && ! fresh
			? Promise.resolve( pre.data )
			: wp.apiFetch( { path: '/devenzi-reviews/v1/data?' + new URLSearchParams( { source: c.source, place: c.place, langs: c.langs.join( ',' ), fresh: fresh ? '1' : '' } ).toString() } );
		showLoading();
		ask.then( function ( data ) {
			if ( mine !== dataSeq ) {
				return;
			}
			state.data = data;
			if ( data.place && data.place.name && data.place.name !== state.config.place_name ) {
				state.config.place_name = data.place.name;
			}
			if ( 'place' === state.tab ) {
				renderPane();
			}
			preview();
		} ).catch( function ( err ) {
			if ( mine !== dataSeq ) {
				return;
			}
			state.error = { code: err && err.code, message: err && err.message ? err.message : __( 'Google could not be reached.', 'devenzi-reviews' ) };
			if ( 'place' === state.tab ) {
				renderPane();
			}
			$( '#st-preview' ).classList.remove( 'is-loading' );
			$( '#st-preview' ).innerHTML = '<div class="st-preview-hint">' + hint( 'warn', __( 'Here your reviews will appear', 'devenzi-reviews' ), __( 'Google did not deliver yet – the reason is under "Your business" on the right.', 'devenzi-reviews' ), '<button type="button" class="dz-btn dz-btn--s" data-goto="place">' + ic( 'store' ) + esc( __( 'Show me', 'devenzi-reviews' ) ) + '</button>' ) + '</div>';
		} );
	}

	/* Tries the common languages once (one fetch each) and switches on those with reviews. */
	var probeSeq = 0;
	function probe( source, place, name ) {
		var mine = ++probeSeq;
		state.probing = true;
		if ( 'place' === state.tab ) {
			renderPane();
		}
		showLoading();
		wp.apiFetch( { path: '/devenzi-reviews/v1/probe?' + new URLSearchParams( { source: source, place: place } ).toString() } ).then( function ( res ) {
			if ( mine !== probeSeq ) {
				return;
			}
			state.probing = false;
			state.probe = { key: source + '|' + place, counts: res.counts || {}, total: res.total };
			var langs = ( res.found || [] ).slice( 0, MAX_LANGS );
			langs = langs.length ? langs : state.config.langs;
			state.preloaded = { key: source + '|' + place + '|' + langs.join( ',' ), data: res.data };
			var same = dataKey() === state.preloaded.key;
			setMany( { source: source, place: place, place_name: name, langs: langs } );
			if ( same ) {
				state.preloaded = null;
				state.data = res.data;
				preview();
			}
			if ( 'place' === state.tab ) {
				renderPane();
			}
			toast( sprintf(
				/* translators: 1: languages, 2: reviews */
				_n( 'Reviews found in %1$d language – %2$d in all.', 'Reviews found in %1$d languages – %2$d in all.', langs.length, 'devenzi-reviews' ),
				langs.length, res.total || 0
			) );
		} ).catch( function () {
			if ( mine !== probeSeq ) {
				return;
			}
			// The usual fetch shows what went wrong.
			state.probing = false;
			setMany( { source: source, place: place, place_name: name } );
			if ( 'place' === state.tab ) {
				renderPane();
			}
		} );
	}

	function showLoading() {
		var el = $( '#st-preview' );
		el.classList.add( 'is-loading' );
		el.innerHTML = '<div class="st-loading"><div class="dz-shimmer"></div><div class="dz-shimmer"></div><div class="dz-shimmer"></div><div class="dz-shimmer"></div></div>';
	}

	var renderSeq = 0;
	var renderTimer = null;
	function preview() {
		clearTimeout( renderTimer );
		renderTimer = setTimeout( function () {
			if ( ! state.data ) {
				return;
			}
			var mine = ++renderSeq;
			wp.apiFetch( { path: '/devenzi-reviews/v1/render', method: 'POST', data: { config: state.config, data: state.data, layouts: 1, skins: 1 } } ).then( function ( res ) {
				if ( mine !== renderSeq ) {
					return;
				}
				var el = $( '#st-preview' );
				el.classList.remove( 'is-loading' );
				el.innerHTML = res.html;
				if ( window.devenziReviews ) {
					window.devenziReviews.start( el );
				}
				reAnchor();
				state.tiles = res.tiles || null;
				state.skinTiles = res.skins || null;
				fillTiles();
			} ).catch( function ( err ) {
				if ( mine !== renderSeq ) {
					return;
				}
				$( '#st-preview' ).classList.remove( 'is-loading' );
				toast( err && err.message ? err.message : __( 'The preview could not be drawn – the next change tries again.', 'devenzi-reviews' ) );
			} );
		}, 90 );
	}

	/* The look (colour, cards, corners, shadow, stars) changes on the widget right away; the server's HTML follows. */
	var LOOK = { skin: 'dzr--skin-', card: 'dzr--card-', radius: 'dzr--r-', shadow: 'dzr--sh-', stars: 'dzr--stars-' };
	function quickLook() {
		var c = state.config;
		$$( '#st-preview .dzr, [data-tile] .dzr' ).forEach( function ( d ) {
			Object.keys( LOOK ).forEach( function ( k ) {
				Array.prototype.slice.call( d.classList ).forEach( function ( cls ) {
					if ( 0 === cls.indexOf( LOOK[ k ] ) ) {
						d.classList.remove( cls );
					}
				} );
				d.classList.add( LOOK[ k ] + c[ k ] );
			} );
			if ( c.accent ) {
				d.style.setProperty( '--dzr-accent', c.accent );
			} else {
				d.style.removeProperty( '--dzr-accent' );
			}
		} );
	}

	function fillTiles() {
		if ( ! state.tiles ) {
			return;
		}
		$$( '[data-skintile]' ).forEach( function ( el ) {
			el.innerHTML = state.skinTiles ? state.skinTiles[ el.dataset.skintile ] || '' : '';
			$$( '.dzr', el ).forEach( function ( d ) {
				d.classList.add( 'dzr-js' );
			} );
		} );
		$$( '[data-tile]' ).forEach( function ( el ) {
			el.innerHTML = state.tiles[ el.dataset.tile ] || '';
			$$( '.dzr', el ).forEach( function ( d ) {
				d.classList.add( 'dzr-js' );
			} );
		} );
	}

	/* ---------- Changes, undo, saving ---------- */

	function snapshot() {
		return JSON.stringify( { c: state.config, t: state.title } );
	}
	function setMany( values, noUndo ) {
		if ( ! noUndo ) {
			undo.push( snapshot() );
			if ( undo.length > 80 ) {
				undo.shift();
			}
			redo = [];
		}
		var before = dataKey();
		var layoutBefore = state.config.layout;
		Object.assign( state.config, values );
		sync();
		quickLook();
		if ( dataKey() !== before ) {
			loadData( false );
		} else {
			preview();
		}
		if ( state.config.layout !== layoutBefore && ( 'layout' === state.tab || 'style' === state.tab ) ) {
			renderPane();
		}
		if ( 'place' === state.tab && ( 'source' in values || 'place' in values ) ) {
			renderPane();
		}
		queueSave();
	}
	function restore( snap ) {
		var s = JSON.parse( snap );
		var before = dataKey();
		state.config = s.c;
		state.title = s.t;
		$( '#st-name' ).value = s.t;
		renderPane();
		if ( dataKey() !== before ) {
			loadData( false );
		} else {
			preview();
		}
		queueSave();
	}

	var saveTimer = null;
	var saving = false;
	var again = false;
	function status( kind, text ) {
		var el = $( '#st-state' );
		el.className = 'dz-state' + ( kind ? ' is-' + kind : '' );
		el.textContent = text;
	}
	function queueSave() {
		clearTimeout( saveTimer );
		status( 'busy', __( 'Saving …', 'devenzi-reviews' ) );
		saveTimer = setTimeout( save, 700 );
	}
	function save() {
		clearTimeout( saveTimer );
		saveTimer = null;
		if ( saving ) {
			again = true;
			return Promise.resolve();
		}
		saving = true;
		status( 'busy', __( 'Saving …', 'devenzi-reviews' ) );
		return wp.apiFetch( { path: '/devenzi-reviews/v1/widgets/' + ( state.id || 0 ), method: 'POST', data: { title: state.title, config: state.config } } ).then( function ( res ) {
			saving = false;
			if ( ! state.id && res.id ) {
				state.id = res.id;
				window.history.replaceState( null, '', S.studio + '&widget=' + res.id );
			}
			status( 'good', __( 'All changes saved', 'devenzi-reviews' ) );
			if ( again ) {
				again = false;
				return save();
			}
		} ).catch( function () {
			saving = false;
			status( 'warn', __( 'Not saved – next try with the next change', 'devenzi-reviews' ) );
		} );
	}

	/* ---------- Search ---------- */

	var searchTimer = null;
	var searchSeq = 0;
	function search( q ) {
		clearTimeout( searchTimer );
		q = q.trim();
		if ( q.length < 3 ) {
			state.results = null;
			showResults();
			return;
		}
		searchTimer = setTimeout( function () {
			var mine = ++searchSeq;
			state.searching = true;
			state.searchError = null;
			showResults();
			wp.apiFetch( { path: '/devenzi-reviews/v1/search?' + new URLSearchParams( { q: q, source: 'places' } ).toString() } ).then( function ( list ) {
				if ( mine !== searchSeq ) {
					return;
				}
				state.searching = false;
				state.results = list;
				showResults();
			} ).catch( function ( err ) {
				if ( mine !== searchSeq ) {
					return;
				}
				state.searching = false;
				state.results = [];
				state.searchError = err && err.message ? err.message : __( 'Google could not be reached.', 'devenzi-reviews' );
				showResults();
			} );
		}, 450 );
	}
	function showResults() {
		var el = $( '#st-results' );
		if ( ! el ) {
			return;
		}
		if ( state.searching ) {
			el.innerHTML = '<div class="dz-shimmer"></div><div class="dz-shimmer"></div>';
			return;
		}
		if ( state.searchError ) {
			el.innerHTML = hint( 'warn', __( 'The search did not work', 'devenzi-reviews' ), state.searchError, state.settings.canManage ? '<a class="dz-btn dz-btn--s" href="' + esc( S.setup ) + '" target="_blank" rel="noopener">' + ic( 'key' ) + esc( __( 'Open the Google settings', 'devenzi-reviews' ) ) + '</a>' : '' );
			return;
		}
		if ( ! state.results ) {
			el.innerHTML = '';
			return;
		}
		if ( ! state.results.length ) {
			el.innerHTML = hint( '', __( 'Nothing found', 'devenzi-reviews' ), __( 'Try the name together with the town, or paste the place id (it starts with ChIJ).', 'devenzi-reviews' ) );
			return;
		}
		el.innerHTML = state.results.map( function ( r ) {
			var on = 'places' === state.config.source && state.config.place === r.id;
			return '<button type="button" class="st-result' + ( on ? ' is-on' : '' ) + '" data-pick="places" data-id="' + esc( r.id ) + '" data-name="' + esc( r.name ) + '"><span class="st-result-ic">' + ic( on ? 'check' : 'pin' ) + '</span><span><b>' + esc( r.name ) + '</b><small>' + esc( r.address ) + '</small></span></button>';
		} ).join( '' );
	}

	/* ---------- Edit where it stands ---------- */

	// The parts of the widget that can be picked in the preview, the most specific first.
	var PARTS = [
		[ '.dzr-stars', 'stars', __( 'Stars', 'devenzi-reviews' ) ],
		[ '.dzr-nav', 'nav', __( 'Arrows', 'devenzi-reviews' ) ],
		[ '.dzr-note', 'note', __( 'Note from Google', 'devenzi-reviews' ) ],
		[ '.dzr-sum', 'summary', __( 'AI summary by Google', 'devenzi-reviews' ) ],
		[ '.dzr-badge', 'badge', __( 'Badge', 'devenzi-reviews' ) ],
		[ '.dzr-head', 'head', __( 'Rating on top', 'devenzi-reviews' ) ],
		[ '.dzr-card', 'card', __( 'Review', 'devenzi-reviews' ) ],
	];
	var picked = null;
	function partOf( node ) {
		var prev = $( '#st-preview' );
		if ( ! node || ! node.closest || ! prev.contains( node ) ) {
			return null;
		}
		for ( var i = 0; i < PARTS.length; i++ ) {
			var el = node.closest( PARTS[ i ][ 0 ] );
			if ( el && prev.contains( el ) ) {
				return { el: el, kind: PARTS[ i ][ 1 ], name: PARTS[ i ][ 2 ], index: $$( PARTS[ i ][ 0 ], prev ).indexOf( el ) };
			}
		}
		return null;
	}
	function place( box, el, above ) {
		var f = $( '#st-frame' ).getBoundingClientRect();
		var r = el.getBoundingClientRect();
		box.style.left = ( r.left - f.left ) + 'px';
		box.style.width = above ? '' : r.width + 'px';
		box.style.height = above ? '' : r.height + 'px';
		box.style.top = above ? Math.max( 4, r.top - f.top - box.offsetHeight - 10 ) + 'px' : ( r.top - f.top ) + 'px';
	}
	function outline( p, sel ) {
		var hl = $( '#st-hl' );
		if ( ! p ) {
			hl.hidden = true;
			return;
		}
		hl.hidden = false;
		hl.classList.toggle( 'is-sel', !! sel );
		hl.querySelector( 'span' ).textContent = p.name;
		place( hl, p.el, false );
	}
	function barHtml( kind ) {
		var c = state.config;
		var chip = function ( key, label ) {
			return '<button type="button" class="dz-chip" data-toggle="' + key + '" aria-pressed="false">' + esc( label ) + '</button>';
		};
		var html = '<b class="st-ebar-name">' + esc( picked.name ) + '</b>';
		if ( 'head' === kind ) {
			html += chip( 'head', __( 'Show', 'devenzi-reviews' ) ) + chip( 'write', __( '"Write a review" button', 'devenzi-reviews' ) );
		} else if ( 'card' === kind ) {
			html += seg( 'text', [ [ 'short', __( 'Short', 'devenzi-reviews' ) ], [ 'medium', __( 'Medium', 'devenzi-reviews' ) ], [ 'full', __( 'Full', 'devenzi-reviews' ) ] ] ) + chip( 'date', __( 'Date', 'devenzi-reviews' ) ) +
				( picked.el.dataset.review ? ( ( c.pinned || [] ).indexOf( picked.el.dataset.review ) >= 0
					? '<button type="button" class="dz-btn dz-btn--s dz-btn--quiet" data-unpin="' + esc( picked.el.dataset.review ) + '">' + ic( 'tack' ) + esc( __( 'Do not put first', 'devenzi-reviews' ) ) + '</button>'
					: '<button type="button" class="dz-btn dz-btn--s dz-btn--quiet" data-pinreview="' + esc( picked.el.dataset.review ) + '">' + ic( 'tack' ) + esc( __( 'Put it first', 'devenzi-reviews' ) ) + '</button>' ) +
					'<button type="button" class="dz-btn dz-btn--s dz-btn--quiet" data-hidereview="' + esc( picked.el.dataset.review ) + '">' + ic( 'eyeoff' ) + esc( __( 'Hide this review', 'devenzi-reviews' ) ) + '</button>' : '' ) +
				'<button type="button" class="dz-btn dz-btn--s dz-btn--quiet" data-goto="style">' + ic( 'palette' ) + esc( __( 'Style', 'devenzi-reviews' ) ) + '</button>';
		} else if ( 'stars' === kind ) {
			html += seg( 'stars', [ [ 'gold', __( 'Gold', 'devenzi-reviews' ) ], [ 'accent', __( 'In your colour', 'devenzi-reviews' ) ] ] );
		} else if ( 'note' === kind ) {
			html += seg( 'order', [ [ 'source', __( 'As Google sorts', 'devenzi-reviews' ) ], [ 'newest', __( 'Newest', 'devenzi-reviews' ) ], [ 'best', __( 'Best', 'devenzi-reviews' ) ], [ 'random', __( 'Random', 'devenzi-reviews' ) ] ] ) +
				'<small class="st-ebar-why">' + ic( 'info' ) + esc( __( 'Google asks for this note – it always stays.', 'devenzi-reviews' ) ) + '</small>';
		} else if ( 'summary' === kind ) {
			html += chip( 'summary', __( 'Show', 'devenzi-reviews' ) ) + '<small class="st-ebar-why">' + ic( 'info' ) + esc( __( 'Written by Google – shown as it comes, with Google\'s note.', 'devenzi-reviews' ) ) + '</small>';
		} else if ( 'nav' === kind ) {
			html += chip( 'autoplay', __( 'Move on by itself', 'devenzi-reviews' ) );
		} else if ( 'badge' === kind ) {
			html += seg( 'float', [ [ 'inline', __( 'In the content', 'devenzi-reviews' ) ], [ 'left', __( 'Bottom left', 'devenzi-reviews' ) ], [ 'right', __( 'Bottom right', 'devenzi-reviews' ) ] ] );
		}
		return html + '<button type="button" class="dz-btn dz-btn--s dz-btn--quiet dz-btn--icon st-ebar-x" data-ebar-close aria-label="' + esc( __( 'Close', 'devenzi-reviews' ) ) + '">×</button>';
	}
	function openBar( p ) {
		picked = p;
		var bar = $( '#st-ebar' );
		bar.innerHTML = barHtml( p.kind );
		bar.hidden = false;
		sync();
		outline( p, true );
		place( bar, p.el, true );
	}
	function closeBar() {
		picked = null;
		$( '#st-ebar' ).hidden = true;
		outline( null );
	}
	// After a change the preview is drawn anew: the bar stays with the same part.
	function reAnchor() {
		if ( ! picked ) {
			return;
		}
		var sel = PARTS.filter( function ( x ) {
			return x[ 1 ] === picked.kind;
		} )[ 0 ];
		var list = $$( sel[ 0 ], $( '#st-preview' ) );
		var el = list[ Math.min( picked.index, list.length - 1 ) ];
		if ( ! el ) {
			closeBar();
			return;
		}
		picked.el = el;
		openBar( picked );
	}

	/* ---------- Embed ---------- */

	function embedPop() {
		var pop = $( '#st-pop' );
		var code = '[devenzi_reviews id="' + state.id + '"]';
		pop.innerHTML = '<h3>' + esc( __( 'Put it on a page', 'devenzi-reviews' ) ) + '</h3>' +
			'<p>' + esc( __( 'Changes you make here show everywhere the widget is placed.', 'devenzi-reviews' ) ) + '</p>' +
			'<div class="st-pop-step"><i>1</i><span>' + esc( __( 'In the block editor: add the block "Devenzi Reviews" and choose this widget.', 'devenzi-reviews' ) ) + '</span></div>' +
			'<div class="st-pop-step"><i>2</i><span>' + esc( __( 'Anywhere else (classic editor, page builders): paste this shortcode.', 'devenzi-reviews' ) ) + '</span></div>' +
			'<div class="st-code"><code>' + esc( code ) + '</code><button type="button" class="dz-btn dz-btn--s" id="st-copy">' + ic( 'copy' ) + esc( __( 'Copy', 'devenzi-reviews' ) ) + '</button></div>';
		pop.hidden = false;
		$( '#st-embed' ).setAttribute( 'aria-expanded', 'true' );
	}

	var toastTimer = null;
	function toast( text ) {
		var t = $( '#st-toast' );
		t.textContent = text;
		t.classList.add( 'is-on' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			t.classList.remove( 'is-on' );
		}, 2400 );
	}

	/* ---------- Events ---------- */

	root.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( 'button, a' );
		var pop = $( '#st-pop' );
		if ( ! pop.hidden && ! e.target.closest( '.st-embed-wrap' ) ) {
			pop.hidden = true;
			$( '#st-embed' ).setAttribute( 'aria-expanded', 'false' );
		}
		if ( ! t ) {
			var row = e.target.closest( '.dz-opt' );
			if ( row ) {
				var sw = $( '[data-toggle]', row );
				var k = sw.dataset.toggle;
				var v = {};
				v[ k ] = ! state.config[ k ];
				setMany( v );
			}
			return;
		}
		var d = t.dataset;
		if ( d.tab ) {
			state.tab = d.tab;
			renderPane();
			$( '#st-content' ).scrollTop = 0;
		} else if ( d.goto ) {
			state.tab = d.goto;
			renderPane();
		} else if ( d.pinreview ) {
			closeBar();
			setMany( { pinned: ( state.config.pinned || [] ).concat( [ d.pinreview ] ) } );
			toast( __( 'Put first – the widget names your selection. Ctrl+Z takes it back.', 'devenzi-reviews' ) );
			if ( 'content' === state.tab ) {
				renderPane();
			}
		} else if ( d.unpin ) {
			closeBar();
			setMany( { pinned: ( state.config.pinned || [] ).filter( function ( x ) {
				return x !== d.unpin;
			} ) } );
			if ( 'content' === state.tab ) {
				renderPane();
			}
		} else if ( d.hidereview ) {
			closeBar();
			setMany( { hidden: ( state.config.hidden || [] ).concat( [ d.hidereview ] ), pinned: ( state.config.pinned || [] ).filter( function ( x ) {
				return x !== d.hidereview;
			} ) } );
			toast( __( 'Hidden – the widget now says that you selected. Ctrl+Z brings it back.', 'devenzi-reviews' ) );
			if ( 'content' === state.tab ) {
				renderPane();
			}
		} else if ( d.unhide ) {
			setMany( { hidden: ( state.config.hidden || [] ).filter( function ( x ) {
				return x !== d.unhide;
			} ) } );
			renderPane();
		} else if ( t.hasAttribute( 'data-unhide-gone' ) ) {
			var present = ( ( state.data && state.data.reviews ) || [] ).map( function ( r ) {
				return r.id;
			} );
			setMany( { hidden: ( state.config.hidden || [] ).filter( function ( x ) {
				return present.indexOf( x ) >= 0;
			} ) } );
			renderPane();
		} else if ( d.skin ) {
			setMany( Object.assign( { skin: d.skin }, SKINS[ d.skin ][ 1 ] ) );
		} else if ( d.set ) {
			var val = d.value;
			if ( 'count' === d.set || 'min_rating' === d.set ) {
				val = parseInt( val, 10 );
			}
			var o = {};
			o[ d.set ] = val;
			setMany( o );
		} else if ( d.toggle ) {
			var o2 = {};
			o2[ d.toggle ] = ! state.config[ d.toggle ];
			setMany( o2 );
		} else if ( d.lang ) {
			var langs = state.config.langs.slice();
			var i = langs.indexOf( d.lang );
			if ( i >= 0 ) {
				if ( langs.length === 1 ) {
					toast( __( 'At least one language stays on.', 'devenzi-reviews' ) );
					return;
				}
				langs.splice( i, 1 );
			} else {
				if ( langs.length >= MAX_LANGS ) {
					toast( __( 'Up to eight languages – each one is a fetch of its own.', 'devenzi-reviews' ) );
					return;
				}
				langs.push( d.lang );
			}
			setMany( { langs: langs } );
		} else if ( d.pick ) {
			if ( d.pick !== state.config.source || d.id !== state.config.place ) {
				probe( d.pick, d.id, d.name );
			}
		} else if ( t.hasAttribute( 'data-refresh' ) ) {
			loadData( true );
			toast( __( 'Asking Google again …', 'devenzi-reviews' ) );
		} else if ( t.hasAttribute( 'data-probe' ) ) {
			probe( state.config.source, state.config.place, state.config.place_name );
		} else if ( d.device ) {
			state.device = d.device;
			$$( '[data-device]' ).forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', b.dataset.device === state.device ? 'true' : 'false' );
			} );
			$( '#st-frame' ).classList.toggle( 'is-phone', 'phone' === state.device );
		} else if ( 'st-embed' === t.id ) {
			if ( ! pop.hidden ) {
				pop.hidden = true;
				t.setAttribute( 'aria-expanded', 'false' );
				return;
			}
			( state.id ? Promise.resolve() : save() ).then( embedPop );
		} else if ( 'st-copy' === t.id ) {
			var code = '[devenzi_reviews id="' + state.id + '"]';
			( navigator.clipboard ? navigator.clipboard.writeText( code ) : Promise.reject() ).then( function () {
				t.innerHTML = ic( 'check' ) + esc( __( 'Copied', 'devenzi-reviews' ) );
				setTimeout( function () {
					t.innerHTML = ic( 'copy' ) + esc( __( 'Copy', 'devenzi-reviews' ) );
				}, 2000 );
			} ).catch( function () {
				toast( __( 'Select the code and copy it with Ctrl+C.', 'devenzi-reviews' ) );
			} );
		}
	} );

	$( '#st-frame' ).addEventListener( 'mousemove', function ( e ) {
		if ( e.target.closest( '#st-ebar' ) ) {
			return;
		}
		var p = partOf( e.target );
		if ( picked && ( ! p || p.el === picked.el ) ) {
			outline( picked, true );
			return;
		}
		outline( p, false );
	} );
	$( '#st-frame' ).addEventListener( 'mouseleave', function () {
		outline( picked, true );
	} );
	$( '#st-frame' ).addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-ebar-close]' ) ) {
			closeBar();
			return;
		}
		if ( e.target.closest( '#st-ebar' ) ) {
			return;
		}
		var link = e.target.closest( '#st-preview a' );
		if ( link ) {
			e.preventDefault();
		}
		var p = partOf( e.target );
		if ( p ) {
			openBar( p );
		} else {
			closeBar();
		}
	}, true );
	$( '.st-stage' ).addEventListener( 'scroll', function () {
		if ( picked ) {
			place( $( '#st-ebar' ), picked.el, true );
			outline( picked, true );
		}
	}, { passive: true } );

	root.addEventListener( 'input', function ( e ) {
		if ( 'st-search' === e.target.id ) {
			search( e.target.value );
		} else if ( 'st-name' === e.target.id ) {
			state.title = e.target.value;
			queueSave();
		} else if ( 'st-color' === e.target.id ) {
			Object.assign( state.config, { accent: e.target.value } );
			sync();
			quickLook();
		}
	} );
	root.addEventListener( 'change', function ( e ) {
		if ( 'st-color' === e.target.id ) {
			state.config.accent = '';
			setMany( { accent: e.target.value } );
		}
	} );
	root.addEventListener( 'keydown', function ( e ) {
		if ( 'st-search' === e.target.id && 'Enter' === e.key ) {
			e.preventDefault();
			clearTimeout( searchTimer );
			search( e.target.value + ' ' );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var mod = e.ctrlKey || e.metaKey;
		if ( mod && 's' === e.key.toLowerCase() ) {
			e.preventDefault();
			save();
			return;
		}
		if ( 'Escape' === e.key && picked ) {
			closeBar();
			return;
		}
		if ( 'Escape' === e.key && ! $( '#st-pop' ).hidden ) {
			$( '#st-pop' ).hidden = true;
			$( '#st-embed' ).setAttribute( 'aria-expanded', 'false' );
			$( '#st-embed' ).focus();
			return;
		}
		var typing = e.target.matches && e.target.matches( 'input, textarea' );
		if ( mod && 'z' === e.key.toLowerCase() && ! typing ) {
			e.preventDefault();
			if ( e.shiftKey ) {
				if ( redo.length ) {
					undo.push( snapshot() );
					restore( redo.pop() );
				}
			} else if ( undo.length ) {
				redo.push( snapshot() );
				restore( undo.pop() );
			}
		}
	} );
	// Back from setting up the key in another tab: the search appears without reloading.
	window.addEventListener( 'focus', function () {
		if ( state.settings.hasKey || ! state.settings.canManage ) {
			return;
		}
		wp.apiFetch( { path: '/devenzi-reviews/v1/settings', method: 'POST', data: {} } ).then( function ( s ) {
			if ( s.hasKey ) {
				state.settings = s;
				if ( 'place' === state.tab ) {
					renderPane();
				}
				toast( __( 'Google is connected – search for your business.', 'devenzi-reviews' ) );
			}
		} ).catch( function () {} );
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( saveTimer || saving ) {
			save();
			e.preventDefault();
		}
	} );

	/* ---------- Start ---------- */

	wp.apiFetch( { path: '/devenzi-reviews/v1/search?q=demo&source=demo' } ).then( function ( list ) {
		state.samples = list;
		if ( 'place' === state.tab ) {
			renderPane();
		}
	} ).catch( function () {
		// Without the list the samples are simply not offered.
	} );
	renderPane();
	loadData( false );
}( window.wp ) );
