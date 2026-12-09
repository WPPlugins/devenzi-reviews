<?php
/**
 * The plugin's app page in the admin: "Overview" (welcome, your widgets) and "Settings" (connect Google, how reviews
 * stay current, uninstall). Designing happens in the studio, never here.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * App page.
 */
class Devenzi_Reviews_Admin {

	const PAGE = 'devenzi-reviews';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DEVENZI_REVIEWS_FILE ), array( __CLASS__, 'links' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ) );
	}

	/**
	 * The sub entry of the open tab lights up in the admin menu.
	 *
	 * @param string|null $file Submenu file.
	 * @return string|null
	 */
	public static function submenu_file( $file ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only marks the menu entry.
		if ( isset( $_GET['page'] ) && self::PAGE === $_GET['page'] && isset( $_GET['tab'] ) ) {
			$tab = sanitize_key( wp_unslash( $_GET['tab'] ) );
			if ( in_array( $tab, array( 'reviews', 'settings', 'help' ), true ) ) {
				return 'admin.php?page=' . self::PAGE . '&tab=' . $tab;
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		return $file;
	}

	/**
	 * URL of a tab.
	 *
	 * @param string $tab overview|settings.
	 * @return string
	 */
	public static function url( $tab = '' ) {
		return add_query_arg( array_filter( array( 'page' => self::PAGE, 'tab' => $tab ) ), admin_url( 'admin.php' ) );
	}

	/**
	 * "Open" and "Settings" on the plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'devenzi-reviews' ) . '</a>' );
		return $links;
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		$hook = add_menu_page( __( 'Reviews', 'devenzi-reviews' ), __( 'Reviews', 'devenzi-reviews' ), 'edit_pages', self::PAGE, array( __CLASS__, 'render' ), 'dashicons-star-filled', 58 );
		add_submenu_page( self::PAGE, __( 'Overview', 'devenzi-reviews' ), __( 'Overview', 'devenzi-reviews' ), 'edit_pages', self::PAGE, array( __CLASS__, 'render' ) );
		add_submenu_page( self::PAGE, __( 'All reviews', 'devenzi-reviews' ), __( 'All reviews', 'devenzi-reviews' ), 'edit_pages', 'admin.php?page=' . self::PAGE . '&tab=reviews' );
		add_submenu_page( self::PAGE, __( 'Settings', 'devenzi-reviews' ), __( 'Settings', 'devenzi-reviews' ), 'edit_pages', 'admin.php?page=' . self::PAGE . '&tab=settings' );
		add_submenu_page( self::PAGE, __( 'Help', 'devenzi-reviews' ), __( 'Help', 'devenzi-reviews' ), 'edit_pages', 'admin.php?page=' . self::PAGE . '&tab=help' );
		// Other plugins' notices do not belong on our page.
		add_action(
			'load-' . $hook,
			function () {
				remove_all_actions( 'admin_notices' );
				remove_all_actions( 'all_admin_notices' );
			}
		);
	}

	/**
	 * Styles and script of the page.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'devenzi-reviews-admin', DEVENZI_REVIEWS_URL . 'assets/css/admin.css', array( 'devenzi-reviews-ui', 'devenzi-reviews' ), DEVENZI_REVIEWS_VERSION );
		wp_register_script( 'devenzi-reviews-qr', DEVENZI_REVIEWS_URL . 'assets/js/qr.js', array(), DEVENZI_REVIEWS_VERSION, true );
		wp_enqueue_script( 'devenzi-reviews-admin', DEVENZI_REVIEWS_URL . 'assets/js/admin.js', array( 'wp-api-fetch', 'wp-i18n', 'devenzi-reviews', 'devenzi-reviews-qr' ), DEVENZI_REVIEWS_VERSION, true );
		wp_enqueue_script( 'devenzi-reviews-library', DEVENZI_REVIEWS_URL . 'assets/js/library.js', array( 'devenzi-reviews-admin' ), DEVENZI_REVIEWS_VERSION, true );
		wp_set_script_translations( 'devenzi-reviews-library', 'devenzi-reviews', DEVENZI_REVIEWS_DIR . 'languages' );
		wp_set_script_translations( 'devenzi-reviews-admin', 'devenzi-reviews', DEVENZI_REVIEWS_DIR . 'languages' );
		wp_add_inline_script(
			'devenzi-reviews-admin',
			'window.devenziReviewsAdmin = ' . wp_json_encode(
				array(
					'settings' => Devenzi_Reviews_Settings::data(),
					'locale'   => str_replace( '_', '-', get_user_locale() ),
					'studio'   => Devenzi_Reviews_Studio::url(),
					'langs'    => Devenzi_Reviews_Widgets::languages(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * An icon.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	private static function ic( $name ) {
		$p = array(
			'star'     => '<path d="M12 2.6l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.4 6.1 20.7l1.3-6.6L2.5 9.5l6.6-.8z"/>',
			'plus'     => '<path d="M12 5v14M5 12h14"/>',
			'home'     => '<path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>',
			'gear'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
			'store'    => '<path d="M4 10v9a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-9"/><path d="M3 10l2-6h14l2 6"/><path d="M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M10 20v-5h4v5"/>',
			'brush'    => '<path d="M14 4l6 6-8.5 8.5a3 3 0 0 1-2.1.9H6v-3.4a3 3 0 0 1 .9-2.1z"/><path d="M12 6l6 6"/>',
			'code'     => '<path d="M8 7l-5 5 5 5M16 7l5 5-5 5"/>',
			'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
			'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'key'      => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3M15 8l2 2"/>',
			'refresh'  => '<path d="M20 11a8 8 0 0 0-14.6-4.5L4 8"/><path d="M4 4v4h4"/><path d="M4 13a8 8 0 0 0 14.6 4.5L20 16"/><path d="M20 20v-4h-4"/>',
			'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
			'page'     => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/>',
			'pen'      => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M14 6l4 4"/>',
			'out'      => '<path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
			'bolt'     => '<path d="M13 3L5 13h6l-1 8 8-10h-6z"/>',
			'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
			'box'      => '<path d="M4 8l8-4 8 4v8l-8 4-8-4z"/><path d="M4 8l8 4 8-4M12 12v8"/>',
			'layout'   => '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
			'help'     => '<circle cx="12" cy="12" r="8.5"/><path d="M9.6 9.3a2.5 2.5 0 0 1 4.8.9c0 1.7-2.4 2.1-2.4 3.6M12 16.8h.01"/>',
			'clock'    => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
			'globe'    => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.6 3.5 5.5 3.5 8.5s-1 5.9-3.5 8.5c-2.5-2.6-3.5-5.5-3.5-8.5s1-5.9 3.5-8.5z"/>',
			'alert'    => '<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17h.01"/>',
			'info'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8h.01"/>',
			'right'    => '<path d="M9 5l7 7-7 7"/>',
			'download' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
			'upload'   => '<path d="M12 16V5M7 10l5-5 5 5M5 20h14"/>',
			'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-3.5 4.5-5 8-5s6.5 1.5 8 5"/>',
			'book'     => '<path d="M5 4h10a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3z"/><path d="M5 17a3 3 0 0 1 3-3h10"/>',
			'chat'     => '<path d="M5 5h14v10H9l-4 4z"/>',
			'search'   => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>',
		);
		return '<svg class="dz-i" viewBox="0 0 24 24" aria-hidden="true">' . ( $p[ $name ] ?? '' ) . '</svg>';
	}

	/**
	 * The page.
	 */
	public static function render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the tab.
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$tab     = in_array( $tab, array( 'reviews', 'settings', 'help' ), true ) ? $tab : 'overview';
		$allowed = self::kses();
		$tabs    = self::tabs( $tab, $allowed );
		$new     = '<a class="dz-btn dza-new" href="' . esc_url( Devenzi_Reviews_Studio::url() ) . '">' . self::ic( 'plus' ) . esc_html__( 'New widget', 'devenzi-reviews' ) . '</a>';
		?>
<div class="dz-ui dza">
	<div class="dza-sticky-wrap"><div class="dza-sticky" inert>
		<span class="dza-tile"><?php echo wp_kses( self::ic( 'star' ), $allowed ); ?></span>
		<strong><?php esc_html_e( 'Devenzi Reviews', 'devenzi-reviews' ); ?></strong>
		<nav class="dza-tabs" aria-label="<?php esc_attr_e( 'Sections', 'devenzi-reviews' ); ?>"><?php echo wp_kses( $tabs, $allowed ); ?></nav>
		<?php echo wp_kses( $new, $allowed ); ?>
	</div></div>
	<div class="dza-top">
		<span class="dza-tile"><?php echo wp_kses( self::ic( 'star' ), $allowed ); ?></span>
		<div class="dza-title"><h1><?php esc_html_e( 'Devenzi Reviews', 'devenzi-reviews' ); ?></h1><p><?php esc_html_e( 'Your Google reviews on your website', 'devenzi-reviews' ); ?></p></div>
		<?php echo wp_kses( $new, $allowed ); ?>
	</div>
	<nav class="dza-tabs dza-tabs--main" aria-label="<?php esc_attr_e( 'Sections', 'devenzi-reviews' ); ?>"><?php echo wp_kses( $tabs, $allowed ); ?></nav>
		<?php
		if ( 'settings' === $tab ) {
			self::settings( $allowed );
		} elseif ( 'help' === $tab ) {
			self::help( $allowed );
		} elseif ( 'reviews' === $tab ) {
			self::reviews( $allowed );
		} else {
			self::overview( $allowed );
		}
		?>
	<div class="dz-toast" id="dza-toast" role="status"></div>
</div>
		<?php
	}

	/**
	 * The tabs in their fixed groups: own work │ settings │ help.
	 *
	 * @param string $tab     Current tab.
	 * @param array  $allowed Allowed tags.
	 * @return string
	 */
	private static function tabs( $tab, $allowed ) {
		$one = function ( $id, $icon, $label ) use ( $tab ) {
			return '<a href="' . esc_url( self::url( 'overview' === $id ? '' : $id ) ) . '" class="' . ( $tab === $id ? 'is-on' : '' ) . '"' . ( $tab === $id ? ' aria-current="page"' : '' ) . '>' . self::ic( $icon ) . esc_html( $label ) . '</a>';
		};
		return $one( 'overview', 'home', __( 'Overview', 'devenzi-reviews' ) )
			. $one( 'reviews', 'chat', __( 'All reviews', 'devenzi-reviews' ) )
			. '<span class="dza-sep" aria-hidden="true"></span>'
			. $one( 'settings', 'gear', __( 'Settings', 'devenzi-reviews' ) )
			. '<span class="dza-sep" aria-hidden="true"></span>'
			. $one( 'help', 'help', __( 'Help', 'devenzi-reviews' ) );
	}

	/**
	 * Facts about all widgets for the numbers and "Needs attention" – from what is stored, never a call to Google.
	 *
	 * @param array $widgets Widgets.
	 * @return array
	 */
	private static function facts( $widgets ) {
		$f = array(
			'pages'   => array(),
			'unused'  => array(),
			'samples' => array(),
			'google'  => 0,
			'fetches' => 0,
			'now'     => 0,
			'counted' => array(),
			'last'    => 0,
			'partial' => array(),
		);
		foreach ( $widgets as $w ) {
			$c    = $w['config'];
			$used = Devenzi_Reviews_Widgets::used_on( $w['id'], 50 );
			foreach ( $used as $p ) {
				$f['pages'][ $p->ID ] = true;
			}
			if ( ! $used ) {
				$f['unused'][] = $w;
			}
			if ( 'demo' === $c['source'] ) {
				$f['samples'][] = $w;
				continue;
			}
			++$f['google'];
			// Widgets showing the same place in the same languages share one fetch.
			$same = $c['source'] . '|' . $c['place'] . '|' . implode( ',', self::sorted( $c['langs'] ) );
			if ( ! isset( $f['counted'][ $same ] ) ) {
				$f['counted'][ $same ] = true;
				$f['fetches']         += Devenzi_Reviews_Store::monthly( $c['source'], $c['place'], $c['langs'] );
				$f['now']             += count( $c['langs'] );
			}
			$kept          = get_option( Devenzi_Reviews_Store::PREFIX . md5( $c['source'] . '|' . $c['place'] . '|' . implode( ',', self::sorted( $c['langs'] ) ) ) );
			if ( is_array( $kept ) ) {
				$f['last'] = max( $f['last'], (int) ( $kept['fetched'] ?? 0 ) );
				if ( ! empty( $kept['partial'] ) ) {
					$f['partial'][] = $w;
				}
			}
		}
		return $f;
	}

	/**
	 * Four numbers, each with a line that explains it and a way to where it is broken down.
	 *
	 * @param array $widgets Widgets.
	 * @param array $f       Facts.
	 * @param array $allowed Allowed tags.
	 */
	private static function numbers( $widgets, $f, $allowed ) {
		$live  = 'live' === Devenzi_Reviews_Settings::storage();
		$tiles = array(
			array(
				'layout',
				number_format_i18n( count( $widgets ) ),
				_n( 'Widget', 'Widgets', count( $widgets ), 'devenzi-reviews' ),
				$f['samples']
					/* translators: %s: number of widgets */
					? sprintf( _n( '%s shows sample reviews', '%s show sample reviews', count( $f['samples'] ), 'devenzi-reviews' ), number_format_i18n( count( $f['samples'] ) ) )
					/* translators: %s: number of widgets */
					: sprintf( _n( '%s with Google reviews', '%s with Google reviews', $f['google'], 'devenzi-reviews' ), number_format_i18n( $f['google'] ) ),
				'#widgets',
			),
			array(
				'page',
				number_format_i18n( count( $f['pages'] ) ),
				_n( 'Page with reviews', 'Pages with reviews', count( $f['pages'] ), 'devenzi-reviews' ),
				$f['unused']
					/* translators: %s: number of widgets */
					? sprintf( _n( '%s widget not on any page yet', '%s widgets not on any page yet', count( $f['unused'] ), 'devenzi-reviews' ), number_format_i18n( count( $f['unused'] ) ) )
					: __( 'Every widget is placed', 'devenzi-reviews' ),
				'#widgets',
			),
			array(
				'refresh',
				$live ? '–' : number_format_i18n( $f['fetches'] ),
				__( 'Fetches a month', 'devenzi-reviews' ),
				$live
					? __( 'Live: one per page view', 'devenzi-reviews' )
					: ( $f['fetches'] <= 1000 ? __( 'Within the 1,000 free ones', 'devenzi-reviews' ) : __( 'More than the 1,000 free ones', 'devenzi-reviews' ) ),
				self::url( 'settings' ) . '#storage',
			),
			array(
				'clock',
				$f['last'] ? human_time_diff( $f['last'] ) : '–',
				__( 'Since the last update', 'devenzi-reviews' ),
				$live ? __( 'Live: reviews come with every view', 'devenzi-reviews' ) : ( $f['google']
					/* translators: %s: number of fetches */
					? sprintf( _n( 'Daily in the background · click to update now (%s fetch)', 'Daily in the background · click to update now (%s fetches)', $f['now'], 'devenzi-reviews' ), number_format_i18n( $f['now'] ) )
					: __( 'Samples need no update', 'devenzi-reviews' ) ),
				self::url( 'settings' ) . '#storage',
				! $live && $f['google'],
			),
		);
		echo '<div class="dza-stats">';
		foreach ( $tiles as $t ) {
			// The last tile updates every Google widget at once instead of leading to the settings.
			$now = ! empty( $t[5] );
			echo '<a class="dza-stat" href="' . esc_url( $t[4] ) . '"' . ( $now ? ' data-refresh-all' : '' ) . '><span class="dza-stat-ic">' . wp_kses( self::ic( $t[0] ), $allowed ) . '</span><span class="dza-stat-text"><b class="dz-num">' . esc_html( $t[1] ) . '</b><strong>' . esc_html( $t[2] ) . '</strong><small>' . esc_html( $t[3] ) . '</small></span></a>';
		}
		echo '</div>';
	}

	/**
	 * "Recently edited" and "Needs attention" side by side.
	 *
	 * @param array $widgets Widgets.
	 * @param array $f       Facts.
	 * @param array $allowed Allowed tags.
	 */
	private static function cards( $widgets, $f, $allowed ) {
		$layouts = array(
			'carousel' => __( 'Carousel', 'devenzi-reviews' ),
			'grid'     => __( 'Grid', 'devenzi-reviews' ),
			'list'     => __( 'List', 'devenzi-reviews' ),
			'badge'    => __( 'Badge', 'devenzi-reviews' ),
		);
		$skins   = Devenzi_Reviews_Widgets::skins();
		$attn    = array();
		if ( '' === Devenzi_Reviews_Settings::key() && current_user_can( 'manage_options' ) ) {
			$attn[] = array( 'warn', 'key', __( 'Google is not connected yet – the widgets can only show samples.', 'devenzi-reviews' ), __( 'Connect', 'devenzi-reviews' ), self::url( 'settings' ) . '#google' );
		}
		foreach ( array_slice( $f['samples'], 0, 2 ) as $w ) {
			/* translators: %s: widget name */
			$attn[] = array( 'warn', 'alert', sprintf( __( '"%s" shows sample reviews – visitors see the note "not real".', 'devenzi-reviews' ), $w['title'] ), __( 'Choose business', 'devenzi-reviews' ), Devenzi_Reviews_Studio::url( $w['id'] ) );
		}
		foreach ( array_slice( $f['partial'], 0, 2 ) as $w ) {
			/* translators: %s: widget name */
			$attn[] = array( 'warn', 'refresh', sprintf( __( 'Google sent no reviews for "%s" at the last update – the earlier ones stay until the next try.', 'devenzi-reviews' ), $w['title'] ), __( 'Open', 'devenzi-reviews' ), Devenzi_Reviews_Studio::url( $w['id'] ) );
		}
		foreach ( array_slice( $f['unused'], 0, 3 ) as $w ) {
			/* translators: %s: widget name */
			$attn[] = array( 'tip', 'page', sprintf( __( '"%s" is not on any page yet.', 'devenzi-reviews' ), $w['title'] ), __( 'Embed', 'devenzi-reviews' ), Devenzi_Reviews_Studio::url( $w['id'] ) );
		}
		if ( 'live' === Devenzi_Reviews_Settings::storage() && $f['google'] && current_user_can( 'manage_options' ) ) {
			$attn[] = array( 'tip', 'bolt', __( 'Reviews load live with every page view – past 1,000 views a month Google charges for it.', 'devenzi-reviews' ), __( 'Check', 'devenzi-reviews' ), self::url( 'settings' ) . '#storage' );
		}
		// In the EU a site usually asks before a visitor's browser talks to Google.
		if ( $f['google'] && ! Devenzi_Reviews_Settings::consent() && current_user_can( 'manage_options' ) && in_array( substr( get_locale(), 0, 2 ), array( 'de', 'fr', 'it', 'es', 'nl', 'pl', 'da', 'sv', 'cs', 'pt' ), true ) ) {
			$attn[] = array( 'tip', 'user', __( 'The authors\' pictures load from Google\'s servers right away. For the GDPR you can show the reviews after a click.', 'devenzi-reviews' ), __( 'Privacy', 'devenzi-reviews' ), self::url( 'settings' ) . '#privacy' );
		}
		$attn = array_slice( $attn, 0, 6 );
		?>
	<div class="dza-pair">
		<section class="dza-card">
			<div class="dza-card-head"><span class="dza-card-ic"><?php echo wp_kses( self::ic( 'clock' ), $allowed ); ?></span><b><?php esc_html_e( 'Recently edited', 'devenzi-reviews' ); ?></b><a class="dza-card-more" href="#widgets"><?php esc_html_e( 'All widgets', 'devenzi-reviews' ); ?></a></div>
			<ul class="dza-recent">
				<?php foreach ( array_slice( $widgets, 0, 4 ) as $w ) : ?>
				<li><a href="<?php echo esc_url( Devenzi_Reviews_Studio::url( $w['id'] ) ); ?>">
					<span class="dza-recent-ic dza-recent-ic--<?php echo esc_attr( $w['config']['skin'] ); ?>"><?php echo wp_kses( self::ic( 'badge' === $w['config']['layout'] ? 'star' : 'layout' ), $allowed ); ?></span>
					<span class="dza-recent-text"><strong><?php echo esc_html( '' !== $w['title'] ? $w['title'] : __( '(no name)', 'devenzi-reviews' ) ); ?></strong>
					<span><?php echo esc_html( $layouts[ $w['config']['layout'] ] . ' · ' . ( $skins[ $w['config']['skin'] ] ?? '' ) . ' · ' . $w['config']['place_name'] ); ?></span></span>
					<span class="dza-recent-when"><?php echo esc_html( sprintf( /* translators: %s: time span */ __( '%s ago', 'devenzi-reviews' ), human_time_diff( (int) $w['modified'] ) ) ); ?></span>
					<?php echo wp_kses( self::ic( 'right' ), $allowed ); ?>
				</a></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="dza-card">
			<div class="dza-card-head"><span class="dza-card-ic"><?php echo wp_kses( self::ic( 'alert' ), $allowed ); ?></span><b><?php esc_html_e( 'Needs attention', 'devenzi-reviews' ); ?></b></div>
			<?php if ( $attn ) : ?>
			<ul class="dza-attn">
				<?php foreach ( $attn as $a ) : ?>
				<li class="is-<?php echo esc_attr( $a[0] ); ?>"><span class="dza-attn-ic"><?php echo wp_kses( self::ic( $a[1] ), $allowed ); ?></span><span><?php echo esc_html( $a[2] ); ?></span><a class="dz-btn dz-btn--s" href="<?php echo esc_url( $a[4] ); ?>"><?php echo esc_html( $a[3] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<?php else : ?>
			<p class="dza-attn-ok"><span class="dza-attn-ic"><?php echo wp_kses( self::ic( 'check' ), $allowed ); ?></span><?php esc_html_e( 'All good – every widget shows Google reviews and is on a page.', 'devenzi-reviews' ); ?></p>
			<?php endif; ?>
		</section>
	</div>
		<?php
	}

	/**
	 * All reviews loaded now, with search and filters; hide single reviews per widget. Drawn by library.js.
	 *
	 * @param array $allowed Allowed tags.
	 */
	private static function reviews( $allowed ) {
		?>
	<section class="dza-card dza-lib" id="dza-lib">
		<div class="dza-card-head">
			<span class="dza-card-ic"><?php echo wp_kses( self::ic( 'chat' ), $allowed ); ?></span>
			<div><b><?php esc_html_e( 'All reviews', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Everything your widgets show now – hide single reviews per widget', 'devenzi-reviews' ); ?></small></div>
			<span class="dz-pill dz-num" id="dza-lib-count"></span>
		</div>
		<div class="dza-lib-tools">
			<div class="dz-field dza-lib-search"><?php echo wp_kses( self::ic( 'search' ), $allowed ); ?><input class="dz-input" id="dza-lib-q" type="search" placeholder="<?php esc_attr_e( 'Search the reviews, e.g. coffee', 'devenzi-reviews' ); ?>" aria-label="<?php esc_attr_e( 'Search the reviews', 'devenzi-reviews' ); ?>"></div>
			<div class="dza-lib-filters" id="dza-lib-filters"></div>
		</div>
		<div class="dza-lib-list" id="dza-lib-list" aria-live="polite">
			<div class="dz-shimmer" style="height:96px"></div><div class="dz-shimmer" style="height:96px"></div><div class="dz-shimmer" style="height:96px"></div>
		</div>
		<p class="dza-lib-why"><?php echo wp_kses( self::ic( 'info' ), $allowed ); ?><?php esc_html_e( 'Only the id of a hidden review is kept, never its text. A widget with hidden reviews says so to visitors ("Selected by the site owner") – Google and consumer law ask for it.', 'devenzi-reviews' ); ?></p>
	</section>
		<?php
	}

	/**
	 * Help: first steps, frequent questions, where to ask.
	 *
	 * @param array $allowed Allowed tags.
	 */
	private static function help( $allowed ) {
		$faq = array(
			array( __( 'Why does Google send only five reviews?', 'devenzi-reviews' ), __( 'The Places API returns at most five reviews per request, chosen by Google as the most relevant. Each extra language in the studio brings up to five other reviews written in that language.', 'devenzi-reviews' ) ),
			array( __( 'What does it cost?', 'devenzi-reviews' ), __( 'The plugin is free. Google bills your own key: the first 1,000 requests with reviews each month are free. Updated once a day, a widget needs about 30 requests a month per language; a language with fewer than 3 reviews is asked once a week, about 4 a month.', 'devenzi-reviews' ) ),
			array( __( 'Are the reviews stored?', 'devenzi-reviews' ), __( 'By default only the latest answer from Google, for one day, replaced at the next update. Google\'s terms allow keeping only the place id – choose "Live with every page view" under Settings to keep nothing.', 'devenzi-reviews' ) ),
			array( __( 'Can a widget look different in one place?', 'devenzi-reviews' ), __( 'Yes. The block has "Layout here", the shortcode takes layout="carousel|grid|list|badge".', 'devenzi-reviews' ) ),
			array( __( 'My business is not found.', 'devenzi-reviews' ), __( 'Search for the name together with the town as it is written on Google Maps, or paste the place id (it starts with ChIJ).', 'devenzi-reviews' ) ),
			array( __( 'Google sends no reviews.', 'devenzi-reviews' ), __( 'Now and then Google answers without reviews. The plugin then keeps the last good answer and tries again after 5, 15 and 30 minutes. If it stays empty, check that the business has reviews in the chosen languages.', 'devenzi-reviews' ) ),
		);
		?>
	<div class="dza-help">
		<section class="dza-card">
			<div class="dza-card-head"><span class="dza-card-ic"><?php echo wp_kses( self::ic( 'book' ), $allowed ); ?></span><div><b><?php esc_html_e( 'First steps', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'From zero to reviews on your page', 'devenzi-reviews' ); ?></small></div></div>
			<ol class="dza-guide dza-guide--help">
				<li class="dza-guide-step"><span class="dza-step-ic"><?php echo wp_kses( self::ic( 'key' ), $allowed ); ?><i>1</i></span><div><b><?php esc_html_e( 'Connect Google', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Create your own API key – the settings walk you through it.', 'devenzi-reviews' ); ?></small><a href="<?php echo esc_url( self::url( 'settings' ) . '#google' ); ?>"><?php esc_html_e( 'Open the settings', 'devenzi-reviews' ); ?></a></div></li>
				<li class="dza-guide-step"><span class="dza-step-ic"><?php echo wp_kses( self::ic( 'store' ), $allowed ); ?><i>2</i></span><div><b><?php esc_html_e( 'Find your business', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'In the studio, by name and town.', 'devenzi-reviews' ); ?></small><a href="<?php echo esc_url( Devenzi_Reviews_Studio::url() ); ?>"><?php esc_html_e( 'Open the studio', 'devenzi-reviews' ); ?></a></div></li>
				<li class="dza-guide-step"><span class="dza-step-ic"><?php echo wp_kses( self::ic( 'brush' ), $allowed ); ?><i>3</i></span><div><b><?php esc_html_e( 'Choose the look', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Layout, style and your colour – click right on the preview to change a part.', 'devenzi-reviews' ); ?></small></div></li>
				<li class="dza-guide-step"><span class="dza-step-ic"><?php echo wp_kses( self::ic( 'code' ), $allowed ); ?><i>4</i></span><div><b><?php esc_html_e( 'Put it on a page', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Block "Devenzi Reviews" or the shortcode from "Embed".', 'devenzi-reviews' ); ?></small></div></li>
			</ol>
		</section>
		<section class="dza-card">
			<div class="dza-card-head"><span class="dza-card-ic"><?php echo wp_kses( self::ic( 'help' ), $allowed ); ?></span><div><b><?php esc_html_e( 'Frequent questions', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Click a question to open it', 'devenzi-reviews' ); ?></small></div></div>
			<div class="dza-faq">
				<?php foreach ( $faq as $q ) : ?>
				<details><summary><?php echo esc_html( $q[0] ); ?></summary><p><?php echo esc_html( $q[1] ); ?></p></details>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="dza-card">
			<div class="dza-card-head"><span class="dza-card-ic"><?php echo wp_kses( self::ic( 'chat' ), $allowed ); ?></span><div><b><?php esc_html_e( 'Still stuck?', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'We answer in the support forum', 'devenzi-reviews' ); ?></small></div></div>
			<p class="dza-help-text"><?php esc_html_e( 'Tell us what you tried and what you see – a screenshot helps. Never post your API key.', 'devenzi-reviews' ); ?></p>
			<a class="dz-btn dz-btn--main" href="https://wordpress.org/support/plugin/devenzi-reviews/" target="_blank" rel="noopener"><?php esc_html_e( 'Open the support forum', 'devenzi-reviews' ); ?><?php echo wp_kses( self::ic( 'out' ), $allowed ); ?></a>
		</section>
	</div>
		<?php
	}

	/**
	 * Tags the page prints (icons and the widget preview).
	 *
	 * @return array
	 */
	private static function kses() {
		return Devenzi_Reviews_Render::allowed();
	}

	/**
	 * The overview: welcome, then the widgets.
	 *
	 * @param array $allowed Allowed tags.
	 */
	private static function overview( $allowed ) {
		$widgets = Devenzi_Reviews_Widgets::all();
		$demo    = ( new Devenzi_Reviews_Source_Demo() )->fetch( 'demo-cafe', array( Devenzi_Reviews_Widgets::site_lang() ) );
		$art     = Devenzi_Reviews_Widgets::sanitize(
			array(
				'layout' => 'grid',
				'count'  => 2,
				'text'   => 'short',
				'head'   => false,
				'date'   => false,
			)
		);
		$badge   = Devenzi_Reviews_Widgets::sanitize( array( 'layout' => 'badge' ) );
		$demo['place']['source'] = 'art';
		$steps   = array(
			array( 'store', __( 'Find your business', 'devenzi-reviews' ), __( 'Search it on Google, or start with samples', 'devenzi-reviews' ) ),
			array( 'brush', __( 'Choose the look', 'devenzi-reviews' ), __( 'Carousel, grid, list or badge – in your colours', 'devenzi-reviews' ) ),
			array( 'code', __( 'Put it on a page', 'devenzi-reviews' ), __( 'As a block or with a shortcode', 'devenzi-reviews' ) ),
		);
		?>
	<section class="dza-welcome">
		<div class="dza-welcome-text">
			<span class="dz-pill"><?php esc_html_e( 'Welcome', 'devenzi-reviews' ); ?></span>
			<h2><?php echo esc_html( $widgets ? __( 'Your next reviews widget – in three simple steps', 'devenzi-reviews' ) : __( 'Your first reviews on your website – in three simple steps', 'devenzi-reviews' ) ); ?></h2>
			<div class="dza-steps">
				<?php foreach ( $steps as $i => $s ) : ?>
				<a class="dza-step" href="<?php echo esc_url( Devenzi_Reviews_Studio::url() ); ?>">
					<span class="dza-step-ic"><?php echo wp_kses( self::ic( $s[0] ), $allowed ); ?><i><?php echo esc_html( $i + 1 ); ?></i></span>
					<b><?php echo esc_html( $s[1] ); ?></b><small><?php echo esc_html( $s[2] ); ?></small>
				</a>
				<?php endforeach; ?>
			</div>
			<a class="dz-btn dz-btn--main" href="<?php echo esc_url( Devenzi_Reviews_Studio::url() ); ?>"><?php esc_html_e( "Let's go", 'devenzi-reviews' ); ?><?php echo wp_kses( self::ic( 'arrow' ), $allowed ); ?></a>
			<ul class="dza-pros">
				<li><?php echo wp_kses( self::ic( 'check' ), $allowed ); ?><?php esc_html_e( 'Free without a catch – no limit on widgets, no branding', 'devenzi-reviews' ); ?></li>
				<li><?php echo wp_kses( self::ic( 'check' ), $allowed ); ?><?php esc_html_e( 'Shows what Google asks for – author, source, translations', 'devenzi-reviews' ); ?></li>
				<li><?php echo wp_kses( self::ic( 'check' ), $allowed ); ?><?php esc_html_e( 'Fits your site – it takes the width of its column', 'devenzi-reviews' ); ?></li>
			</ul>
		</div>
		<div class="dza-welcome-art" aria-hidden="true" inert>
			<div class="dza-art-cards"><?php echo wp_kses( Devenzi_Reviews_Render::html( $art, $demo ), $allowed ); ?></div>
			<div class="dza-art-badge"><?php echo wp_kses( Devenzi_Reviews_Render::html( $badge, $demo ), $allowed ); ?></div>
		</div>
	</section>
		<?php
		if ( $widgets ) {
			$facts = self::facts( $widgets );
			self::numbers( $widgets, $facts, $allowed );
			self::cards( $widgets, $facts, $allowed );
		}
		?>
		<?php if ( $widgets ) : ?>
	<section class="dza-card" id="widgets">
		<div class="dza-card-head"><span class="dza-card-ic"><?php echo wp_kses( self::ic( 'layout' ), $allowed ); ?></span><b><?php esc_html_e( 'Your widgets', 'devenzi-reviews' ); ?></b><span class="dz-pill dz-num"><?php echo esc_html( number_format_i18n( count( $widgets ) ) ); ?></span></div>
		<div class="dza-widgets">
			<?php
			foreach ( $widgets as $w ) {
				self::widget_card( $w, $allowed );
			}
			?>
		</div>
	</section>
		<?php self::collect( $widgets, $allowed ); ?>
		<?php endif; ?>
		<?php
	}

	/**
	 * "Get more reviews": for each Google business the link that opens Google's "write a review" form, as a link to
	 * copy and as a QR code to print (counter, receipt, invoice). The link is made from the place id – no fetch.
	 *
	 * @param array $widgets Widgets.
	 * @param array $allowed Allowed tags.
	 */
	private static function collect( $widgets, $allowed ) {
		$places = array();
		foreach ( $widgets as $w ) {
			$c = $w['config'];
			if ( 'places' === $c['source'] && '' !== $c['place'] ) {
				$places[ $c['place'] ] = $c['place_name'];
			}
		}
		if ( ! $places ) {
			return;
		}
		?>
	<section class="dza-card" id="collect">
		<div class="dza-card-head"><span class="dza-card-ic"><?php echo wp_kses( self::ic( 'star' ), $allowed ); ?></span><div><b><?php esc_html_e( 'Get more reviews', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'The link opens Google\'s form to write a review – for emails, receipts and the counter', 'devenzi-reviews' ); ?></small></div></div>
		<div class="dza-collect">
			<?php foreach ( $places as $id => $name ) : ?>
				<?php $link = 'https://search.google.com/local/writereview?placeid=' . rawurlencode( $id ); ?>
			<div class="dza-collect-row" data-collect data-name="<?php echo esc_attr( $name ); ?>" data-link="<?php echo esc_url( $link ); ?>">
				<div class="dza-collect-qr" data-qr aria-hidden="true"></div>
				<div class="dza-collect-text">
					<b><?php echo esc_html( $name ); ?></b>
					<input class="dz-input" type="text" readonly value="<?php echo esc_url( $link ); ?>" aria-label="<?php esc_attr_e( 'Link to write a review', 'devenzi-reviews' ); ?>">
					<div class="dza-collect-do">
						<button type="button" class="dz-btn dz-btn--s" data-collect-copy><?php echo wp_kses( self::ic( 'check' ), $allowed ); ?><?php esc_html_e( 'Copy link', 'devenzi-reviews' ); ?></button>
						<button type="button" class="dz-btn dz-btn--s" data-collect-svg><?php echo wp_kses( self::ic( 'download' ), $allowed ); ?><?php esc_html_e( 'QR code (SVG)', 'devenzi-reviews' ); ?></button>
						<button type="button" class="dz-btn dz-btn--s" data-collect-print><?php echo wp_kses( self::ic( 'page' ), $allowed ); ?><?php esc_html_e( 'Print a card', 'devenzi-reviews' ); ?></button>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</section>
		<?php
	}

	/**
	 * One widget in the list: a real picture of it (when that costs no Google call), name, facts, edit and trash.
	 *
	 * @param array $w       Widget.
	 * @param array $allowed Allowed tags.
	 */
	private static function widget_card( $w, $allowed ) {
		$c       = $w['config'];
		$layouts = array(
			'carousel' => __( 'Carousel', 'devenzi-reviews' ),
			'grid'     => __( 'Grid', 'devenzi-reviews' ),
			'list'     => __( 'List', 'devenzi-reviews' ),
			'badge'    => __( 'Badge', 'devenzi-reviews' ),
		);
		$used    = Devenzi_Reviews_Widgets::used_on( $w['id'] );
		$mini    = '';
		// A picture only from data that is here anyway: samples, or what the daily mode keeps.
		if ( 'demo' === $c['source'] || 'daily' === Devenzi_Reviews_Settings::storage() ) {
			$data = 'demo' === $c['source'] ? Devenzi_Reviews_Store::get( $c['source'], $c['place'], $c['langs'] ) : get_option( Devenzi_Reviews_Store::PREFIX . md5( $c['source'] . '|' . $c['place'] . '|' . implode( ',', self::sorted( $c['langs'] ) ) ) );
			if ( is_array( $data ) ) {
				$mc   = array_merge(
					$c,
					array(
						'count' => 3,
						'float' => 'inline',
					)
				);
				$data['place']['source'] = 'art';
				$mini = Devenzi_Reviews_Render::html( Devenzi_Reviews_Widgets::sanitize( $mc ), $data );
			}
		}
		$edit = Devenzi_Reviews_Studio::url( $w['id'] );
		?>
		<article class="dza-widget" data-widget="<?php echo esc_attr( $w['id'] ); ?>">
			<div class="dza-widget-pic<?php echo $mini ? '' : ' is-empty'; ?>">
				<?php if ( $mini ) : ?>
				<span class="dza-widget-mini dza-widget-mini--<?php echo esc_attr( $c['layout'] ); ?>" inert><?php echo wp_kses( $mini, $allowed ); ?></span>
				<?php else : ?>
				<span class="dza-widget-motif"><?php echo wp_kses( self::ic( 'star' ), $allowed ); ?><b><?php echo esc_html( $c['place_name'] ); ?></b><small><?php esc_html_e( 'Live from Google – shown on your page', 'devenzi-reviews' ); ?></small></span>
				<?php endif; ?>
				<span class="dz-pill dza-widget-format"><?php echo esc_html( $layouts[ $c['layout'] ] ); ?></span>
				<?php // The widget has links of its own, so the link to the studio lies over it instead of around it. ?>
				<a class="dza-widget-cover" href="<?php echo esc_url( $edit ); ?>" tabindex="-1" aria-hidden="true"></a>
			</div>
			<div class="dza-widget-body">
				<a class="dza-widget-name" href="<?php echo esc_url( $edit ); ?>"><?php echo esc_html( '' !== $w['title'] ? $w['title'] : __( '(no name)', 'devenzi-reviews' ) ); ?></a>
				<div class="dza-facts">
					<span title="<?php esc_attr_e( 'Business', 'devenzi-reviews' ); ?>"><?php echo wp_kses( self::ic( 'store' ), $allowed ); ?><?php echo esc_html( $c['place_name'] ); ?><?php echo 'demo' === $c['source'] ? ' · ' . esc_html__( 'samples', 'devenzi-reviews' ) : ''; ?></span>
					<?php if ( $used ) : ?>
					<span title="<?php echo esc_attr( implode( ', ', wp_list_pluck( $used, 'post_title' ) ) ); ?>"><?php echo wp_kses( self::ic( 'page' ), $allowed ); ?><?php echo esc_html( sprintf( /* translators: %s: number of pages */ _n( 'on %s page', 'on %s pages', count( $used ), 'devenzi-reviews' ), number_format_i18n( count( $used ) ) ) ); ?></span>
					<?php else : ?>
					<span class="is-warn" title="<?php esc_attr_e( 'Not on any page yet', 'devenzi-reviews' ); ?>"><?php echo wp_kses( self::ic( 'page' ), $allowed ); ?>0</span>
					<?php endif; ?>
					<span><?php echo wp_kses( self::ic( 'pen' ), $allowed ); ?><?php echo esc_html( sprintf( /* translators: %s: time span */ __( '%s ago', 'devenzi-reviews' ), human_time_diff( (int) $w['modified'] ) ) ); ?></span>
				</div>
			</div>
			<div class="dza-widget-do">
				<a class="dz-btn dz-btn--s" href="<?php echo esc_url( $edit ); ?>"><?php echo wp_kses( self::ic( 'brush' ), $allowed ); ?><?php esc_html_e( 'Edit', 'devenzi-reviews' ); ?></a>
				<button type="button" class="dz-btn dz-btn--s dz-btn--quiet dz-btn--icon" data-trash="<?php echo esc_attr( $w['id'] ); ?>" data-name="<?php echo esc_attr( $w['title'] ); ?>" aria-label="<?php esc_attr_e( 'Delete', 'devenzi-reviews' ); ?>"><?php echo wp_kses( self::ic( 'trash' ), $allowed ); ?></button>
			</div>
		</article>
		<?php
	}

	/**
	 * Sorted copy of a list.
	 *
	 * @param array $list List.
	 * @return array
	 */
	private static function sorted( $list ) {
		sort( $list );
		return $list;
	}

	/**
	 * The settings: Google, keeping current, uninstall.
	 *
	 * @param array $allowed Allowed tags.
	 */
	private static function settings( $allowed ) {
		$has   = '' !== Devenzi_Reviews_Settings::key();
		$mode  = Devenzi_Reviews_Settings::storage();
		$steps = array(
			array(
				'box',
				__( 'Create a Google Cloud project', 'devenzi-reviews' ),
				__( 'Free; any name will do, e.g. "Website".', 'devenzi-reviews' ),
				'https://console.cloud.google.com/projectcreate',
				__( 'Open Google Cloud', 'devenzi-reviews' ),
			),
			array(
				'calendar',
				__( 'Add a billing account', 'devenzi-reviews' ),
				__( 'Google asks for it before the Places API answers. The first 1,000 fetches with reviews each month are free.', 'devenzi-reviews' ),
				'https://console.cloud.google.com/billing',
				__( 'Open billing', 'devenzi-reviews' ),
			),
			array(
				'bolt',
				__( 'Turn on "Places API (New)"', 'devenzi-reviews' ),
				__( 'One click on "Enable" – make sure it says "New".', 'devenzi-reviews' ),
				'https://console.cloud.google.com/apis/library/places.googleapis.com',
				__( 'Open the Places API', 'devenzi-reviews' ),
			),
			array(
				'key',
				__( 'Create an API key', 'devenzi-reviews' ),
				__( 'Under "API restrictions" allow only "Places API (New)". Set no website restriction: the fetches come from your server, not from the browser.', 'devenzi-reviews' ),
				'https://console.cloud.google.com/apis/credentials',
				__( 'Open credentials', 'devenzi-reviews' ),
			),
		);
		$admin = current_user_can( 'manage_options' );
		$ask   = Devenzi_Reviews_Settings::ask_delete();
		?>
	<div class="dza-settings<?php echo $admin ? '' : ' is-own'; ?>">
		<?php if ( $admin ) : ?>
		<section class="dza-card dza-card--wide" id="google">
			<div class="dza-card-head">
				<span class="dza-card-ic"><?php echo wp_kses( self::ic( 'key' ), $allowed ); ?></span>
				<div><b><?php esc_html_e( 'Connect Google', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Your own API key brings your reviews – about five minutes, once', 'devenzi-reviews' ); ?></small></div>
				<span class="dz-state <?php echo $has ? 'is-good' : 'is-warn'; ?>" id="dza-key-state"><?php echo esc_html( $has ? __( 'Connected', 'devenzi-reviews' ) : __( 'Not connected yet', 'devenzi-reviews' ) ); ?></span>
			</div>
			<ol class="dza-guide">
				<?php foreach ( $steps as $i => $s ) : ?>
				<li class="dza-guide-step">
					<span class="dza-step-ic"><?php echo wp_kses( self::ic( $s[0] ), $allowed ); ?><i><?php echo esc_html( $i + 1 ); ?></i></span>
					<div><b><?php echo esc_html( $s[1] ); ?></b><small><?php echo esc_html( $s[2] ); ?></small>
					<a href="<?php echo esc_url( $s[3] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $s[4] ); ?><?php echo wp_kses( self::ic( 'out' ), $allowed ); ?></a></div>
				</li>
				<?php endforeach; ?>
			</ol>
			<div class="dza-key">
				<label for="dza-key-input" class="dz-sub"><?php echo wp_kses( self::ic( 'key' ), $allowed ); ?><?php esc_html_e( '5. Paste the key here', 'devenzi-reviews' ); ?></label>
				<div class="dza-key-row">
					<div class="dz-field"><input class="dz-input" id="dza-key-input" type="password" autocomplete="off" spellcheck="false" placeholder="<?php echo esc_attr( $has ? sprintf( /* translators: %s: last characters of the key */ __( 'Saved: %s – paste a new one to replace it', 'devenzi-reviews' ), Devenzi_Reviews_Settings::key_hint() ) : 'AIza…' ); ?>"></div>
					<button type="button" class="dz-btn dz-btn--main" id="dza-key-save"><?php echo wp_kses( self::ic( 'check' ), $allowed ); ?><?php esc_html_e( 'Test and save', 'devenzi-reviews' ); ?></button>
				</div>
				<div id="dza-key-msg" class="dza-key-msg" role="status"></div>
				<div class="dza-key-foot">
					<small><?php esc_html_e( 'The key stays on your server. Testing it uses a free call.', 'devenzi-reviews' ); ?></small>
					<button type="button" class="dz-btn dz-btn--s dz-btn--quiet" id="dza-key-test" <?php disabled( ! $has ); ?>><?php esc_html_e( 'Test the saved key', 'devenzi-reviews' ); ?></button>
					<button type="button" class="dz-btn dz-btn--s dz-btn--quiet" id="dza-key-remove" <?php disabled( ! $has ); ?>><?php esc_html_e( 'Remove key', 'devenzi-reviews' ); ?></button>
				</div>
			</div>
		</section>

		<div class="dza-col">
		<section class="dza-card" id="storage">
			<div class="dza-card-head">
				<span class="dza-card-ic"><?php echo wp_kses( self::ic( 'refresh' ), $allowed ); ?></span>
				<div><b><?php esc_html_e( 'Keeping reviews current', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'How often your site asks Google', 'devenzi-reviews' ); ?></small></div>
			</div>
			<div class="dza-modes" role="radiogroup">
				<button type="button" class="dza-mode" role="radio" data-storage="daily" aria-checked="<?php echo 'daily' === $mode ? 'true' : 'false'; ?>">
					<span class="dza-mode-ic"><?php echo wp_kses( self::ic( 'calendar' ), $allowed ); ?></span>
					<b><?php esc_html_e( 'Once a day (recommended)', 'devenzi-reviews' ); ?></b>
					<small><?php esc_html_e( 'Fetched in the background, the latest answer kept until the next day: fast pages, about 30 fetches a month per language (a language with fewer than 3 reviews: about 4, once a week) – free.', 'devenzi-reviews' ); ?></small>
				</button>
				<button type="button" class="dza-mode" role="radio" data-storage="live" aria-checked="<?php echo 'live' === $mode ? 'true' : 'false'; ?>">
					<span class="dza-mode-ic"><?php echo wp_kses( self::ic( 'bolt' ), $allowed ); ?></span>
					<b><?php esc_html_e( 'Live with every page view (strict)', 'devenzi-reviews' ); ?></b>
					<small><?php esc_html_e( 'Exactly as Google\'s terms ask: nothing is kept. Each view of a page with reviews is a fetch – costs grow with your visitors.', 'devenzi-reviews' ); ?></small>
				</button>
			</div>
			<p class="dza-modes-note"><?php esc_html_e( 'Google\'s terms allow keeping only the place id, not the reviews. "Once a day" keeps just the latest answer and replaces it daily; "Live" is the strict choice.', 'devenzi-reviews' ); ?></p>
			<div class="dza-calc">
				<label for="dza-views" class="dz-sub"><?php esc_html_e( 'What "live" would cost you', 'devenzi-reviews' ); ?></label>
				<div class="dza-calc-row">
					<input class="dz-input dz-num" id="dza-views" type="number" min="0" step="500" value="3000" aria-describedby="dza-calc-out">
					<span><?php esc_html_e( 'views a month of pages with reviews', 'devenzi-reviews' ); ?></span>
				</div>
				<p class="dza-calc-out" id="dza-calc-out"></p>
			</div>
		</section>

		<section class="dza-card" id="privacy">
			<div class="dza-card-head">
				<span class="dza-card-ic"><?php echo wp_kses( self::ic( 'user' ), $allowed ); ?></span>
				<div><b><?php esc_html_e( 'Privacy', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'The authors\' pictures come from Google\'s servers', 'devenzi-reviews' ); ?></small></div>
			</div>
			<div class="dz-opts">
				<div class="dz-opt<?php echo Devenzi_Reviews_Settings::consent() ? ' is-on' : ''; ?>" data-opt="consent">
					<span class="dz-opt-ic"><?php echo wp_kses( self::ic( 'check' ), $allowed ); ?></span>
					<span class="dz-opt-text"><b><?php esc_html_e( 'Show the reviews after a click', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Rating, name and links show at once. The reviews with the pictures follow after a click or the consent in your cookie banner ("marketing") – until then the visitor\'s browser asks nothing from Google.', 'devenzi-reviews' ); ?></small></span>
					<button type="button" class="dz-switch" role="switch" id="dza-consent" aria-checked="<?php echo Devenzi_Reviews_Settings::consent() ? 'true' : 'false'; ?>" aria-label="<?php esc_attr_e( 'Show the reviews after a click', 'devenzi-reviews' ); ?>"></button>
				</div>
			</div>
			<p class="dza-modes-note"><?php esc_html_e( 'Google requires the pictures with every review, so they cannot be left out – only waited for. Cookie banners with the WP Consent API (e.g. Complianz) unlock the reviews by themselves; others can call devenziReviews.consent().', 'devenzi-reviews' ); ?></p>
		</section>

		<section class="dza-card">
			<div class="dza-card-head">
				<span class="dza-card-ic"><?php echo wp_kses( self::ic( 'trash' ), $allowed ); ?></span>
				<div><b><?php esc_html_e( 'When the plugin is deleted', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Your widgets stay unless you say otherwise', 'devenzi-reviews' ); ?></small></div>
			</div>
			<div class="dz-opts">
				<div class="dz-opt<?php echo Devenzi_Reviews_Settings::remove() ? ' is-on' : ''; ?>" data-opt="remove">
					<span class="dz-opt-ic"><?php echo wp_kses( self::ic( 'trash' ), $allowed ); ?></span>
					<span class="dz-opt-text"><b><?php esc_html_e( 'Delete widgets and settings too', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Including the API key. Off: everything is there again after reinstalling.', 'devenzi-reviews' ); ?></small></span>
					<button type="button" class="dz-switch" role="switch" id="dza-remove" aria-checked="<?php echo Devenzi_Reviews_Settings::remove() ? 'true' : 'false'; ?>" aria-label="<?php esc_attr_e( 'Delete widgets and settings too', 'devenzi-reviews' ); ?>"></button>
				</div>
			</div>
		</section>
		</div>
		<?php endif; ?>

		<div class="dza-col">
		<?php if ( $admin ) : ?>
		<section class="dza-card" id="move">
			<div class="dza-card-head">
				<span class="dza-card-ic"><?php echo wp_kses( self::ic( 'box' ), $allowed ); ?></span>
				<div><b><?php esc_html_e( 'Move to another website', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'All widgets and the update setting as one file – without the API key', 'devenzi-reviews' ); ?></small></div>
			</div>
			<div class="dza-move">
				<button type="button" class="dz-btn" id="dza-export"><?php echo wp_kses( self::ic( 'download' ), $allowed ); ?><?php esc_html_e( 'Save as a file', 'devenzi-reviews' ); ?></button>
				<label class="dz-btn" for="dza-import-file"><?php echo wp_kses( self::ic( 'upload' ), $allowed ); ?><?php esc_html_e( 'Read a file …', 'devenzi-reviews' ); ?></label>
				<input type="file" id="dza-import-file" accept="application/json,.json" hidden>
			</div>
			<div id="dza-import-preview" class="dza-import" hidden></div>
		</section>
		<?php endif; ?>
		<section class="dza-card" id="you">
			<div class="dza-card-head">
				<span class="dza-card-ic"><?php echo wp_kses( self::ic( 'user' ), $allowed ); ?></span>
				<div><b><?php esc_html_e( 'Your settings', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'Only for you, not for others on this site', 'devenzi-reviews' ); ?></small></div>
			</div>
			<div class="dz-opts">
				<div class="dz-opt<?php echo $ask ? ' is-on' : ''; ?>" data-opt="ask">
					<span class="dz-opt-ic"><?php echo wp_kses( self::ic( 'trash' ), $allowed ); ?></span>
					<span class="dz-opt-text"><b><?php esc_html_e( 'Ask before deleting', 'devenzi-reviews' ); ?></b><small><?php esc_html_e( 'A short question at the bin. Off: a widget goes straight to the trash, with "Undo".', 'devenzi-reviews' ); ?></small></span>
					<button type="button" class="dz-switch" role="switch" id="dza-ask" aria-checked="<?php echo $ask ? 'true' : 'false'; ?>" aria-label="<?php esc_attr_e( 'Ask before deleting', 'devenzi-reviews' ); ?>"></button>
				</div>
			</div>
		</section>
		</div>
	</div>
		<?php
	}
}
