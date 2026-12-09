<?php
/**
 * Between the sources and the widgets: decides whether a page view asks Google or uses what was fetched earlier.
 *
 * Two modes (Devenzi_Reviews_Settings::storage()), both built in until the decision is made:
 * - "live":  every page view asks the source; nothing about the reviews is kept (Google's terms for Places).
 *            Within one request a place is asked once, even with several widgets.
 * - "daily": the answer is kept in an option and refreshed once a day by WP-Cron. A page view never waits for
 *            Google, except for the very first time. An empty or failed answer never replaces a good one; a failure
 *            that may pass (network, limit) is tried again after 5, 15 and 30 minutes.
 *            Each language is kept as a part of its own: a language that brought fewer than 3 reviews written in it
 *            is asked only once a week – new reviews rarely come in there, and every language costs a fetch a day.
 * Sources that may be kept anyway (samples) are simply fetched.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fetching and keeping.
 */
class Devenzi_Reviews_Store {

	const INDEX  = 'devenzi_reviews_cache_index';
	const PREFIX = 'devenzi_reviews_cache_';
	const DAILY  = 'devenzi_reviews_daily';
	const RETRY  = 'devenzi_reviews_retry';

	// A language with fewer reviews written in it than this is refreshed once a week instead of every day.
	const RARE = 3;

	// Fetches a month for a language refreshed every day, and for one refreshed once a week.
	const DAILY_FETCHES  = 30;
	const WEEKLY_FETCHES = 4.3;

