<?php
/**
 * Plugin Name:       Devenzi Reviews Widget for Google
 * Description:       Your Google reviews on your website, beautifully: find your business, pick a look in the studio and place it with a block or a shortcode.
 * Version:           1.3.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Devenzi
 * Author URI:        https://devenzi.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       devenzi-reviews
 * Domain Path:       /languages
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

// Another copy is already running – the free and the Pro version side by side.
if ( defined( 'DEVENZI_REVIEWS_VERSION' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Devenzi Reviews is active twice (the free and the Pro version). Please deactivate one of them – your widgets stay.', 'devenzi-reviews' ) . '</p></div>';
		}
	);
	return;
}

define( 'DEVENZI_REVIEWS_VERSION', '1.3.0' );
define( 'DEVENZI_REVIEWS_FILE', __FILE__ );
define( 'DEVENZI_REVIEWS_DIR', plugin_dir_path( __FILE__ ) );
define( 'DEVENZI_REVIEWS_URL', plugin_dir_url( __FILE__ ) );

require_once DEVENZI_REVIEWS_DIR . 'includes/interface-devenzi-reviews-source.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/sources/class-devenzi-reviews-source-demo.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/sources/class-devenzi-reviews-source-places.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/class-devenzi-reviews-sources.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/class-devenzi-reviews-settings.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/class-devenzi-reviews-store.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/class-devenzi-reviews-widgets.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/class-devenzi-reviews-render.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/class-devenzi-reviews-rest.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/class-devenzi-reviews-studio.php';
require_once DEVENZI_REVIEWS_DIR . 'includes/class-devenzi-reviews-admin.php';

Devenzi_Reviews_Store::init();
Devenzi_Reviews_Widgets::init();
Devenzi_Reviews_Render::init();
Devenzi_Reviews_Rest::init();
Devenzi_Reviews_Studio::init();
Devenzi_Reviews_Admin::init();

register_deactivation_hook( __FILE__, array( 'Devenzi_Reviews_Store', 'deactivate' ) );
