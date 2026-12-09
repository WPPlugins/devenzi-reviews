<?php
/**
 * Google Places API (New) with the site owner's own API key.
 *
 * What Google gives (tested 24.11.2026): at most 5 reviews per call, "most relevant" first; the language of the call
 * filters by the language a review was written in, so every extra language brings up to 5 other reviews; rating,
 * count and the links come every time. Some calls came back without reviews and without an error – such an answer
 * is marked "partial", so the store can keep what it had.
 *
 * Google's terms: only the place id may be kept. Reviews have to be fetched for display.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Places adapter.
 */
class Devenzi_Reviews_Source_Places implements Devenzi_Reviews_Source {

	const API = 'https://places.googleapis.com/v1/';

	// Rating, count, reviews and the links: one "Place Details Enterprise + Atmosphere" call per language.
	// reviewSummary: Google's own AI summary ("Summarized with Gemini") – not sent everywhere yet (24.11.2026: not for
	// places in Germany and Austria). It is the only summary of Google reviews the terms allow.
	const FIELDS = 'id,displayName,formattedAddress,rating,userRatingCount,reviews,googleMapsLinks,reviewSummary';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'places';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Google', 'devenzi-reviews' );
	}

	/**
	 * Needs the key.
	 *
	 * @return bool
	 */
	public function ready() {
		return '' !== Devenzi_Reviews_Settings::key();
	}

	/**
	 * Google allows keeping the place id only.
	 *
	 * @return bool
	 */
	public function may_store() {
		return false;
	}

	/**
	 * Text Search: id, name and address only (the cheapest fields that still let people pick), businesses without a
	 * shop address included (craftsmen, services that come to the customer – the most common "not found" elsewhere).
	 * A place id ("ChIJ…") is looked up directly.
	 *
	 * @param string $query Search.
	 * @param string $lang  Language.
	 * @return array|WP_Error
	 */
	public function search( $query, $lang ) {
		$query = trim( (string) $query );
		if ( preg_match( '/^ChIJ[\w-]{10,}$/', $query ) ) {
			$d = $this->request( 'places/' . rawurlencode( $query ) . '?languageCode=' . rawurlencode( $lang ), 'id,displayName,formattedAddress,pureServiceAreaBusiness' );
			if ( is_wp_error( $d ) ) {
				return $d;
			}
			return array( $this->short( $d ) );
		}
		$d = $this->request(
			'places:searchText',
			'places.id,places.displayName,places.formattedAddress,places.pureServiceAreaBusiness',
			array(
				'textQuery'                        => $query,
				'languageCode'                     => $lang,
				'pageSize'                         => 8,
				'includePureServiceAreaBusinesses' => true,
			)
		);
		if ( is_wp_error( $d ) ) {
			return $d;
		}
		return array_map( array( $this, 'short' ), isset( $d['places'] ) ? (array) $d['places'] : array() );
	}

	/**
	 * A place as a search hit.
	 *
	 * @param array $p Place.
	 * @return array
	 */
	private function short( $p ) {
		$address = (string) ( $p['formattedAddress'] ?? '' );
		if ( ! empty( $p['pureServiceAreaBusiness'] ) ) {
			$address = '' !== $address
				/* translators: %s: area, e.g. Hamburg */
				? sprintf( __( 'Comes to the customer · %s', 'devenzi-reviews' ), $address )
				: __( 'Comes to the customer, no shop address', 'devenzi-reviews' );
		}
		return array(
			'id'      => (string) ( $p['id'] ?? '' ),
			'name'    => (string) ( $p['displayName']['text'] ?? '' ),
			'address' => $address,
		);
	}

	/**
	 * Place Details once per language; the reviews of all languages together, each one once.
	 *
	 * @param string   $place_id Place id.
	 * @param string[] $langs    Languages.
	 * @return array|WP_Error
	 */
	public function fetch( $place_id, $langs ) {
		if ( ! preg_match( '/^[\w-]{10,}$/', (string) $place_id ) ) {
			return new WP_Error( 'devenzi_reviews_place', __( 'This is not a Google place id.', 'devenzi-reviews' ) );
		}
		$langs   = $langs ? array_values( array_unique( $langs ) ) : array( 'en' );
		$head    = null;
		$summary = null;
		$reviews = array();
		$empty   = 0;
		$error   = null;
		foreach ( $langs as $lang ) {
			$d = $this->request( 'places/' . rawurlencode( $place_id ) . '?languageCode=' . rawurlencode( $lang ), self::FIELDS );
			if ( is_wp_error( $d ) ) {
				$error = $d;
				// A wrong key or a missing API answers every language the same way.
				if ( in_array( $d->get_error_code(), array( 'devenzi_reviews_key', 'devenzi_reviews_denied' ), true ) ) {
					break;
				}
				continue;
			}
			$head    = $head ? $head : $d;
			$summary = $summary ? $summary : $this->summary( $d );
			$got  = isset( $d['reviews'] ) ? (array) $d['reviews'] : array();
			if ( ! $got ) {
				++$empty;
			}
			foreach ( $got as $r ) {
				$review = $this->review( $r );
				if ( '' !== $review['id'] && ! isset( $reviews[ $review['id'] ] ) ) {
					$reviews[ $review['id'] ] = $review;
				}
			}
		}
		if ( ! $head ) {
			return $error ? $error : new WP_Error( 'devenzi_reviews_empty', __( 'Google sent no answer.', 'devenzi-reviews' ) );
		}
		$links = isset( $head['googleMapsLinks'] ) ? (array) $head['googleMapsLinks'] : array();
		$count = (int) ( $head['userRatingCount'] ?? 0 );
		return array(
			'place'   => array(
				'source'      => 'places',
				'id'          => (string) ( $head['id'] ?? $place_id ),
				'name'        => (string) ( $head['displayName']['text'] ?? '' ),
				'address'     => (string) ( $head['formattedAddress'] ?? '' ),
				'rating'      => round( (float) ( $head['rating'] ?? 0 ), 1 ),
				'count'       => $count,
				'reviews_url' => esc_url_raw( (string) ( $links['reviewsUri'] ?? ( $links['placeUri'] ?? '' ) ) ),
				'write_url'   => esc_url_raw( (string) ( $links['writeAReviewUri'] ?? '' ) ),
			),
			'reviews' => array_values( $reviews ),
			'summary' => $summary,
			'order'   => 'relevance',
			// Google knows reviews but sent none in some language: seen on 3 of 6 calls on 24.11.2026.
			'partial' => $count > 0 && $empty > 0,
			'fetched' => time(),
		);
	}

	/**
	 * Google's AI summary in the common shape, or null.
	 *
	 * @param array $d Place Details answer.
	 * @return array|null
	 */
	private function summary( $d ) {
		$s    = (array) ( $d['reviewSummary'] ?? array() );
		$text = trim( (string) ( $s['text']['text'] ?? '' ) );
		if ( '' === $text ) {
			return null;
		}
		return array(
			'text'       => $text,
			'lang'       => (string) ( $s['text']['languageCode'] ?? '' ),
			'disclosure' => (string) ( $s['disclosureText']['text'] ?? 'Summarized with Gemini' ),
			'flag_url'   => esc_url_raw( (string) ( $s['flagContentUri'] ?? '' ) ),
		);
	}

	/**
	 * One review in the common shape.
	 *
	 * @param array $r Review from Google.
	 * @return array
	 */
	private function review( $r ) {
		$text     = (array) ( $r['text'] ?? array() );
		$original = (array) ( $r['originalText'] ?? array() );
		$author   = (array) ( $r['authorAttribution'] ?? array() );
		$lang     = (string) ( $text['languageCode'] ?? '' );
		$orig     = (string) ( $original['languageCode'] ?? $lang );
		$time     = isset( $r['publishTime'] ) ? strtotime( (string) $r['publishTime'] ) : 0;
		return array(
			'id'            => (string) ( $r['name'] ?? '' ),
			'rating'        => max( 1, min( 5, (int) ( $r['rating'] ?? 0 ) ) ),
			'text'          => (string) ( $text['text'] ?? '' ),
			'lang'          => $lang,
			'original_text' => (string) ( $original['text'] ?? ( $text['text'] ?? '' ) ),
			'original_lang' => $orig,
			'translated'    => '' !== $lang && '' !== $orig && strtolower( substr( $lang, 0, 2 ) ) !== strtolower( substr( $orig, 0, 2 ) ),
			'time'          => $time ? $time : 0,
			'relative'      => (string) ( $r['relativePublishTimeDescription'] ?? '' ),
			'url'           => esc_url_raw( (string) ( $r['googleMapsUri'] ?? '' ) ),
			'author'        => array(
				'name'  => (string) ( $author['displayName'] ?? '' ),
				'photo' => esc_url_raw( (string) ( $author['photoUri'] ?? '' ) ),
				'url'   => esc_url_raw( (string) ( $author['uri'] ?? '' ) ),
			),
		);
	}

	/**
	 * Asks Google. Errors come back with a sentence a site owner can act on.
	 *
	 * @param string     $path   Path after /v1/.
	 * @param string     $fields Field mask.
	 * @param array|null $body   JSON body (POST) or null (GET).
	 * @param string     $key    Key to use (default: the saved one).
	 * @return array|WP_Error
	 */
	public function request( $path, $fields, $body = null, $key = null ) {
		$key = null === $key ? Devenzi_Reviews_Settings::key() : (string) $key;
		if ( '' === $key ) {
			return new WP_Error( 'devenzi_reviews_key', __( 'No Google API key yet.', 'devenzi-reviews' ) );
		}
		$args = array(
			'timeout' => 10,
			'headers' => array(
				'X-Goog-Api-Key'   => $key,
				'X-Goog-FieldMask' => $fields,
				'Content-Type'     => 'application/json',
			),
		);
		if ( null === $body ) {
			$res = wp_remote_get( self::API . $path, $args );
		} else {
			$args['body'] = wp_json_encode( $body );
			$res          = wp_remote_post( self::API . $path, $args );
		}
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'devenzi_reviews_net', __( 'Google could not be reached. Next try in a few minutes.', 'devenzi-reviews' ), array( 'retry' => true ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		$data = is_array( $data ) ? $data : array();
		if ( 200 === $code ) {
			return $data;
		}
		$msg    = (string) ( $data['error']['message'] ?? '' );
		$status = (string) ( $data['error']['status'] ?? '' );
		$reason = '';
		foreach ( (array) ( $data['error']['details'] ?? array() ) as $detail ) {
			if ( is_array( $detail ) && ! empty( $detail['reason'] ) ) {
				$reason = (string) $detail['reason'];
				break;
			}
		}
		// A key limited to websites or apps: the plugin asks Google from the server, which sends neither – the most
		// common stumbling block with every plugin of this kind, so it gets its own sentence.
		if ( in_array( $reason, array( 'API_KEY_HTTP_REFERRER_BLOCKED', 'API_KEY_ANDROID_APP_BLOCKED', 'API_KEY_IOS_APP_BLOCKED' ), true ) || preg_match( '/Requests from (referer|this (Android|iOS))/i', $msg ) ) {
			return new WP_Error( 'devenzi_reviews_denied', __( 'This key is limited to websites or apps. The plugin asks Google from your server, which counts as neither – under the key\'s application restrictions, choose "None" or "IP addresses", and keep the API restriction to the Places API (New).', 'devenzi-reviews' ), array( 'google' => $msg ) );
		}
		if ( 'API_KEY_IP_ADDRESS_BLOCKED' === $reason || false !== stripos( $msg, 'IP address restriction' ) ) {
			$ip = preg_match( '/IP address of the call \(([0-9a-f.:]+)\)/i', $msg, $m ) ? $m[1] : '';
			return new WP_Error(
				'devenzi_reviews_denied',
				'' !== $ip
					/* translators: %s: IP address of the web server */
					? sprintf( __( 'This key is limited to other IP addresses. Add your server\'s address %s under the key\'s application restrictions.', 'devenzi-reviews' ), $ip )
					: __( 'This key is limited to other IP addresses. Add your server\'s address under the key\'s application restrictions.', 'devenzi-reviews' ),
				array( 'google' => $msg )
			);
		}
		if ( 400 === $code && false !== stripos( $msg, 'API key' ) ) {
			return new WP_Error( 'devenzi_reviews_key', __( 'Google does not accept this API key. Check that it was copied completely.', 'devenzi-reviews' ), array( 'google' => $msg ) );
		}
		if ( 403 === $code || 'PERMISSION_DENIED' === $status ) {
			if ( false !== stripos( $msg, 'billing' ) ) {
				return new WP_Error( 'devenzi_reviews_denied', __( 'The Google Cloud project has no billing account yet. Google needs one for the Places API – the first 1,000 calls a month stay free.', 'devenzi-reviews' ), array( 'google' => $msg ) );
			}
			if ( false !== stripos( $msg, 'not been used' ) || false !== stripos( $msg, 'disabled' ) || false !== stripos( $msg, 'blocked' ) ) {
				return new WP_Error( 'devenzi_reviews_denied', __( 'The key may not use the Places API (New). Turn it on in the project, or allow it in the key\'s API restrictions.', 'devenzi-reviews' ), array( 'google' => $msg ) );
			}
			return new WP_Error( 'devenzi_reviews_denied', __( 'Google refused the request for this key.', 'devenzi-reviews' ), array( 'google' => $msg ) );
		}
		if ( 404 === $code ) {
			return new WP_Error( 'devenzi_reviews_place', __( 'Google does not know this place (any more).', 'devenzi-reviews' ), array( 'google' => $msg ) );
		}
		if ( 429 === $code ) {
			return new WP_Error( 'devenzi_reviews_quota', __( 'The key has reached its limit for now. Next try in a few minutes.', 'devenzi-reviews' ), array( 'retry' => true ) );
		}
		return new WP_Error( 'devenzi_reviews_http', __( 'Google answered with an error. Next try in a few minutes.', 'devenzi-reviews' ), array( 'retry' => $code >= 500, 'google' => $msg ) );
	}
}
