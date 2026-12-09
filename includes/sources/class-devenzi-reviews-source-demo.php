<?php
/**
 * Sample reviews: two made-up businesses whose reviews look and behave like Google's (five per language, one of them
 * translated, ratings from 2 to 5). For trying the studio without an API key – and for the screenshots.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sample source.
 */
class Devenzi_Reviews_Source_Demo implements Devenzi_Reviews_Source {

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'demo';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Sample reviews', 'devenzi-reviews' );
	}

	/**
	 * Always there.
	 *
	 * @return bool
	 */
	public function ready() {
		return true;
	}

	/**
	 * Made up, so nothing stops keeping them.
	 *
	 * @return bool
	 */
	public function may_store() {
		return true;
	}

	/**
	 * The sample businesses.
	 *
	 * @return array
	 */
	private function places() {
		return array(
			'demo-cafe' => array(
				'name'    => 'Café Lindenblatt',
				'address' => 'Lindenstraße 4, 10969 Berlin',
				'rating'  => 4.7,
				'count'   => 312,
			),
			'demo-bike' => array(
				'name'    => 'Speiche & Kette Fahrradwerkstatt',
				'address' => 'Ottenser Hauptstraße 21, 22765 Hamburg',
				'rating'  => 4.9,
				'count'   => 86,
			),
		);
	}

	/**
	 * Every sample business fits every search – it is a sample.
	 *
	 * @param string $query Ignored.
	 * @param string $lang  Ignored.
	 * @return array
	 */
	public function search( $query, $lang ) {
		$out = array();
		foreach ( $this->places() as $id => $p ) {
			$out[] = array(
				'id'      => $id,
				'name'    => $p['name'],
				'address' => $p['address'],
			);
		}
		return $out;
	}

	/**
	 * Reviews of a sample business.
	 *
	 * @param string   $place_id Id.
	 * @param string[] $langs    Languages.
	 * @return array|WP_Error
	 */
	public function fetch( $place_id, $langs ) {
		$places = $this->places();
		if ( ! isset( $places[ $place_id ] ) ) {
			$place_id = 'demo-cafe';
		}
		$p     = $places[ $place_id ];
		$langs = $langs ? array_values( $langs ) : array( 'de' );
		$all   = 'demo-bike' === $place_id ? $this->bike() : $this->cafe();
		$out   = array();
		foreach ( $all as $i => $r ) {
			// Google answers a language with the reviews written in it; one foreign review comes translated.
			$shown = null;
			if ( in_array( $r['lang'], $langs, true ) ) {
				$shown = array( $r['text'], $r['lang'], false );
			} elseif ( ! empty( $r['tr'] ) ) {
				foreach ( $langs as $l ) {
					if ( isset( $r['tr'][ $l ] ) ) {
						$shown = array( $r['tr'][ $l ], $l, true );
						break;
					}
				}
			}
			if ( ! $shown ) {
				continue;
			}
			$time  = time() - (int) $r['days'] * DAY_IN_SECONDS - $i * 3700;
			$out[] = array(
				'id'            => 'demo/' . $place_id . '/' . $i,
				'rating'        => (int) $r['stars'],
				'text'          => $shown[0],
				'lang'          => $shown[1],
				'original_text' => $r['text'],
				'original_lang' => $r['lang'],
				'translated'    => $shown[2],
				'time'          => $time,
				'relative'      => '',
				'url'           => '',
				'author'        => array(
					'name'  => $r['name'],
					'photo' => '',
					'url'   => '',
				),
			);
		}
		// Language by language, as the parts of a real business come together: the page's language first.
		// The position breaks ties, so the order stays the same on PHP 7.4 too.
		$rank = array_flip( $langs );
		$pos  = array_flip( wp_list_pluck( $out, 'id' ) );
		usort(
			$out,
			static function ( $a, $b ) use ( $rank, $pos ) {
				return ( ( $rank[ $a['lang'] ] ?? 99 ) - ( $rank[ $b['lang'] ] ?? 99 ) ) ?: ( $pos[ $a['id'] ] - $pos[ $b['id'] ] );
			}
		);
		return array(
			'place'   => array(
				'source'      => 'demo',
				'id'          => $place_id,
				'name'        => $p['name'],
				'address'     => $p['address'],
				'rating'      => $p['rating'],
				'count'       => $p['count'],
				'reviews_url' => 'https://www.google.com/maps',
				'write_url'   => 'https://www.google.com/maps',
			),
			'reviews' => $out,
			'summary' => 'demo-cafe' === $place_id ? array(
				'text'       => 'de' === $langs[0]
					? 'Gäste loben den Flat White, hausgemachte Kuchen und das freundliche Team. Am Wochenende kann es voll werden; einige finden die Preise etwas hoch.'
					: 'Guests praise the flat white, the homemade cakes and the friendly team. It gets busy at weekends, and some find the prices a little high.',
				'lang'       => 'de' === $langs[0] ? 'de' : 'en',
				'disclosure' => 'de' === $langs[0] ? 'Mit Gemini zusammengefasst' : 'Summarized with Gemini',
				'flag_url'   => 'https://www.google.com/maps',
			) : null,
			'order'   => 'relevance',
			'partial' => false,
			'fetched' => time(),
		);
	}

	/**
	 * Café reviews.
	 *
	 * @return array
	 */
	private function cafe() {
		return array(
			array(
				'name'  => 'Jana Hoffmann',
				'stars' => 5,
				'days'  => 9,
				'lang'  => 'de',
				'text'  => "Unser Lieblingscafé im Kiez. Der Flat White ist jedes Mal perfekt, und der Rhabarberkuchen am Wochenende ist ein Traum. Das Team merkt sich sogar, wie man seinen Kaffee mag – so fühlt man sich willkommen.\nAm Fenster sitzt man besonders schön, sonntags lieber früh kommen.",
			),
			array(
				'name'  => 'Murat Demir',
				'stars' => 5,
				'days'  => 16,
				'lang'  => 'de',
				'text'  => 'Bestes Frühstück weit und breit. Alles frisch, die Eier auf den Punkt, und das Brot kommt von einer kleinen Bäckerei um die Ecke. Preis-Leistung stimmt.',
			),
			array(
				'name'  => 'Lena K.',
				'stars' => 4,
				'days'  => 23,
				'lang'  => 'de',
				'text'  => 'Sehr gemütlich und freundlich. Am Samstagmittag mussten wir eine Weile auf einen Tisch warten, aber der Chai Latte hat das wieder gutgemacht.',
			),
			array(
				'name'  => 'Thomas Brenner',
				'stars' => 3,
				'days'  => 41,
				'lang'  => 'de',
				'text'  => 'Kaffee gut, Kuchen gut, aber für zwei Stück Kuchen und zwei Cappuccino fast 20 Euro finde ich happig. Der Service war nett.',
			),
			array(
				'name'  => 'Sophie Wagner',
				'stars' => 5,
				'days'  => 58,
				'lang'  => 'de',
				'text'  => 'Hier habe ich mit meinem Laptop einen ganzen verregneten Nachmittag verbracht. WLAN schnell, Steckdosen an fast jedem Platz und niemand schaut schief.',
			),
			array(
				'name'  => 'Emily Carter',
				'stars' => 5,
				'days'  => 12,
				'lang'  => 'en',
				'text'  => 'Lovely little café with the best cinnamon buns I have had in Berlin. Friendly staff who switched to English without blinking. Will be back on my next trip!',
			),
			array(
				'name'  => 'Daniel Okafor',
				'stars' => 4,
				'days'  => 30,
				'lang'  => 'en',
				'text'  => 'Great coffee and a calm place to read. Gets busy around noon, so come early if you want a window seat.',
			),
			array(
				'name'  => 'Hannah Lee',
				'stars' => 5,
				'days'  => 47,
				'lang'  => 'en',
				'text'  => 'The oat milk flat white is superb and the cakes are homemade. Cosy, bright and very clean.',
			),
			array(
				'name'  => 'Marco Ricci',
				'stars' => 5,
				'days'  => 19,
				'lang'  => 'it',
				'text'  => 'Un caffè vero, finalmente! Personale gentilissimo e dolci fatti in casa. Consigliatissimo.',
				'tr'    => array(
					'de' => 'Endlich ein richtiger Kaffee! Sehr freundliches Personal und hausgemachte Kuchen. Sehr zu empfehlen.',
					'en' => 'Finally a real coffee! Very friendly staff and homemade cakes. Highly recommended.',
				),
			),
			array(
				'name'  => 'Peter Schulz',
				'stars' => 2,
				'days'  => 70,
				'lang'  => 'de',
				'text'  => 'Leider war der Kuchen an diesem Tag trocken und die Toilette nicht sauber. Schade, sonst hat es mir hier immer gefallen.',
			),
		);
	}

	/**
	 * Bike workshop reviews.
	 *
	 * @return array
	 */
	private function bike() {
		return array(
			array(
				'name'  => 'Felix Neumann',
				'stars' => 5,
				'days'  => 6,
				'lang'  => 'de',
				'text'  => 'Schaltung am Montag gebracht, Dienstag fertig – und das zu einem fairen Preis. Mir wurde sogar erklärt, wie ich das Schaltauge selbst prüfen kann.',
			),
			array(
				'name'  => 'Aylin Yıldız',
				'stars' => 5,
				'days'  => 14,
				'lang'  => 'de',
				'text'  => 'Ehrliche Beratung: Statt eines neuen Laufrads wurde meins einfach zentriert. So eine Werkstatt wünscht man sich.',
			),
			array(
				'name'  => 'Jonas Peters',
				'stars' => 4,
				'days'  => 27,
				'lang'  => 'de',
				'text'  => 'Gute Arbeit, nur telefonisch schwer zu erreichen. Am besten direkt vorbeikommen.',
			),
			array(
				'name'  => 'Clara Möller',
				'stars' => 5,
				'days'  => 39,
				'lang'  => 'de',
				'text'  => 'Mein altes Hollandrad läuft wieder wie neu. Freundlich, schnell, und der Kaffee während der Wartezeit war ein netter Bonus.',
			),
			array(
				'name'  => 'Ole Hansen',
				'stars' => 5,
				'days'  => 61,
				'lang'  => 'de',
				'text'  => 'Seit Jahren meine Werkstatt. Immer zuverlässig.',
			),
			array(
				'name'  => 'Sarah Mitchell',
				'stars' => 5,
				'days'  => 20,
				'lang'  => 'en',
				'text'  => 'Got a flat on a weekend trip and they fixed it in ten minutes. Super friendly and fair prices.',
			),
		);
	}
}
