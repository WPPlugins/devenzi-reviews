<?php
/**
 * What deleting the plugin removes: always the kept reviews and scheduled jobs; widgets, key and settings only when
 * "Delete widgets and settings too" is on. Nothing happens while the other edition (free/Pro) is still installed.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cleans up one site.
 */
function devenzi_reviews_cleanup_site() {
	foreach ( array_keys( (array) get_option( 'devenzi_reviews_cache_index', array() ) ) as $key ) {
		delete_option( 'devenzi_reviews_cache_' . $key );
	}
	delete_option( 'devenzi_reviews_cache_index' );
	wp_clear_scheduled_hook( 'devenzi_reviews_daily' );
	wp_unschedule_hook( 'devenzi_reviews_retry' );
	if ( ! get_option( 'devenzi_reviews_remove' ) ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'      => 'devenzi_reviews',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( array( 'devenzi_reviews_google_key', 'devenzi_reviews_storage', 'devenzi_reviews_remove', 'devenzi_reviews_consent' ) as $option ) {
		delete_option( $option );
	}
	delete_metadata( 'user', 0, 'devenzi_reviews_ask_delete', '', true );
}

/**
 * Cleans up every site of a network, or the one site.
 */
function devenzi_reviews_cleanup() {
	if ( is_multisite() ) {
		foreach ( get_sites( array( 'fields' => 'ids' ) ) as $blog ) {
			switch_to_blog( $blog );
			devenzi_reviews_cleanup_site();
			restore_current_blog();
		}
		return;
	}
	devenzi_reviews_cleanup_site();
}
