<?php
/**
 * Widgets: a business, a layout and a look, saved as a post of their own type. Only the place id is kept from Google.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Saved widgets.
 */
class Devenzi_Reviews_Widgets {

	const TYPE = 'devenzi_reviews';
	const META = '_devenzi_reviews';

	// Most languages a widget asks in (each is a fetch of its own).
	const MAX_LANGS = 8;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * The post type – no screens of its own, the studio edits it.
	 */
	public static function register() {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Review widgets', 'devenzi-reviews' ),
					'singular_name' => __( 'Review widget', 'devenzi-reviews' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => true,
				'rest_base'       => 'devenzi-reviews',
				'supports'        => array( 'title' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * Languages the studio offers: code => name in that language.
	 *
	 * @return array
	 */
	public static function languages() {
		return array(
			'de' => 'Deutsch',
			'en' => 'English',
			'fr' => 'Français',
			'it' => 'Italiano',
			'es' => 'Español',
			'nl' => 'Nederlands',
			'pl' => 'Polski',
			'tr' => 'Türkçe',
			'pt' => 'Português',
			'da' => 'Dansk',
			'sv' => 'Svenska',
			'cs' => 'Čeština',
		);
	}

	/**
	 * Languages the studio tries when a business is chosen: one fetch each, the ones with reviews stay on.
	 *
	 * @return string[]
	 */
	public static function probe_langs() {
		return array( 'de', 'en', 'fr', 'it', 'es', 'nl', 'pl', 'tr' );
	}

	/**
	 * Language of the site, if the studio offers it.
	 *
	 * @return string
	 */
	public static function site_lang() {
		$lang = strtolower( substr( get_locale(), 0, 2 ) );
		return isset( self::languages()[ $lang ] ) ? $lang : 'en';
	}

	/**
	 * The styles: how cards, the head with the rating and the badge look. Each works with every layout.
	 *
	 * @return array id => name.
	 */
	public static function skins() {
		return array(
			'classic'  => __( 'Classic', 'devenzi-reviews' ),
			'minimal'  => __( 'Minimal', 'devenzi-reviews' ),
			'bubble'   => __( 'Speech bubble', 'devenzi-reviews' ),
			'quote'    => __( 'Magazine', 'devenzi-reviews' ),
			'glass'    => __( 'Glass', 'devenzi-reviews' ),
			'night'    => __( 'Night', 'devenzi-reviews' ),
			'polaroid' => __( 'Polaroid', 'devenzi-reviews' ),
			'tinted'   => __( 'Tinted', 'devenzi-reviews' ),
		);
	}

	/**
	 * A new widget.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'source'     => 'demo',
			'place'      => 'demo-cafe',
			'place_name' => 'Café Lindenblatt',
			// The page's language first, then every language the samples were written in: a new widget shows ten
			// examples on any site, not just the few in its language.
			'langs'      => array_values( array_unique( array( self::site_lang(), 'de', 'en', 'it' ) ) ),
			'layout'     => 'carousel',
			'skin'       => 'classic',
			'count'      => 10,
			'min_rating' => 0,
			'order'      => 'source',
			'text'       => 'medium',
			'head'       => true,
			'date'       => true,
			'write'      => true,
			'summary'    => true,
			'autoplay'   => false,
			'accent'     => '',
			'card'       => 'light',
			'radius'     => 'm',
			'shadow'     => 'soft',
			'stars'      => 'gold',
			'float'      => 'inline',
			'hidden'     => array(),
			'foreign'    => 'mark',
			'pinned'     => array(),
		);
	}

	/**
	 * Cleans a widget's settings: unknown keys go, every value within its range.
	 *
	 * @param mixed $in Settings.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = self::defaults();
		$out = $d;
		$one = function ( $key, $allowed ) use ( $in, &$out ) {
			if ( isset( $in[ $key ] ) && in_array( (string) $in[ $key ], $allowed, true ) ) {
				$out[ $key ] = (string) $in[ $key ];
			}
		};
		if ( isset( $in['source'] ) && Devenzi_Reviews_Sources::get( (string) $in['source'] ) ) {
			$out['source'] = (string) $in['source'];
		}
		if ( isset( $in['place'] ) ) {
			$out['place'] = preg_replace( '/[^\w-]/', '', (string) $in['place'] );
		}
		if ( isset( $in['place_name'] ) ) {
			$out['place_name'] = sanitize_text_field( (string) $in['place_name'] );
		}
		if ( isset( $in['langs'] ) ) {
			$langs        = array_values( array_intersect( array_map( 'strval', (array) $in['langs'] ), array_keys( self::languages() ) ) );
			$out['langs'] = $langs ? array_slice( $langs, 0, self::MAX_LANGS ) : $d['langs'];
		}
		$one( 'layout', array( 'carousel', 'grid', 'list', 'badge' ) );
		$one( 'skin', array_keys( self::skins() ) );
		$one( 'order', array( 'source', 'newest', 'best', 'random' ) );
		$one( 'text', array( 'short', 'medium', 'full' ) );
		$one( 'card', array( 'light', 'dark', 'plain' ) );
		$one( 'radius', array( 's', 'm', 'l' ) );
		$one( 'shadow', array( 'none', 'soft', 'float' ) );
		$one( 'stars', array( 'gold', 'accent' ) );
		$one( 'float', array( 'inline', 'left', 'right' ) );
		// Reviews in other languages than the page: shown with a small language mark, or left out.
		$one( 'foreign', array( 'mark', 'page' ) );
		if ( isset( $in['count'] ) ) {
			$out['count'] = max( 1, min( 50, (int) $in['count'] ) );
		}
		if ( isset( $in['min_rating'] ) ) {
			$out['min_rating'] = in_array( (int) $in['min_rating'], array( 0, 4, 5 ), true ) ? (int) $in['min_rating'] : 0;
		}
		foreach ( array( 'head', 'date', 'write', 'summary', 'autoplay' ) as $flag ) {
			if ( isset( $in[ $flag ] ) ) {
				$out[ $flag ] = (bool) $in[ $flag ];
			}
		}
		// Only the ids of reviews the site owner hid – never their texts.
		if ( isset( $in['hidden'] ) ) {
			$ids           = array_filter( array_map( array( __CLASS__, 'review_id' ), (array) $in['hidden'] ) );
			$out['hidden'] = array_slice( array_values( array_unique( $ids ) ), 0, 300 );
		}
		// Reviews the site owner put first, in that order – only their ids.
		if ( isset( $in['pinned'] ) ) {
			$ids           = array_filter( array_map( array( __CLASS__, 'review_id' ), (array) $in['pinned'] ) );
			$out['pinned'] = array_slice( array_values( array_diff( array_unique( $ids ), $out['hidden'] ) ), 0, 50 );
		}
		if ( isset( $in['accent'] ) ) {
			$hex           = sanitize_hex_color( (string) $in['accent'] );
			$out['accent'] = $hex ? $hex : '';
		}
		return $out;
	}

	/**
	 * A review id as Google and the samples write it ("places/…/reviews/…", "demo/demo-cafe/3"), or ''.
	 *
	 * @param mixed $id Id.
	 * @return string
	 */
	public static function review_id( $id ) {
		$id = (string) $id;
		return preg_match( '#^[\w/=-]{1,300}$#', $id ) ? $id : '';
	}

	/**
	 * Hides a review in a widget or shows it again.
	 *
	 * @param int    $id     Widget id.
	 * @param string $review Review id.
	 * @param bool   $hide   Hide (true) or show again.
	 * @return array|null The widget's settings, null when it is not a widget.
	 */
	public static function hide( $id, $review, $hide ) {
		$config = self::get( $id );
		$review = self::review_id( $review );
		if ( null === $config || '' === $review ) {
			return null;
		}
		$list = array_values( array_diff( $config['hidden'], array( $review ) ) );
		if ( $hide ) {
			$list[] = $review;
		}
		$config['hidden'] = $list;
		update_post_meta( (int) $id, self::META, self::sanitize( $config ) );
		return self::get( $id );
	}

	/**
	 * Settings of a widget.
	 *
	 * @param int $id Post id.
	 * @return array|null Null when it is not a widget.
	 */
	public static function get( $id ) {
		$post = get_post( (int) $id );
		if ( ! $post || self::TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return null;
		}
		return self::sanitize( get_post_meta( $post->ID, self::META, true ) );
	}

	/**
	 * Saves a widget (0 = new one). Returns the post id.
	 *
	 * @param int    $id     Post id.
	 * @param string $title  Name.
	 * @param array  $config Settings.
	 * @return int|WP_Error
	 */
	public static function save( $id, $title, $config ) {
		$postarr = array(
			'post_type'   => self::TYPE,
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field( (string) $title ),
		);
		if ( $id ) {
			$postarr['ID'] = (int) $id;
			$res           = wp_update_post( $postarr, true );
		} else {
			$res = wp_insert_post( $postarr, true );
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		update_post_meta( (int) $res, self::META, self::sanitize( $config ) );
		return (int) $res;
	}

	/**
	 * Whether a widget is live.
	 *
	 * @param int $id Post id.
	 * @return bool
	 */
	public static function is_published( $id ) {
		return 'publish' === get_post_status( (int) $id );
	}

	/**
	 * All widgets, newest change first.
	 *
	 * @return array List of array( 'id', 'title', 'config', 'modified' ).
	 */
	public static function all() {
		$posts = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 200,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);
		$out   = array();
		foreach ( $posts as $p ) {
			$out[] = array(
				'id'       => $p->ID,
				'title'    => $p->post_title,
				'config'   => self::sanitize( get_post_meta( $p->ID, self::META, true ) ),
				'modified' => get_post_modified_time( 'U', true, $p ),
			);
		}
		return $out;
	}

	/**
	 * Pages and posts that show a widget (block or shortcode), at most $max.
	 *
	 * @param int $id  Widget id.
	 * @param int $max Most.
	 * @return WP_Post[]
	 */
	public static function used_on( $id, $max = 6 ) {
		global $wpdb;
		$id   = (int) $id;
		$like = array(
			'%' . $wpdb->esc_like( '"id":' . $id . '}' ) . '%',
			'%' . $wpdb->esc_like( '"id":' . $id . ',' ) . '%',
			'%' . $wpdb->esc_like( '[devenzi_reviews id="' . $id . '"' ) . '%',
			'%' . $wpdb->esc_like( '[devenzi_reviews id=' . $id ) . '%',
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A search in post content, nothing to cache.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','pending','private','future') AND post_type NOT IN ('revision', %s) AND ( ( post_content LIKE %s AND ( post_content LIKE %s OR post_content LIKE %s ) ) OR post_content LIKE %s OR post_content LIKE %s ) LIMIT %d",
				self::TYPE,
				'%' . $wpdb->esc_like( 'wp:devenzi-reviews/reviews' ) . '%',
				$like[0],
				$like[1],
				$like[2],
				$like[3],
				(int) $max
			)
		);
		return array_filter( array_map( 'get_post', $ids ) );
	}
}
