<?php
/**
 * Where reviews come from. Every source (Google Places today, the Google Business Profile later, own reviews in Pro)
 * answers in the same shape, so the studio and the widgets never know which one they talk to.
 *
 * The shape of fetch():
 *
 *     array(
 *         'place'   => array(
 *             'source'      => 'places',          // Id of the source.
 *             'id'          => 'ChIJ…',           // Id of the place at the source (the only thing Google lets us keep).
 *             'name'        => 'Café Lindenblatt',
 *             'address'     => 'Lindenstraße 4, Berlin',
 *             'rating'      => 4.7,               // Average, one decimal.
 *             'count'       => 312,               // All reviews of the place, not only the ones delivered.
 *             'reviews_url' => 'https://…',       // "All reviews on Google".
 *             'write_url'   => 'https://…',       // "Write a review".
 *         ),
 *         'reviews' => array(
 *             array(
 *                 'id'            => 'places/…/reviews/…',
 *                 'rating'        => 5,
 *                 'text'          => 'Shown text (maybe translated)',
 *                 'lang'          => 'de',
 *                 'original_text' => 'Text as written',
 *                 'original_lang' => 'en',
 *                 'translated'    => true,
 *                 'time'          => 1763000000,   // Unix time it was written.
 *                 'relative'      => 'vor 2 Wochen',
 *                 'url'           => 'https://…',  // The review on Google.
 *                 'author'        => array( 'name' => 'Peter', 'photo' => 'https://…', 'url' => 'https://…' ),
 *             ),
 *         ),
 *         'summary' => array(                    // Google's own AI summary, or null while Google sends none.
 *             'text'        => 'Visitors love …',
 *             'lang'        => 'en',
 *             'disclosure'  => 'Summarized with Gemini', // Google's text; shown as it comes.
 *             'flag_url'    => 'https://…',             // "Report" – Google's page to flag the summary.
 *         ),
 *         'order'   => 'relevance',              // How the source sorted them: relevance|newest.
 *         'partial' => false,                    // True: the source knows reviews but sent none this time.
 *         'fetched' => 1763000000,
 *     )
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * A source of reviews.
 */
interface Devenzi_Reviews_Source {

	/**
	 * Short id, stored in the widget ("places", "demo").
	 *
	 * @return string
	 */
	public function id();

	/**
	 * Name for people.
	 *
	 * @return string
	 */
	public function label();

	/**
	 * Whether it can answer now (e.g. an API key is set).
	 *
	 * @return bool
	 */
	public function ready();

	/**
	 * Whether its reviews may be kept on the site. Google Places: no, only the place id.
	 *
	 * @return bool
	 */
	public function may_store();

	/**
	 * Businesses matching a search.
	 *
	 * @param string $query Name, address or a place id.
	 * @param string $lang  Language of the answer (two letters).
	 * @return array|WP_Error List of array( 'id', 'name', 'address' ).
	 */
	public function search( $query, $lang );

	/**
	 * Rating, links and reviews of a place.
	 *
	 * @param string   $place_id Id at the source.
	 * @param string[] $langs    Languages to ask in. Google answers each with reviews written in that language.
	 * @return array|WP_Error See the shape above.
	 */
	public function fetch( $place_id, $langs );
}
