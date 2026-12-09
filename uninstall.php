<?php
/**
 * Deleting the free version. (Pro cleans up through Freemius' "after_uninstall".)
 *
 * @package DevenziReviews
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The other edition is still there: it keeps using the widgets.
foreach ( array_keys( get_plugins() ) as $devenzi_reviews_file ) {
	if ( 0 === strpos( $devenzi_reviews_file, 'devenzi-reviews' ) && WP_UNINSTALL_PLUGIN !== $devenzi_reviews_file ) {
		return;
	}
}
require_once __DIR__ . '/includes/cleanup.php';
devenzi_reviews_cleanup();
