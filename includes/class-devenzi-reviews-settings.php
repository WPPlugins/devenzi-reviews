<?php
/**
 * Settings of the site: the Google API key, how reviews are kept up to date, what happens on uninstall.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site settings.
 */
class Devenzi_Reviews_Settings {

	const KEY     = 'devenzi_reviews_google_key';
	const STORAGE = 'devenzi_reviews_storage';
	const REMOVE  = 'devenzi_reviews_remove';
	const CONSENT = 'devenzi_reviews_consent';

	/**
	 * How reviews stay current (decided by Marius on 24.11.2026, see docs/konzept.md):
	 * - "daily" (default): asked once a day in the background; only the last good answer is kept and replaced the
	 *   next day – no growing collection of old reviews.
	 * - "live":  the strict choice – asked at Google for every page view, nothing kept (costs grow with visitors).
	 */
	const DEFAULT_STORAGE = 'daily';

	/**
	 * The saved API key ('' when none).
	 *
	 * @return string
	 */
	public static function key() {
		return trim( (string) get_option( self::KEY, '' ) );
	}

	/**
	 * The key for people: only its last four characters.
	 *
	 * @return string
	 */
	public static function key_hint() {
		$key = self::key();
		return '' === $key ? '' : '•••• ' . substr( $key, -4 );
	}

	/**
	 * Something visibly wrong with a key before Google sees it, as a sentence ('' = looks fine).
	 * Security software on some computers wraps copied secrets (e.g. "?SIEGE|…!EGEIS?") – that is caught here.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function key_problem( $key ) {
		$key = trim( (string) $key );
		if ( '' === $key ) {
			return '';
		}
		if ( preg_match( '/^\?[A-Z]+\||SIEGE|EGEIS/i', $key ) ) {
			return __( 'The key was changed on the way – probably by security software on this computer. Copy it again, e.g. on another device.', 'devenzi-reviews' );
		}
		if ( preg_match( '/\s/', $key ) ) {
			return __( 'The key contains spaces. Copy it again without them.', 'devenzi-reviews' );
		}
		if ( 0 !== strpos( $key, 'AIza' ) || 39 !== strlen( $key ) ) {
			return __( 'Google API keys start with "AIza" and have 39 characters. This one looks different – was it copied completely?', 'devenzi-reviews' );
		}
		return '';
	}

	/**
	 * Saves the key (or removes it with '').
	 *
	 * @param string $key Key.
	 */
	public static function set_key( $key ) {
		$key = trim( sanitize_text_field( (string) $key ) );
		if ( '' === $key ) {
			delete_option( self::KEY );
			return;
		}
		update_option( self::KEY, $key, false );
	}

	/**
	 * How reviews are kept current: "live" or "daily".
	 *
	 * @return string
	 */
	public static function storage() {
		$mode = (string) get_option( self::STORAGE, self::DEFAULT_STORAGE );
		return in_array( $mode, array( 'live', 'daily' ), true ) ? $mode : self::DEFAULT_STORAGE;
	}

	/**
	 * Whether the mode was chosen on this site or is still the default.
	 *
	 * @return bool
	 */
	public static function storage_chosen() {
		return false !== get_option( self::STORAGE, false );
	}

	/**
	 * Sets the mode. Going live drops what was kept, so nothing stays behind.
	 *
	 * @param string $mode live|daily.
	 */
	public static function set_storage( $mode ) {
		$mode = in_array( $mode, array( 'live', 'daily' ), true ) ? $mode : self::DEFAULT_STORAGE;
		update_option( self::STORAGE, $mode, false );
		if ( 'live' === $mode ) {
			Devenzi_Reviews_Store::forget_all();
		}
	}

	/**
	 * Two clicks for privacy: the reviews with the authors' pictures (loaded from Google's servers, which then see the
	 * visitor's IP address) appear only after a click or the cookie banner's consent. Rating, name and the links stay.
	 *
	 * @return bool
	 */
	public static function consent() {
		return (bool) get_option( self::CONSENT, false );
	}

	/**
	 * Whether uninstalling deletes the widgets.
	 *
	 * @return bool
	 */
	public static function remove() {
		return (bool) get_option( self::REMOVE, false );
	}

	/**
	 * Whether the current user wants to be asked before a widget goes to the trash (default: yes).
	 *
	 * @return bool
	 */
	public static function ask_delete() {
		return '0' !== (string) get_user_meta( get_current_user_id(), 'devenzi_reviews_ask_delete', true );
	}

	/**
	 * Saves that choice for the current user.
	 *
	 * @param bool $ask Ask.
	 */
	public static function set_ask_delete( $ask ) {
		update_user_meta( get_current_user_id(), 'devenzi_reviews_ask_delete', $ask ? '1' : '0' );
	}

	/**
	 * Everything the studio and the settings page need.
	 *
	 * @return array
	 */
	public static function data() {
		return array(
			'hasKey'        => '' !== self::key(),
			'keyHint'       => self::key_hint(),
			'storage'       => self::storage(),
			'storageChosen' => self::storage_chosen(),
			'remove'        => self::remove(),
			'consent'       => self::consent(),
			'canManage'     => current_user_can( 'manage_options' ),
			'askDelete'     => self::ask_delete(),
		);
	}
}
