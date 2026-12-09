<?php
/**
 * REST routes of the studio and the settings (namespace devenzi-reviews/v1).
 *
 * The studio holds the reviews in the browser while someone designs: it asks for them once (/data) and sends them
 * back with every change (/render), so nothing about them is kept on the server for the preview.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Routes.
 */
class Devenzi_Reviews_Rest {

	const NS = 'devenzi-reviews/v1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Who may design widgets.
	 *
	 * @return bool
	 */
	public static function can_edit() {
		return current_user_can( 'edit_pages' );
	}

	/**
	 * Who may change the key and the mode.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * All routes.
	 */
	public static function routes() {
		register_rest_route(
			self::NS,
			'/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'search' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
				'args'                => array(
					'q'      => array( 'type' => 'string', 'required' => true ),
					'source' => array( 'type' => 'string', 'default' => 'places' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/data',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'data' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);
		register_rest_route(
			self::NS,
			'/probe',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'probe' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);
		register_rest_route(
			self::NS,
			'/refresh',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'refresh' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);
		register_rest_route(
			self::NS,
			'/render',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'render' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);
		register_rest_route(
			self::NS,
			'/widgets/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'save' ),
					'permission_callback' => array( __CLASS__, 'can_edit_widget' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'trash' ),
					'permission_callback' => array( __CLASS__, 'can_delete_widget' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/settings',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'settings' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
		register_rest_route(
			self::NS,
			'/widgets/(?P<id>\d+)/restore',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'restore' ),
				'permission_callback' => array( __CLASS__, 'can_restore' ),
			)
		);
		register_rest_route(
			self::NS,
			'/widgets/(?P<id>\d+)/hide',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'hide' ),
				'permission_callback' => array( __CLASS__, 'can_change_widget' ),
			)
		);
		register_rest_route(
			self::NS,
			'/library',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'library' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);
		register_rest_route(
			self::NS,
			'/me',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'me' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);
		register_rest_route(
			self::NS,
			'/export',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'export' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
		register_rest_route(
			self::NS,
			'/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'import' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
		register_rest_route(
			self::NS,
			'/settings/test',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'test' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
	}

	/**
	 * Saving: an existing widget the user may edit, or a new one (id 0) the user may create and publish.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return bool
	 */
	public static function can_edit_widget( $req ) {
		if ( (int) $req['id'] ) {
			return self::can_change_widget( $req );
		}
		$type = get_post_type_object( Devenzi_Reviews_Widgets::TYPE );
		return $type && current_user_can( $type->cap->create_posts ) && current_user_can( $type->cap->publish_posts );
	}

	/**
	 * An existing widget (not in the trash) the user may edit – e.g. to hide a review in it.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return bool
	 */
	public static function can_change_widget( $req ) {
		$id = (int) $req['id'];
		return $id > 0 && null !== Devenzi_Reviews_Widgets::get( $id ) && current_user_can( 'edit_post', $id );
	}

	/**
	 * An existing widget (not in the trash) the user may delete.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return bool
	 */
	public static function can_delete_widget( $req ) {
		$id = (int) $req['id'];
		return $id > 0 && null !== Devenzi_Reviews_Widgets::get( $id ) && current_user_can( 'delete_post', $id );
	}

	/**
	 * A source's error as a REST error the studio shows below the field.
	 *
	 * @param WP_Error $e Error.
	 * @return WP_Error
	 */
	private static function fail( $e ) {
		return new WP_Error( $e->get_error_code(), $e->get_error_message(), array( 'status' => 400 ) );
	}

	/**
	 * Businesses for the search field.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function search( $req ) {
		$src = Devenzi_Reviews_Sources::get( sanitize_key( $req['source'] ) );
		if ( ! $src ) {
			return new WP_Error( 'devenzi_reviews_source', __( 'This source of reviews is not available.', 'devenzi-reviews' ), array( 'status' => 400 ) );
		}
		$res = $src->search( sanitize_text_field( (string) $req['q'] ), Devenzi_Reviews_Widgets::site_lang() );
		return is_wp_error( $res ) ? self::fail( $res ) : rest_ensure_response( $res );
	}

	/**
	 * Rating, links and reviews of a place, for the studio.
	 *
	 * @param WP_REST_Request $req Request (source, place, langs, fresh).
	 * @return WP_REST_Response|WP_Error
	 */
	public static function data( $req ) {
		$langs = array_filter( explode( ',', sanitize_text_field( (string) $req['langs'] ) ) );
		$res   = Devenzi_Reviews_Store::get( sanitize_key( (string) $req['source'] ), sanitize_text_field( (string) $req['place'] ), $langs, ! empty( $req['fresh'] ) );
		if ( is_wp_error( $res ) ) {
			return self::fail( $res );
		}
		unset( $res['parts'] );
		return rest_ensure_response( $res );
	}

	/**
	 * Finds the languages a business has reviews in: one fetch per common language (Google answers each with up to 5
	 * reviews written in it). Gives back how many came per language, the languages to switch on and the reviews of
	 * those together – the studio shows them without asking Google again.
	 *
	 * @param WP_REST_Request $req Request (source, place).
	 * @return WP_REST_Response|WP_Error
	 */
	public static function probe( $req ) {
		$source = sanitize_key( (string) $req['source'] );
		$place  = preg_replace( '/[^\w-]/', '', (string) $req['place'] );
		$src    = Devenzi_Reviews_Sources::get( $source );
		if ( ! $src ) {
			return new WP_Error( 'devenzi_reviews_source', __( 'This source of reviews is not available.', 'devenzi-reviews' ), array( 'status' => 400 ) );
		}
		$per     = array();
		$counts  = array();
		$fetches = 0;
		$error   = null;
		foreach ( Devenzi_Reviews_Widgets::probe_langs() as $lang ) {
			$d = $src->fetch( $place, array( $lang ) );
			++$fetches;
			if ( is_wp_error( $d ) ) {
				$error           = $d;
				$counts[ $lang ] = null;
				if ( in_array( $d->get_error_code(), array( 'devenzi_reviews_key', 'devenzi_reviews_denied', 'devenzi_reviews_place' ), true ) ) {
					break;
				}
				continue;
			}
			// Counted: reviews written in this language – not translated into it by Google.
			$per[ $lang ]    = Devenzi_Reviews_Store::part( $d, $lang );
			$counts[ $lang ] = $per[ $lang ]['n'];
		}
		if ( ! $per ) {
			return self::fail( $error ? $error : new WP_Error( 'devenzi_reviews_empty', __( 'Google sent no answer.', 'devenzi-reviews' ) ) );
		}
		$found = array_keys( array_filter( $counts ) );
		$site  = Devenzi_Reviews_Widgets::site_lang();
		if ( in_array( $site, $found, true ) ) {
			$found = array_merge( array( $site ), array_values( array_diff( $found, array( $site ) ) ) );
		}
		if ( ! $found ) {
			$found = array( isset( $per[ $site ] ) ? $site : (string) array_key_first( $per ) );
		}
		// Kept like the daily refresh keeps it: each language a part of its own.
		$data = Devenzi_Reviews_Store::merge( $per, $found );
		Devenzi_Reviews_Store::put( $source, $place, $found, $data );
		unset( $data['parts'] );
		return rest_ensure_response(
			array(
				'counts'  => $counts,
				'found'   => $found,
				'total'   => count( $data['reviews'] ),
				'fetches' => $fetches,
				'data'    => $data,
			)
		);
	}

	/**
	 * "Update now": asks Google again for every place the widgets show (each place and set of languages once), in
	 * every language – instead of waiting for the daily job. Only in "once a day"; live has nothing to update.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function refresh() {
		if ( 'live' === Devenzi_Reviews_Settings::storage() ) {
			return new WP_Error( 'devenzi_reviews_live', __( 'In "live" mode every page view fetches anew – there is nothing to update.', 'devenzi-reviews' ), array( 'status' => 400 ) );
		}
		$done    = array();
		$fetches = 0;
		$failed  = 0;
		foreach ( Devenzi_Reviews_Widgets::all() as $w ) {
			$c   = $w['config'];
			$src = Devenzi_Reviews_Sources::get( $c['source'] );
			if ( ! $src || $src->may_store() ) {
				continue;
			}
			$langs = $c['langs'];
			sort( $langs );
			$key = $c['source'] . '|' . $c['place'] . '|' . implode( ',', $langs );
			if ( isset( $done[ $key ] ) ) {
				continue;
			}
			$done[ $key ] = true;
			$fetches     += count( $c['langs'] );
			$res          = Devenzi_Reviews_Store::refresh( $c['source'], $c['place'], $c['langs'], 0, true );
			if ( is_wp_error( $res ) || ! empty( $res['partial'] ) ) {
				++$failed;
			}
		}
		return rest_ensure_response(
			array(
				'places'  => count( $done ),
				'fetches' => $fetches,
				'failed'  => $failed,
			)
		);
	}

	/**
	 * Cleans reviews the studio sends back (they came from /data, but a request is a request).
	 *
	 * @param mixed $data Data.
	 * @return array
	 */
	private static function clean_data( $data ) {
		$data  = is_array( $data ) ? $data : array();
		$p     = (array) ( $data['place'] ?? array() );
		$place = array(
			'source'      => sanitize_key( (string) ( $p['source'] ?? '' ) ),
			'id'          => sanitize_text_field( (string) ( $p['id'] ?? '' ) ),
			'name'        => sanitize_text_field( (string) ( $p['name'] ?? '' ) ),
			'address'     => sanitize_text_field( (string) ( $p['address'] ?? '' ) ),
			'rating'      => round( (float) ( $p['rating'] ?? 0 ), 1 ),
			'count'       => (int) ( $p['count'] ?? 0 ),
			'reviews_url' => esc_url_raw( (string) ( $p['reviews_url'] ?? '' ) ),
			'write_url'   => esc_url_raw( (string) ( $p['write_url'] ?? '' ) ),
		);
		$list  = array();
		foreach ( array_slice( (array) ( $data['reviews'] ?? array() ), 0, 60 ) as $r ) {
			$r      = (array) $r;
			$a      = (array) ( $r['author'] ?? array() );
			$list[] = array(
				'id'            => sanitize_text_field( (string) ( $r['id'] ?? '' ) ),
				'rating'        => max( 1, min( 5, (int) ( $r['rating'] ?? 0 ) ) ),
				'text'          => sanitize_textarea_field( (string) ( $r['text'] ?? '' ) ),
				'lang'          => sanitize_key( (string) ( $r['lang'] ?? '' ) ),
				'original_text' => sanitize_textarea_field( (string) ( $r['original_text'] ?? '' ) ),
				'original_lang' => sanitize_key( (string) ( $r['original_lang'] ?? '' ) ),
				'translated'    => ! empty( $r['translated'] ),
				'time'          => (int) ( $r['time'] ?? 0 ),
				'relative'      => sanitize_text_field( (string) ( $r['relative'] ?? '' ) ),
				'url'           => esc_url_raw( (string) ( $r['url'] ?? '' ) ),
				'author'        => array(
					'name'  => sanitize_text_field( (string) ( $a['name'] ?? '' ) ),
					'photo' => esc_url_raw( (string) ( $a['photo'] ?? '' ) ),
					'url'   => esc_url_raw( (string) ( $a['url'] ?? '' ) ),
				),
			);
		}
		$sum = isset( $data['summary'] ) && is_array( $data['summary'] ) ? $data['summary'] : null;
		return array(
			'place'   => $place,
			'reviews' => $list,
			'summary' => $sum ? array(
				'text'       => sanitize_textarea_field( (string) ( $sum['text'] ?? '' ) ),
				'lang'       => sanitize_key( (string) ( $sum['lang'] ?? '' ) ),
				'disclosure' => sanitize_text_field( (string) ( $sum['disclosure'] ?? '' ) ),
				'flag_url'   => esc_url_raw( (string) ( $sum['flag_url'] ?? '' ) ),
			) : null,
			'order'   => 'relevance',
			'partial' => ! empty( $data['partial'] ),
			'fetched' => (int) ( $data['fetched'] ?? 0 ),
		);
	}

	/**
	 * The widget's HTML for settings and reviews the studio holds; with "layouts" one per layout (for the tiles).
	 *
	 * @param WP_REST_Request $req Request (config, data, layouts).
	 * @return WP_REST_Response
	 */
	public static function render( $req ) {
		$config = Devenzi_Reviews_Widgets::sanitize( $req['config'] );
		$data   = self::clean_data( $req['data'] );
		$out    = array( 'html' => Devenzi_Reviews_Render::html( $config, $data, true ) );
		if ( ! empty( $req['layouts'] ) ) {
			$out['tiles'] = array();
			foreach ( array( 'carousel', 'grid', 'list', 'badge' ) as $layout ) {
				$c                       = $config;
				$c['layout']             = $layout;
				$c['float']              = 'inline';
				$c['count']              = 'list' === $layout ? 2 : 3;
				$c['autoplay']           = false;
				$out['tiles'][ $layout ] = Devenzi_Reviews_Render::html( $c, $data, false );
			}
		}
		// One tile per style, in the layout chosen now.
		if ( ! empty( $req['skins'] ) ) {
			$out['skins'] = array();
			foreach ( array_keys( Devenzi_Reviews_Widgets::skins() ) as $skin ) {
				$c                      = $config;
				$c['skin']              = $skin;
				$c['float']             = 'inline';
				$c['count']             = 'list' === $config['layout'] ? 2 : 3;
				$c['autoplay']          = false;
				$out['skins'][ $skin ]  = Devenzi_Reviews_Render::html( $c, $data, false );
			}
		}
		return rest_ensure_response( $out );
	}

	/**
	 * Saves a widget (id 0 creates one).
	 *
	 * @param WP_REST_Request $req Request (title, config).
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save( $req ) {
		$id = Devenzi_Reviews_Widgets::save( (int) $req['id'], (string) $req['title'], $req['config'] );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'devenzi_reviews_save', $id->get_error_message(), array( 'status' => 500 ) );
		}
		return rest_ensure_response(
			array(
				'id'     => $id,
				'config' => Devenzi_Reviews_Widgets::get( $id ),
			)
		);
	}

	/**
	 * Moves a widget to the trash (it can come back from there).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function trash( $req ) {
		wp_trash_post( (int) $req['id'] );
		return rest_ensure_response( array( 'trashed' => (int) $req['id'] ) );
	}

	/**
	 * A widget in the trash may come back.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return bool
	 */
	public static function can_restore( $req ) {
		$post = get_post( (int) $req['id'] );
		return $post && Devenzi_Reviews_Widgets::TYPE === $post->post_type && 'trash' === $post->post_status && current_user_can( 'delete_post', $post->ID );
	}

	/**
	 * "Undo" after deleting: back from the trash, live again.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function restore( $req ) {
		$id = (int) $req['id'];
		wp_untrash_post( $id );
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'publish',
			)
		);
		return rest_ensure_response( array( 'restored' => $id ) );
	}

	/**
	 * Hides a review in a widget, or shows it again. Only the review's id is kept.
	 *
	 * @param WP_REST_Request $req Request (review, hidden).
	 * @return WP_REST_Response|WP_Error
	 */
	public static function hide( $req ) {
		$config = Devenzi_Reviews_Widgets::hide( (int) $req['id'], (string) $req['review'], ! empty( $req['hidden'] ) );
		if ( null === $config ) {
			return new WP_Error( 'devenzi_reviews_hide', __( 'This review cannot be hidden here.', 'devenzi-reviews' ), array( 'status' => 400 ) );
		}
		return rest_ensure_response( array( 'hidden' => $config['hidden'] ) );
	}

	/**
	 * All reviews loaded now, over all widgets and places: each place once, each review once, with the widgets that
	 * show the place and where the review is hidden. From what is kept (once a day); in "live" mode Google is only
	 * asked when the list is opened on purpose (load=1), because every place costs a request.
	 *
	 * @param WP_REST_Request $req Request (load).
	 * @return WP_REST_Response
	 */
	public static function library( $req ) {
		$live   = 'live' === Devenzi_Reviews_Settings::storage();
		$groups = array();
		foreach ( Devenzi_Reviews_Widgets::all() as $w ) {
			$c   = $w['config'];
			$key = $c['source'] . '|' . $c['place'];
			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = array(
					'key'     => $key,
					'source'  => $c['source'],
					'id'      => $c['place'],
					'name'    => $c['place_name'],
					'langs'   => array(),
					'widgets' => array(),
				);
			}
			$groups[ $key ]['langs']     = array_values( array_unique( array_merge( $groups[ $key ]['langs'], $c['langs'] ) ) );
			$groups[ $key ]['widgets'][] = array(
				'id'     => $w['id'],
				'title'  => '' !== $w['title'] ? $w['title'] : __( '(no name)', 'devenzi-reviews' ),
				'hidden' => $c['hidden'],
				'langs'  => $c['langs'],
			);
		}
		$fetches = 0;
		foreach ( $groups as $g ) {
			if ( 'demo' !== $g['source'] ) {
				$fetches += count( $g['langs'] );
			}
		}
		$need = $live && $fetches && empty( $req['load'] );
		$out  = array();
		foreach ( $groups as $g ) {
			$item = array(
				'key'     => $g['key'],
				'source'  => $g['source'],
				'name'    => $g['name'],
				'address' => '',
				'rating'  => 0,
				'count'   => 0,
				'widgets' => $g['widgets'],
				'reviews' => array(),
				'error'   => '',
			);
			if ( $need && 'demo' !== $g['source'] ) {
				$out[] = $item;
				continue;
			}
			// Each set of languages a widget asks for, so the reviews are exactly the ones the widgets can show.
			$seen = array();
			foreach ( $g['widgets'] as $w ) {
				$data = Devenzi_Reviews_Store::get( $g['source'], $g['id'], $w['langs'] );
				if ( is_wp_error( $data ) ) {
					$item['error'] = $data->get_error_message();
					continue;
				}
				$item['name']    = $data['place']['name'] ? $data['place']['name'] : $item['name'];
				$item['address'] = $data['place']['address'];
				$item['rating']  = $data['place']['rating'];
				$item['count']   = $data['place']['count'];
				foreach ( $data['reviews'] as $r ) {
					if ( isset( $seen[ $r['id'] ] ) ) {
						continue;
					}
					$seen[ $r['id'] ]  = true;
					$item['reviews'][] = $r;
				}
			}
			$out[] = $item;
		}
		return rest_ensure_response(
			array(
				'live'     => $live,
				'needLoad' => $need,
				'fetches'  => $fetches,
				'places'   => $out,
			)
		);
	}

	/**
	 * The current user's own settings.
	 *
	 * @param WP_REST_Request $req Request (ask_delete).
	 * @return WP_REST_Response
	 */
	public static function me( $req ) {
		if ( null !== $req['ask_delete'] ) {
			Devenzi_Reviews_Settings::set_ask_delete( (bool) $req['ask_delete'] );
		}
		return rest_ensure_response( array( 'askDelete' => Devenzi_Reviews_Settings::ask_delete() ) );
	}

	/**
	 * All widgets and the update setting as one file for another site. The API key stays here.
	 *
	 * @return WP_REST_Response
	 */
	public static function export() {
		$widgets = array();
		foreach ( Devenzi_Reviews_Widgets::all() as $w ) {
			$widgets[] = array(
				'title'  => $w['title'],
				'config' => $w['config'],
			);
		}
		return rest_ensure_response(
			array(
				'plugin'   => 'devenzi-reviews',
				'version'  => DEVENZI_REVIEWS_VERSION,
				'site'     => home_url(),
				'date'     => gmdate( 'c' ),
				'storage'  => Devenzi_Reviews_Settings::storage(),
				'widgets'  => $widgets,
			)
		);
	}

	/**
	 * Takes a file from export(): every widget is added as a new one (nothing here is replaced), the update setting
	 * is taken over.
	 *
	 * @param WP_REST_Request $req Request (data).
	 * @return WP_REST_Response|WP_Error
	 */
	public static function import( $req ) {
		$data = $req['data'];
		if ( ! is_array( $data ) || 'devenzi-reviews' !== ( $data['plugin'] ?? '' ) || ! isset( $data['widgets'] ) || ! is_array( $data['widgets'] ) ) {
			return new WP_Error( 'devenzi_reviews_import', __( 'This is not a file from Devenzi Reviews.', 'devenzi-reviews' ), array( 'status' => 400 ) );
		}
		$made = array();
		foreach ( array_slice( $data['widgets'], 0, 200 ) as $w ) {
			if ( ! is_array( $w ) ) {
				continue;
			}
			$id = Devenzi_Reviews_Widgets::save( 0, (string) ( $w['title'] ?? '' ), $w['config'] ?? array() );
			if ( ! is_wp_error( $id ) ) {
				$made[] = $id;
			}
		}
		if ( isset( $data['storage'] ) ) {
			Devenzi_Reviews_Settings::set_storage( sanitize_key( (string) $data['storage'] ) );
		}
		return rest_ensure_response( array( 'made' => $made ) );
	}

	/**
	 * Key, mode, uninstall switch. Only what is sent changes.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function settings( $req ) {
		if ( null !== $req['key'] ) {
			$key     = trim( (string) $req['key'] );
			$problem = Devenzi_Reviews_Settings::key_problem( $key );
			if ( '' !== $problem ) {
				return new WP_Error( 'devenzi_reviews_key_format', $problem, array( 'status' => 400 ) );
			}
			Devenzi_Reviews_Settings::set_key( $key );
		}
		if ( null !== $req['storage'] ) {
			Devenzi_Reviews_Settings::set_storage( sanitize_key( (string) $req['storage'] ) );
		}
		if ( null !== $req['remove'] ) {
			update_option( Devenzi_Reviews_Settings::REMOVE, (bool) $req['remove'], false );
		}
		if ( null !== $req['consent'] ) {
			update_option( Devenzi_Reviews_Settings::CONSENT, (bool) $req['consent'], false );
		}
		return rest_ensure_response( Devenzi_Reviews_Settings::data() );
	}

	/**
	 * Tries a key with the one free call: a place's id only ("Place Details Essentials IDs Only").
	 *
	 * @param WP_REST_Request $req Request (key; empty = the saved one).
	 * @return WP_REST_Response|WP_Error
	 */
	public static function test( $req ) {
		$key = trim( (string) $req['key'] );
		$key = '' === $key ? Devenzi_Reviews_Settings::key() : $key;
		if ( '' === $key ) {
			return new WP_Error( 'devenzi_reviews_key', __( 'Paste your key first.', 'devenzi-reviews' ), array( 'status' => 400 ) );
		}
		$problem = Devenzi_Reviews_Settings::key_problem( $key );
		if ( '' !== $problem ) {
			// Its own code: Google was not asked, so the page must not say Google refused the key.
			return new WP_Error( 'devenzi_reviews_key_format', $problem, array( 'status' => 400 ) );
		}
		// Google's own example place (Sydney office), asked for its id only.
		$res = ( new Devenzi_Reviews_Source_Places() )->request( 'places/ChIJN1t_tDeuEmsRUsoyG83frY4', 'id', null, $key );
		if ( is_wp_error( $res ) ) {
			return self::fail( $res );
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}
}