	/**
	 * Answers of this request.
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( self::DAILY, array( __CLASS__, 'refresh_all' ) );
		add_action( self::RETRY, array( __CLASS__, 'retry' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
	}

	/**
	 * The daily refresh runs while something is kept.
	 */
	public static function schedule() {
		$need = 'daily' === Devenzi_Reviews_Settings::storage() && get_option( self::INDEX );
		$next = wp_next_scheduled( self::DAILY );
		if ( $need && ! $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::DAILY );
		} elseif ( ! $need && $next ) {
			wp_clear_scheduled_hook( self::DAILY );
		}
	}

	/**
	 * Off with the plugin: no events left behind.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::DAILY );
		wp_unschedule_hook( self::RETRY );
	}

	/**
	 * Key of a place in a set of languages.
	 *
	 * @param string   $source Source id.
	 * @param string   $place  Place id.
	 * @param string[] $langs  Languages.
	 * @return string
	 */
	private static function key( $source, $place, $langs ) {
		sort( $langs );
		return md5( $source . '|' . $place . '|' . implode( ',', $langs ) );
	}

	/**
	 * Rating, links and reviews for a widget.
	 *
	 * @param string   $source Source id.
	 * @param string   $place  Place id.
	 * @param string[] $langs  Languages.
	 * @param bool     $fresh  Ask the source even if something is kept (the studio, when the place changes).
	 * @return array|WP_Error
	 */
	public static function get( $source, $place, $langs, $fresh = false ) {
		$src = Devenzi_Reviews_Sources::get( $source );
		if ( ! $src ) {
			return new WP_Error( 'devenzi_reviews_source', __( 'This source of reviews is not available.', 'devenzi-reviews' ) );
		}
		if ( '' === (string) $place ) {
			return new WP_Error( 'devenzi_reviews_place', __( 'No business chosen yet.', 'devenzi-reviews' ) );
		}
		$langs = array_values( array_filter( array_map( 'sanitize_key', (array) $langs ) ) );
		$key   = self::key( $source, $place, $langs );
		if ( isset( self::$memo[ $key ] ) && ! $fresh ) {
			return self::$memo[ $key ];
		}
		if ( $src->may_store() || 'live' === Devenzi_Reviews_Settings::storage() ) {
			self::$memo[ $key ] = $src->fetch( $place, $langs );
			return self::$memo[ $key ];
		}
		$kept = get_option( self::PREFIX . $key );
		if ( is_array( $kept ) && ! $fresh ) {
			// Overdue (no WP-Cron on this site): a page view starts the background job without waiting.
			if ( time() - (int) ( $kept['checked'] ?? ( $kept['fetched'] ?? 0 ) ) > DAY_IN_SECONDS + 2 * HOUR_IN_SECONDS && ! wp_doing_cron() ) {
				self::schedule();
				spawn_cron();
			}
			self::$memo[ $key ] = $kept;
			return $kept;
		}
		self::$memo[ $key ] = self::refresh( $source, $place, $langs, 0, true );
		return self::$memo[ $key ];
	}

	/**
	 * Asks the source for the languages that are due and keeps the answer – a language Google sent nothing for this
	 * time keeps its last reviews.
	 *
	 * @param string   $source Source id.
	 * @param string   $place  Place id.
	 * @param string[] $langs  Languages.
	 * @param int      $try    Retry number (0 = first).
	 * @param bool     $all    Every language now (first fetch, the studio), not only those that are due.
	 * @return array|WP_Error
	 */
	public static function refresh( $source, $place, $langs, $try = 0, $all = false ) {
		$src = Devenzi_Reviews_Sources::get( $source );
		if ( ! $src ) {
			return new WP_Error( 'devenzi_reviews_source', __( 'This source of reviews is not available.', 'devenzi-reviews' ) );
		}
		$langs = array_values( array_filter( array_map( 'sanitize_key', (array) $langs ) ) );
		$key   = self::key( $source, $place, $langs );
		$kept  = get_option( self::PREFIX . $key );
		$parts = is_array( $kept ) && isset( $kept['parts'] ) && is_array( $kept['parts'] ) ? $kept['parts'] : array();
		$error = null;
		$again = false;
		foreach ( $langs as $lang ) {
			if ( ! $all && ! empty( $parts[ $lang ] ) && ! self::due( $parts[ $lang ] ) ) {
				continue;
			}
			$answer = $src->fetch( $place, array( $lang ) );
			if ( is_wp_error( $answer ) ) {
				$error = $answer;
				$data  = $answer->get_error_data();
				$again = $again || ! empty( $data['retry'] );
				// A wrong key or a missing API answers every language the same way.
				if ( in_array( $answer->get_error_code(), array( 'devenzi_reviews_key', 'devenzi_reviews_denied', 'devenzi_reviews_place' ), true ) ) {
					break;
				}
				continue;
			}
			$part = self::part( $answer, $lang );
			// Google sent none for a language with several reviews: a hiccup (seen on 24.11.2026) – keep the last ones
			// and ask again soon. A rare language may really have dropped to none: it is taken as it is, weekly.
			if ( ! $part['reviews'] && ! empty( $parts[ $lang ]['reviews'] ) && ! self::rare( $parts[ $lang ] ) ) {
				$parts[ $lang ]['stale'] = true;
				$again                   = true;
				continue;
			}
			$parts[ $lang ] = $part;
		}
		if ( $again && $try < 3 ) {
			wp_schedule_single_event( time() + array( 5, 15, 30 )[ $try ] * MINUTE_IN_SECONDS, self::RETRY, array( $key, $try + 1 ) );
		}
		$new = self::merge( $parts, $langs );
		if ( ! $new ) {
			return is_array( $kept ) ? $kept : ( $error ? $error : new WP_Error( 'devenzi_reviews_empty', __( 'Google sent no answer.', 'devenzi-reviews' ) ) );
		}
		update_option( self::PREFIX . $key, $new, false );
		$index         = (array) get_option( self::INDEX, array() );
		$index[ $key ] = array( $source, $place, $langs );
		update_option( self::INDEX, $index, false );
		self::schedule();
		return $new;
	}

	/**
	 * Whether a kept language is to be asked again: every day, or once a week when it brought fewer than RARE reviews
	 * written in it (a little early, so the daily job never misses its day).
	 *
	 * @param array $part Kept language.
	 * @return bool
	 */
	private static function due( $part ) {
		if ( ! empty( $part['stale'] ) ) {
			return true;
		}
		$every = self::rare( $part ) ? WEEK_IN_SECONDS : DAY_IN_SECONDS;
		return time() - (int) ( $part['fetched'] ?? 0 ) >= $every - 3 * HOUR_IN_SECONDS;
	}

	/**
	 * Fewer than RARE reviews written in this language.
	 *
	 * @param array $part Kept language.
	 * @return bool
	 */
	private static function rare( $part ) {
		return (int) ( $part['n'] ?? 0 ) < self::RARE;
	}

	/**
	 * One language's answer as a part to keep, with the number of reviews written in it (not translated into it).
	 *
	 * @param array  $answer Answer of fetch() for this one language.
	 * @param string $lang   Language.
	 * @return array
	 */
	public static function part( $answer, $lang ) {
		$reviews = array_values( (array) ( $answer['reviews'] ?? array() ) );
		$n       = 0;
		foreach ( $reviews as $r ) {
			if ( empty( $r['translated'] ) && strtolower( substr( (string) ( $r['original_lang'] ?? '' ), 0, 2 ) ) === $lang ) {
				++$n;
			}
		}
		return array(
			'place'   => (array) ( $answer['place'] ?? array() ),
			'reviews' => $reviews,
			'summary' => $answer['summary'] ?? null,
			'n'       => $n,
			'fetched' => (int) ( $answer['fetched'] ?? time() ),
		);
	}

	/**
	 * The languages together, in the shape of fetch(): name and address as in the first language, rating and count
	 * from the freshest answer, the reviews of all languages, each once. The parts stay inside for the next refresh.
	 *
	 * @param array    $parts Kept languages.
	 * @param string[] $langs Languages in their order.
	 * @return array|null
	 */
	public static function merge( $parts, $langs ) {
		$head    = null;
		$newest  = null;
		$summary = null;
		$reviews = array();
		$stale   = false;
		$keep    = array();
		foreach ( $langs as $lang ) {
			if ( empty( $parts[ $lang ] ) ) {
				continue;
			}
			$p             = $parts[ $lang ];
			$keep[ $lang ] = $p;
			$head          = $head ? $head : $p['place'];
			$newest        = $newest && (int) $newest['fetched'] >= (int) $p['fetched'] ? $newest : $p;
			$summary       = $summary ? $summary : ( $p['summary'] ?? null );
			$stale         = $stale || ! empty( $p['stale'] );
			foreach ( (array) $p['reviews'] as $r ) {
				if ( '' !== (string) ( $r['id'] ?? '' ) && ! isset( $reviews[ $r['id'] ] ) ) {
					$reviews[ $r['id'] ] = $r;
				}
			}
		}
		if ( ! $head ) {
			return null;
		}
		$head['rating'] = $newest['place']['rating'] ?? ( $head['rating'] ?? 0 );
		$head['count']  = $newest['place']['count'] ?? ( $head['count'] ?? 0 );
		return array(
			'place'   => $head,
			'reviews' => array_values( $reviews ),
			'summary' => $summary,
			'order'   => 'relevance',
			// Google sent none in some language this time; the last ones are shown meanwhile.
			'partial' => $stale,
			'fetched' => (int) $newest['fetched'],
			'checked' => time(),
			'parts'   => $keep,
		);
	}

	/**
	 * About how many fetches a month a widget's place needs in "once a day": 30 per language, about 4 for a language
	 * with fewer than RARE reviews (known once it was fetched).
	 *
	 * @param string   $source Source id.
	 * @param string   $place  Place id.
	 * @param string[] $langs  Languages.
	 * @return int
	 */
	public static function monthly( $source, $place, $langs ) {
		$langs = array_values( array_filter( array_map( 'sanitize_key', (array) $langs ) ) );
		$kept  = get_option( self::PREFIX . self::key( $source, $place, $langs ) );
		$parts = is_array( $kept ) && isset( $kept['parts'] ) ? (array) $kept['parts'] : array();
		$sum   = 0;
		foreach ( $langs as $lang ) {
			$sum += isset( $parts[ $lang ] ) && self::rare( $parts[ $lang ] ) ? self::WEEKLY_FETCHES : self::DAILY_FETCHES;
		}
		return (int) round( $sum );
	}

	/**
	 * Keeps an answer that was fetched another way (the language search in the studio already asked Google in each
	 * language) – so the widget does not ask again right away. Only where answers are kept at all.
	 *
	 * @param string   $source Source id.
	 * @param string   $place  Place id.
	 * @param string[] $langs  Languages.
	 * @param array    $data   Answer in the shape of fetch().
	 */
	public static function put( $source, $place, $langs, $data ) {
		$src = Devenzi_Reviews_Sources::get( $source );
		$key = self::key( $source, $place, $langs );
		self::$memo[ $key ] = $data;
		if ( ! $src || $src->may_store() || 'live' === Devenzi_Reviews_Settings::storage() ) {
			return;
		}
		update_option( self::PREFIX . $key, $data, false );
		$index         = (array) get_option( self::INDEX, array() );
		$index[ $key ] = array( $source, $place, $langs );
		update_option( self::INDEX, $index, false );
		self::schedule();
	}

	/**
	 * A retry from WP-Cron.
	 *
	 * @param string $key Cache key.
	 * @param int    $try Retry number.
	 */
	public static function retry( $key, $try ) {
		$index = (array) get_option( self::INDEX, array() );
		if ( 'daily' === Devenzi_Reviews_Settings::storage() && isset( $index[ $key ] ) ) {
			list( $source, $place, $langs ) = $index[ $key ];
			self::refresh( $source, $place, $langs, (int) $try );
		}
	}

	/**
	 * The daily job: everything kept that a widget still uses; the rest goes.
	 */
	public static function refresh_all() {
		if ( 'daily' !== Devenzi_Reviews_Settings::storage() ) {
			return;
		}
		$used = array();
		foreach ( Devenzi_Reviews_Widgets::all() as $w ) {
			$c = $w['config'];
			if ( Devenzi_Reviews_Widgets::is_published( $w['id'] ) ) {
				$used[ self::key( $c['source'], $c['place'], $c['langs'] ) ] = true;
			}
		}
		$index = (array) get_option( self::INDEX, array() );
		foreach ( $index as $key => $what ) {
			if ( isset( $used[ $key ] ) ) {
				list( $source, $place, $langs ) = $what;
				self::refresh( $source, $place, $langs );
			} else {
				delete_option( self::PREFIX . $key );
				unset( $index[ $key ] );
			}
		}
		update_option( self::INDEX, $index, false );
	}

	/**
	 * Drops everything kept (going live, uninstall).
	 */
	public static function forget_all() {
		foreach ( array_keys( (array) get_option( self::INDEX, array() ) ) as $key ) {
			delete_option( self::PREFIX . $key );
		}
		delete_option( self::INDEX );
		self::$memo = array();
		self::deactivate();
	}
}
