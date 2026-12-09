<?php
/**
 * The studio: a full-screen page of its own (no admin menu, no admin CSS). The preview on the left is the real
 * widget, the settings sit on the right. Opened from the overview, "New widget" and the block.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Studio page.
 */
class Devenzi_Reviews_Studio {

	const PAGE = 'devenzi-reviews-studio';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_render' ) );
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	/**
	 * URL of the studio (0 = new widget).
	 *
	 * @param int $id Widget id.
	 * @return string
	 */
	public static function url( $id = 0 ) {
		return add_query_arg( array_filter( array( 'page' => self::PAGE, 'widget' => (int) $id ) ), admin_url( 'admin.php' ) );
	}

	/**
	 * Hidden admin page, so WordPress lets editors open it.
	 */
	public static function menu() {
		add_submenu_page( 'options.php', __( 'Reviews studio', 'devenzi-reviews' ), __( 'Reviews studio', 'devenzi-reviews' ), 'edit_pages', self::PAGE, '__return_null' );
	}

	/**
	 * Assets.
	 */
	public static function register() {
		wp_register_style( 'devenzi-reviews-ui', DEVENZI_REVIEWS_URL . 'assets/css/ui.css', array(), DEVENZI_REVIEWS_VERSION );
		wp_register_style( 'devenzi-reviews-studio', DEVENZI_REVIEWS_URL . 'assets/css/studio.css', array( 'devenzi-reviews-ui', 'devenzi-reviews' ), DEVENZI_REVIEWS_VERSION );
		wp_register_script( 'devenzi-reviews-studio', DEVENZI_REVIEWS_URL . 'assets/js/studio.js', array( 'wp-api-fetch', 'wp-i18n', 'devenzi-reviews' ), DEVENZI_REVIEWS_VERSION, true );
		wp_set_script_translations( 'devenzi-reviews-studio', 'devenzi-reviews', DEVENZI_REVIEWS_DIR . 'languages' );
	}

	/**
	 * Everything the studio script needs.
	 *
	 * @param int $id Widget id.
	 * @return array
	 */
	private static function data( $id ) {
		$post   = $id ? get_post( $id ) : null;
		$config = $id ? Devenzi_Reviews_Widgets::get( $id ) : Devenzi_Reviews_Widgets::defaults();
		return array(
			'id'        => $id,
			'title'     => $post ? $post->post_title : __( 'Reviews', 'devenzi-reviews' ),
			'config'    => $config,
			'defaults'  => Devenzi_Reviews_Widgets::defaults(),
			'settings'  => Devenzi_Reviews_Settings::data(),
			'languages' => Devenzi_Reviews_Widgets::languages(),
			'skins'     => Devenzi_Reviews_Widgets::skins(),
			'siteLang'  => Devenzi_Reviews_Widgets::site_lang(),
			'probe'     => Devenzi_Reviews_Widgets::probe_langs(),
			'rare'      => Devenzi_Reviews_Store::RARE,
			'perMonth'  => array( Devenzi_Reviews_Store::DAILY_FETCHES, Devenzi_Reviews_Store::WEEKLY_FETCHES ),
			'back'      => Devenzi_Reviews_Admin::url(),
			'setup'     => Devenzi_Reviews_Admin::url( 'settings' ) . '#google',
			'privacy'   => Devenzi_Reviews_Admin::url( 'settings' ) . '#privacy',
			'studio'    => self::url(),
			'locale'    => str_replace( '_', '-', get_user_locale() ),
		);
	}

	/**
	 * Theme fonts and colour presets, so "the site's look" in the preview is the site's.
	 */
	private static function site_head() {
		if ( function_exists( 'wp_print_font_faces' ) ) {
			wp_print_font_faces();
		}
		if ( function_exists( 'wp_get_global_stylesheet' ) ) {
			wp_add_inline_style( 'devenzi-reviews-studio', wp_strip_all_tags( wp_get_global_stylesheet( array( 'variables' ) ) ) );
		}
	}

	/**
	 * The studio prints its own page, before WordPress draws the admin.
	 */
	public static function maybe_render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Opening the editor changes nothing.
		if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] || wp_doing_ajax() ) {
			return;
		}
		$id = isset( $_GET['widget'] ) ? absint( $_GET['widget'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( $id && null === Devenzi_Reviews_Widgets::get( $id ) ) {
			wp_die( esc_html__( 'This review widget does not exist.', 'devenzi-reviews' ), '', array( 'back_link' => true ) );
		}
		if ( ! current_user_can( $id ? 'edit_post' : 'edit_pages', $id ? $id : null ) ) {
			wp_die( esc_html__( 'You are not allowed to edit this widget.', 'devenzi-reviews' ), '', 403 );
		}
		send_frame_options_header();
		wp_enqueue_style( 'devenzi-reviews-studio' );
		wp_enqueue_script( 'devenzi-reviews-studio' );
		wp_add_inline_script( 'devenzi-reviews-studio', 'window.devenziReviewsStudio = ' . wp_json_encode( self::data( $id ) ) . ';', 'before' );
		$title = $id ? get_the_title( $id ) : __( 'New review widget', 'devenzi-reviews' );
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $title . ' ‹ ' . __( 'Reviews studio', 'devenzi-reviews' ) ); ?></title>
		<?php
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		self::site_head();
		wp_print_styles();
		wp_print_head_scripts();
		?>
</head>
<body class="dzr-studio-body">
<div id="dzr-studio" class="dz-ui"></div>
		<?php wp_print_footer_scripts(); ?>
</body>
</html>
		<?php
		exit;
	}
}
