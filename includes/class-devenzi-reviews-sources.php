<?php
/**
 * The known sources. Pro and later versions add theirs (Business Profile, own reviews) through the filter.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registry of sources.
 */
class Devenzi_Reviews_Sources {

	/**
	 * Built once per request.
	 *
	 * @var Devenzi_Reviews_Source[]|null
	 */
	private static $all = null;

	/**
	 * All sources by id.
	 *
	 * @return Devenzi_Reviews_Source[]
	 */
	public static function all() {
		if ( null === self::$all ) {
			$list = array(
				new Devenzi_Reviews_Source_Places(),
				new Devenzi_Reviews_Source_Demo(),
			);
			/**
			 * More sources of reviews. Each implements Devenzi_Reviews_Source.
			 *
			 * @param Devenzi_Reviews_Source[] $list Sources.
			 */
			$list      = (array) apply_filters( 'devenzi_reviews_sources', $list );
			self::$all = array();
			foreach ( $list as $source ) {
				if ( $source instanceof Devenzi_Reviews_Source ) {
					self::$all[ $source->id() ] = $source;
				}
			}
		}
		return self::$all;
	}

	/**
	 * One source.
	 *
	 * @param string $id Id.
	 * @return Devenzi_Reviews_Source|null
	 */
	public static function get( $id ) {
		$all = self::all();
		return $all[ $id ] ?? null;
	}
}
