<?php
/**
 * The widget on the page: carousel, grid, list or badge. One renderer for the site, the block editor and the studio.
 *
 * What Google asks for when its reviews are shown (Places policies), all built in:
 * - the author with photo, name and a link to their profile,
 * - a note how the reviews were chosen and sorted (and filtered, if so),
 * - a note on reviews Google translated, with the original one click away,
 * - links to all reviews on Google and to writing one, and "Google Maps" as the source.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * Output.
 */
class Devenzi_Reviews_Render {

	/**
	 * Set while a page builder's editor draws the widget for the site owner: no privacy click there.
	 *
	 * @var bool
	 */
	public static $owner_view = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'devenzi_reviews', array( __CLASS__, 'shortcode' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'elementor' ) );
	}

	/**
	 * The Elementor element – only read when Elementor is there.
	 *
	 * @param object $widgets Elementor's widgets manager.
	 */
	public static function elementor( $widgets ) {
		require_once DEVENZI_REVIEWS_DIR . 'includes/integrations/class-devenzi-reviews-elementor.php';
		$widgets->register( new Devenzi_Reviews_Elementor_Widget() );
	}

	/**
	 * Styles, script and the block.
	 */
	public static function register() {
		wp_register_style( 'devenzi-reviews', DEVENZI_REVIEWS_URL . 'assets/css/reviews.css', array(), DEVENZI_REVIEWS_VERSION );
		wp_register_script( 'devenzi-reviews', DEVENZI_REVIEWS_URL . 'assets/js/reviews.js', array(), DEVENZI_REVIEWS_VERSION, array( 'strategy' => 'defer' ) );
		wp_set_script_translations( 'devenzi-reviews', 'devenzi-reviews', DEVENZI_REVIEWS_DIR . 'languages' );
		register_block_type(
			DEVENZI_REVIEWS_DIR . 'blocks/reviews',
			array( 'render_callback' => array( __CLASS__, 'block' ) )
		);
		$handle = generate_block_asset_handle( 'devenzi-reviews/reviews', 'editorScript' );
		wp_add_inline_script( $handle, 'window.devenziReviewsBlock = ' . wp_json_encode( array( 'studio' => admin_url( 'admin.php?page=' . Devenzi_Reviews_Studio::PAGE ) ) ) . ';', 'before' );
		wp_set_script_translations( $handle, 'devenzi-reviews', DEVENZI_REVIEWS_DIR . 'languages' );
	}

	/**
	 * [devenzi_reviews id="12"], optionally with layout="grid|list|carousel|badge".
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'     => 0,
				'layout' => '',
			),
			$atts,
			'devenzi_reviews'
		);
		return self::widget( (int) $atts['id'], array_filter( array( 'layout' => sanitize_key( $atts['layout'] ) ) ) );
	}

	/**
	 * The block.
	 *
	 * @param array $attrs Attributes.
	 * @return string
	 */
	public static function block( $attrs ) {
		$over = array();
		if ( ! empty( $attrs['layout'] ) ) {
			$over['layout'] = sanitize_key( $attrs['layout'] );
		}
		$html = self::widget( (int) ( $attrs['id'] ?? 0 ), $over );
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * A saved widget.
	 *
	 * @param int   $id   Widget id.
	 * @param array $over Settings that differ here (from the shortcode or block).
	 * @return string
	 */
	public static function widget( $id, $over = array() ) {
		$config = $id ? Devenzi_Reviews_Widgets::get( $id ) : null;
		if ( ! $config ) {
			return self::problem( __( 'This review widget does not exist (any more).', 'devenzi-reviews' ) );
		}
		$config = Devenzi_Reviews_Widgets::sanitize( array_merge( $config, $over ) );
		$data   = Devenzi_Reviews_Store::get( $config['source'], $config['place'], $config['langs'] );
		if ( is_wp_error( $data ) ) {
			return self::problem( $data->get_error_message() );
		}
		wp_enqueue_style( 'devenzi-reviews' );
		wp_enqueue_script( 'devenzi-reviews' );
		return self::html( $config, $data );
	}

	/**
	 * A problem: editors see why, visitors see nothing.
	 *
	 * @param string $text Sentence.
	 * @return string
	 */
	private static function problem( $text ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return '';
		}
		wp_enqueue_style( 'devenzi-reviews' );
		return '<div class="dzr-problem" role="note"><b>' . esc_html__( 'Reviews', 'devenzi-reviews' ) . '</b> ' . esc_html( $text ) . ' <small>' . esc_html__( 'Only people who can edit the site see this.', 'devenzi-reviews' ) . '</small></div>';
	}

	/**
	 * The reviews to show: filtered, sorted, counted.
	 *
	 * @param array $config Settings.
	 * @param array $data   Answer of the source.
	 * @return array
	 */
	public static function pick( $config, $data ) {
		$hidden = array_flip( (array) ( $config['hidden'] ?? array() ) );
		$all    = (array) ( $data['reviews'] ?? array() );
		if ( self::page_only( $config, $data ) ) {
			$page = self::page_lang();
			$all  = array_filter(
				$all,
				function ( $r ) use ( $page ) {
					return self::base( $r['lang'] ) === $page;
				}
			);
		}
		$list   = array_values(
			array_filter(
				$all,
				function ( $r ) use ( $config, $hidden ) {
					return ! isset( $hidden[ (string) $r['id'] ] ) && (int) $r['rating'] >= (int) $config['min_rating'] && '' !== trim( (string) $r['text'] );
				}
			)
		);
		if ( 'newest' === $config['order'] ) {
			usort(
				$list,
				function ( $a, $b ) {
					return (int) $b['time'] - (int) $a['time'];
				}
			);
		} elseif ( 'best' === $config['order'] ) {
			usort(
				$list,
				function ( $a, $b ) {
					return ( (int) $b['rating'] - (int) $a['rating'] ) ?: ( (int) $b['time'] - (int) $a['time'] );
				}
			);
		} elseif ( 'random' === $config['order'] ) {
			// Shuffled anew each day, the same for every visitor that day (pages can be cached).
			$seed = gmdate( 'Y-m-d' ) . '|' . $config['place'];
			usort(
				$list,
				function ( $a, $b ) use ( $seed ) {
					return strcmp( md5( $seed . $a['id'] ), md5( $seed . $b['id'] ) );
				}
			);
		}
		// Pinned reviews first, in the order they were pinned.
		$rank = array_flip( array_values( (array) ( $config['pinned'] ?? array() ) ) );
		if ( $rank ) {
			$front = array();
			$rest  = array();
			foreach ( $list as $r ) {
				if ( isset( $rank[ (string) $r['id'] ] ) ) {
					$front[ $rank[ (string) $r['id'] ] ] = $r;
				} else {
					$rest[] = $r;
				}
			}
			ksort( $front );
			$list = array_merge( array_values( $front ), $rest );
		}
		return array_slice( $list, 0, (int) $config['count'] );
	}

	/**
	 * Language of the page being shown ("de"). Multilingual plugins set the locale per page, so it follows them.
	 *
	 * @return string
	 */
	public static function page_lang() {
		return self::base( get_locale() );
	}

	/**
	 * "de" of "de-DE", "de_DE" or "DE".
	 *
	 * @param string $lang Language code.
	 * @return string
	 */
	private static function base( $lang ) {
		return strtolower( substr( (string) $lang, 0, 2 ) );
	}

	/**
	 * Only reviews in the page's language – when the widget asks for that and Google sent at least one in it
	 * (otherwise all, so the widget never stands empty).
	 *
	 * @param array $config Settings.
	 * @param array $data   Answer of the source.
	 * @return bool
	 */
	public static function page_only( $config, $data ) {
		if ( 'page' !== ( $config['foreign'] ?? 'mark' ) ) {
			return false;
		}
		$page = self::page_lang();
		foreach ( (array) ( $data['reviews'] ?? array() ) as $r ) {
			if ( self::base( $r['lang'] ) === $page ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * How many of the delivered reviews the site owner hid in this widget (ids of reviews no longer delivered do not
	 * count: nothing is hidden by them).
	 *
	 * @param array $config Settings.
	 * @param array $data   Answer of the source.
	 * @return int
	 */
	public static function hidden_count( $config, $data ) {
		$hidden = array_flip( (array) ( $config['hidden'] ?? array() ) );
		$n      = 0;
		foreach ( (array) ( $data['reviews'] ?? array() ) as $r ) {
			if ( isset( $hidden[ (string) $r['id'] ] ) ) {
				++$n;
			}
		}
		return $n;
	}

	/**
	 * The widget's HTML.
	 *
	 * @param array $config Settings (sanitized).
	 * @param array $data   Answer of the source.
	 * @param bool  $studio Shown in the studio (hints for empty states).
	 * @return string
	 */
	public static function html( $config, $data, $studio = false ) {
		$place   = (array) ( $data['place'] ?? array() );
		$reviews = self::pick( $config, $data );
		$classes = array(
			'dzr',
			'dzr--' . $config['layout'],
			'dzr--skin-' . $config['skin'],
			'dzr--card-' . $config['card'],
			'dzr--r-' . $config['radius'],
			'dzr--sh-' . $config['shadow'],
			'dzr--stars-' . $config['stars'],
		);
		if ( 'badge' === $config['layout'] && 'inline' !== $config['float'] ) {
			$classes[] = 'dzr--float dzr--float-' . $config['float'];
		}
		$style = $config['accent'] ? '--dzr-accent:' . $config['accent'] . ';' : '';
		$attrs = ' class="' . esc_attr( implode( ' ', $classes ) ) . '"';
		$attrs .= $style ? ' style="' . esc_attr( $style ) . '"' : '';
		$attrs .= 'carousel' === $config['layout'] && $config['autoplay'] ? ' data-dzr-autoplay="1"' : '';

		if ( 'badge' === $config['layout'] ) {
			return '<div' . $attrs . '>' . self::demo_flag( $place ) . self::badge( $place ) . '</div>';
		}

		$html  = '<section' . $attrs . ' aria-label="' . esc_attr( sprintf( /* translators: %s: business name */ __( 'Google reviews of %s', 'devenzi-reviews' ), $place['name'] ?? '' ) ) . '">';
		$html .= '<div class="dzr-in">';
		$html .= self::demo_flag( $place );
		if ( $config['head'] ) {
			$html .= self::head( $place, $config );
		}
		$html .= self::summary( $data, $config );
		if ( $reviews ) {
			// The carousel can take the keyboard focus (arrow keys scroll it), so it says what it is.
			$list = '<div class="dzr-track"' . ( 'carousel' === $config['layout'] ? ' tabindex="0" role="group" aria-label="' . esc_attr__( 'Reviews – scroll with the arrow keys', 'devenzi-reviews' ) . '"' : '' ) . '>';
			foreach ( $reviews as $r ) {
				$list .= self::card( $r, $config, $studio );
			}
			$list .= '</div>';
			if ( 'carousel' === $config['layout'] ) {
				$list .= self::nav( $config );
			}
			$html .= self::gated( $studio ) ? self::gate( $list, count( $reviews ) ) : $list;
		} elseif ( $studio ) {
			$html .= '<div class="dzr-empty"><b>' . esc_html__( 'No reviews in this selection', 'devenzi-reviews' ) . '</b><span>' . esc_html(
				! empty( $data['partial'] )
					? __( 'Google knows reviews of this place but sent none this time. That happens now and then – the next fetch usually brings them.', 'devenzi-reviews' )
					: __( 'Allow lower ratings or add a language to see more.', 'devenzi-reviews' )
			) . '</span></div>';
		}
		if ( ! $config['head'] ) {
			$html .= self::links( $place, $config, 'dzr-links--foot' );
		}
		$pinned = count( array_intersect( wp_list_pluck( $reviews, 'id' ), (array) ( $config['pinned'] ?? array() ) ) );
		$html  .= self::note( $place, $config, count( $reviews ), self::hidden_count( $config, $data ), self::page_only( $config, $data ), $pinned );
		$html .= '</div></section>';
		return $html;
	}

	/**
	 * Whether the reviews wait for a click here: on the page when the site asks for it – not in the studio and not in
	 * the block editor's preview, where the owner sees the widget as it is.
	 *
	 * @param bool $studio In the studio.
	 * @return bool
	 */
	private static function gated( $studio ) {
		return ! $studio && ! self::$owner_view && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && Devenzi_Reviews_Settings::consent();
	}

	/**
	 * Two clicks: the reviews wait in a template (nothing from Google's servers is loaded) until the visitor agrees –
	 * by the button here or by a cookie banner (see reviews.js). Nothing of them is changed or left out.
	 *
	 * @param string $list The reviews' HTML.
	 * @param int    $n    How many.
	 * @return string
	 */
	private static function gate( $list, $n ) {
		$html  = '<div class="dzr-gate" data-dzr-gate>';
		$html .= '<div class="dzr-gate-box">';
		/* translators: %d: number of reviews */
		$html .= '<p class="dzr-gate-text"><b>' . esc_html( sprintf( _n( '%d review with the authors\' pictures', '%d reviews with the authors\' pictures', $n, 'devenzi-reviews' ), $n ) ) . '</b>';
		$html .= '<span>' . esc_html__( 'Showing them loads the pictures from Google\'s servers, which then see your IP address.', 'devenzi-reviews' ) . '</span></p>';
		$html .= '<div class="dzr-gate-do"><button type="button" class="dzr-btn" data-dzr="consent">' . esc_html__( 'Show the reviews', 'devenzi-reviews' ) . '</button>';
		$html .= '<label class="dzr-gate-keep"><input type="checkbox" data-dzr="keep"> ' . esc_html__( 'Always show them on this site', 'devenzi-reviews' ) . '</label></div>';
		$html .= '</div>';
		$html .= '<template class="dzr-gated">' . $list . '</template>';
		return $html . '</div>';
	}

	/**
	 * Sample data must never pass as real reviews on a page.
	 *
	 * @param array $place Place.
	 * @return string
	 */
	private static function demo_flag( $place ) {
		if ( 'demo' !== ( $place['source'] ?? '' ) ) {
			return '';
		}
		return '<p class="dzr-demo">' . esc_html__( 'Sample reviews – not real. Choose your business in the studio.', 'devenzi-reviews' ) . '</p>';
	}

	/**
	 * Rating as a number in the site's format ("4,7" / "4.7").
	 *
	 * @param float $rating Rating.
	 * @return string
	 */
	private static function num( $rating ) {
		return number_format_i18n( (float) $rating, 1 );
	}

	/**
	 * Five stars, filled as far as the rating goes.
	 *
	 * @param float  $rating Rating.
	 * @param string $size   s|m|l.
	 * @return string
	 */
	public static function stars( $rating, $size = 'm' ) {
		$pct   = max( 0, min( 100, (float) $rating / 5 * 100 ) );
		$path  = 'M12 2.6l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.4 6.1 20.7l1.3-6.6L2.5 9.5l6.6-.8z';
		$stars = '';
		for ( $i = 0; $i < 5; $i++ ) {
			$stars .= '<path transform="translate(' . ( $i * 24 ) . ' 0)" d="' . $path . '"/>';
		}
		$svg = '<svg viewBox="0 0 120 24" aria-hidden="true" focusable="false">' . $stars . '</svg>';
		/* translators: %s: rating like 4.7 */
		$label = sprintf( __( '%s out of 5 stars', 'devenzi-reviews' ), self::num( $rating ) );
		return '<span class="dzr-stars dzr-stars--' . esc_attr( $size ) . '" role="img" aria-label="' . esc_attr( $label ) . '"><span class="dzr-stars-off">' . $svg . '</span><span class="dzr-stars-on" style="width:' . esc_attr( round( $pct, 1 ) ) . '%">' . $svg . '</span></span>';
	}

	/**
	 * "312 reviews".
	 *
	 * @param int $count Count.
	 * @return string
	 */
	private static function count_text( $count ) {
		/* translators: %s: number of reviews */
		return sprintf( _n( '%s review', '%s reviews', (int) $count, 'devenzi-reviews' ), number_format_i18n( (int) $count ) );
	}

	/**
	 * Head: name, rating, count and the two links.
	 *
	 * @param array $place  Place.
	 * @param array $config Settings.
	 * @return string
	 */
	private static function head( $place, $config ) {
		$html  = '<div class="dzr-head">';
		$html .= '<div class="dzr-score"><b class="dzr-num">' . esc_html( self::num( $place['rating'] ?? 0 ) ) . '</b>';
		$html .= '<div class="dzr-score-side">' . self::stars( $place['rating'] ?? 0, 'm' );
		$html .= '<span class="dzr-count">' . esc_html( self::count_text( $place['count'] ?? 0 ) ) . ' · <span class="dzr-on" translate="no">Google</span></span></div></div>';
		$html .= '<div class="dzr-head-text"><span class="dzr-name">' . esc_html( $place['name'] ?? '' ) . '</span></div>';
		$html .= self::links( $place, $config, 'dzr-links--head' );
		$html .= '</div>';
		return $html;
	}

	/**
	 * "Write a review" and "All reviews on Google".
	 *
	 * @param array  $place  Place.
	 * @param array  $config Settings.
	 * @param string $class  Extra class.
	 * @return string
	 */
	private static function links( $place, $config, $class ) {
		$html = '<div class="dzr-links ' . esc_attr( $class ) . '">';
		if ( $config['write'] && ! empty( $place['write_url'] ) ) {
			$html .= '<a class="dzr-btn" href="' . esc_url( $place['write_url'] ) . '" target="_blank" rel="noopener">' . self::icon( 'pen' ) . esc_html__( 'Write a review', 'devenzi-reviews' ) . '</a>';
		}
		if ( ! empty( $place['reviews_url'] ) ) {
			$html .= '<a class="dzr-more" href="' . esc_url( $place['reviews_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'All reviews on Google', 'devenzi-reviews' ) . self::icon( 'out' ) . '</a>';
		}
		return $html . '</div>';
	}

	/**
	 * Google's AI summary of the reviews, when Google sends one: its text, Google's disclosure ("Summarized with
	 * Gemini") as it comes, and Google's link to report it. Nothing when there is none – the widget looks complete
	 * without it.
	 *
	 * @param array $data   Answer of the source.
	 * @param array $config Settings.
	 * @return string
	 */
	private static function summary( $data, $config ) {
		$s = isset( $data['summary'] ) && is_array( $data['summary'] ) ? $data['summary'] : null;
		if ( ! $config['summary'] || ! $s || '' === trim( (string) ( $s['text'] ?? '' ) ) ) {
			return '';
		}
		$html  = '<div class="dzr-sum"' . ( ! empty( $s['lang'] ) ? ' lang="' . esc_attr( $s['lang'] ) . '"' : '' ) . '>';
		$html .= '<p class="dzr-sum-text">' . self::icon( 'spark' ) . '<span>' . esc_html( $s['text'] ) . '</span></p>';
		$html .= '<p class="dzr-sum-foot"><span class="dzr-sum-by">' . esc_html( $s['disclosure'] ?? 'Summarized with Gemini' ) . '</span>';
		if ( ! empty( $s['flag_url'] ) ) {
			$html .= '<a class="dzr-sum-flag" href="' . esc_url( $s['flag_url'] ) . '" target="_blank" rel="noopener nofollow">' . esc_html__( 'Report', 'devenzi-reviews' ) . '</a>';
		}
		return $html . '</p></div>';
	}

	/**
	 * One review.
	 *
	 * @param array $r      Review.
	 * @param array $config Settings.
	 * @param bool  $studio In the studio: the card carries its id, so it can be hidden there.
	 * @return string
	 */
	private static function card( $r, $config, $studio = false ) {
		$author = (array) $r['author'];
		$name   = '' !== trim( (string) $author['name'] ) ? (string) $author['name'] : __( 'Google user', 'devenzi-reviews' );
		$link   = ! empty( $author['url'] ) ? esc_url( $author['url'] ) : '';
		$open   = $link ? '<a href="' . $link . '" target="_blank" rel="noopener nofollow" class="dzr-author-link">' : '<span class="dzr-author-link">';
		$close  = $link ? '</a>' : '</span>';
		if ( ! empty( $author['photo'] ) ) {
			$avatar = '<img class="dzr-avatar" src="' . esc_url( $author['photo'] ) . '" alt="" width="40" height="40" loading="lazy" decoding="async" referrerpolicy="no-referrer">';
		} else {
			$hue    = hexdec( substr( md5( $name ), 0, 2 ) ) * 360 / 255;
			$letter = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $name, 0, 1 ) ) : strtoupper( substr( $name, 0, 1 ) );
			$avatar = '<span class="dzr-avatar dzr-avatar--letter" style="--dzr-h:' . esc_attr( (int) $hue ) . '" aria-hidden="true">' . esc_html( $letter ) . '</span>';
		}
		$when = '';
		if ( $config['date'] ) {
			// Our own words in the page's language first: Google writes its "2 weeks ago" in the language of the query,
			// so a review fetched in English would say so on a German page.
			$rel  = $r['time'] ? sprintf( /* translators: %s: time span like "2 weeks" */ __( '%s ago', 'devenzi-reviews' ), human_time_diff( (int) $r['time'] ) ) : (string) $r['relative'];
			$when = $rel ? '<time class="dzr-when"' . ( $r['time'] ? ' datetime="' . esc_attr( gmdate( 'c', (int) $r['time'] ) ) . '"' : '' ) . '>' . esc_html( $rel ) . '</time>' : '';
		}
		$html  = '<article class="dzr-card"' . ( $studio ? ' data-review="' . esc_attr( $r['id'] ) . '"' : '' ) . '>';
		$html .= '<div class="dzr-author">' . $open . $avatar . '<span class="dzr-who"><span class="dzr-author-name">' . esc_html( $name ) . '</span>' . $when . '</span>' . $close . self::lang_mark( $r ) . '</div>';
		$html .= self::stars( $r['rating'], 's' );
		$html .= '<div class="dzr-text dzr-text--' . esc_attr( $config['text'] ) . '"' . ( $r['lang'] ? ' lang="' . esc_attr( $r['lang'] ) . '"' : '' ) . '>' . wpautop( esc_html( $r['text'] ) ) . '</div>';
		if ( ! empty( $r['translated'] ) ) {
			$langs = Devenzi_Reviews_Widgets::languages();
			$from  = $langs[ substr( (string) $r['original_lang'], 0, 2 ) ] ?? strtoupper( (string) $r['original_lang'] );
			$html .= '<details class="dzr-tr"><summary>' . self::icon( 'lang' ) . esc_html(
				/* translators: %s: language name, e.g. Italiano */
				sprintf( __( 'Translated by Google from %s · Show original', 'devenzi-reviews' ), $from )
			) . '</summary><div class="dzr-tr-text" lang="' . esc_attr( $r['original_lang'] ) . '">' . wpautop( esc_html( $r['original_text'] ) ) . '</div></details>';
		}
		$html .= '</article>';
		return $html;
	}

	/**
	 * A quiet mark on a review written in another language than the page ("FR"), so a visitor can place it. Reviews
	 * Google translated carry their own note instead. Screen readers hear the name of the language.
	 *
	 * @param array $r Review.
	 * @return string
	 */
	private static function lang_mark( $r ) {
		$lang = self::base( $r['lang'] ?? '' );
		if ( '' === $lang || ! preg_match( '/^[a-z]{2}$/', $lang ) || $lang === self::page_lang() ) {
			return '';
		}
		$langs = Devenzi_Reviews_Widgets::languages();
		$name  = $langs[ $lang ] ?? strtoupper( $lang );
		return '<span class="dzr-lang" lang="' . esc_attr( $lang ) . '"><span aria-hidden="true">' . esc_html( strtoupper( $lang ) ) . '</span><span class="dzr-sr">' . esc_html( $name ) . '</span></span>';
	}

	/**
	 * Previous, next and pause for the carousel (pause only when it moves by itself).
	 *
	 * @param array $config Settings.
	 * @return string
	 */
	private static function nav( $config ) {
		$html  = '<div class="dzr-nav" hidden>';
		$html .= '<button type="button" class="dzr-nav-btn" data-dzr="prev" aria-label="' . esc_attr__( 'Previous reviews', 'devenzi-reviews' ) . '">' . self::icon( 'left' ) . '</button>';
		$html .= '<button type="button" class="dzr-nav-btn" data-dzr="next" aria-label="' . esc_attr__( 'Next reviews', 'devenzi-reviews' ) . '">' . self::icon( 'right' ) . '</button>';
		if ( $config['autoplay'] ) {
			$html .= '<button type="button" class="dzr-nav-btn" data-dzr="pause" aria-pressed="false" aria-label="' . esc_attr__( 'Pause', 'devenzi-reviews' ) . '">' . self::icon( 'pause' ) . '</button>';
		}
		return $html . '</div>';
	}

	/**
	 * How the reviews were chosen, and where they come from.
	 *
	 * @param array $place  Place.
	 * @param array $config Settings.
	 * @param int   $shown  Reviews shown.
	 * @param int   $hidden Reviews the site owner hid (Google asks to say so when reviews are filtered).
	 * @param bool  $page   Only reviews in the page's language.
	 * @param int   $pinned Reviews the site owner put first (also a selection Google and consumer law want named).
	 * @return string
	 */
	private static function note( $place, $config, $shown, $hidden = 0, $page = false, $pinned = 0 ) {
		$parts = array();
		if ( $shown ) {
			if ( 'newest' === $config['order'] ) {
				$parts[] = __( 'Newest first', 'devenzi-reviews' );
			} elseif ( 'best' === $config['order'] ) {
				$parts[] = __( 'Highest rating first', 'devenzi-reviews' );
			} elseif ( 'random' === $config['order'] ) {
				$parts[] = __( 'Random order, new every day', 'devenzi-reviews' );
			} else {
				$parts[] = __( 'Selected by Google as most relevant', 'devenzi-reviews' );
			}
			if ( $config['min_rating'] ) {
				/* translators: %d: 4 or 5 */
				$parts[] = sprintf( _n( 'only %d star', 'only %d stars or more', (int) $config['min_rating'], 'devenzi-reviews' ), (int) $config['min_rating'] );
			}
			if ( $page ) {
				$langs = Devenzi_Reviews_Widgets::languages();
				/* translators: %s: language name in that language, e.g. Deutsch */
				$parts[] = sprintf( __( 'only reviews in %s', 'devenzi-reviews' ), $langs[ self::page_lang() ] ?? strtoupper( self::page_lang() ) );
			}
			if ( $pinned ) {
				/* translators: %d: number of reviews */
				$parts[] = sprintf( _n( '%d review put first by the site owner', '%d reviews put first by the site owner', $pinned, 'devenzi-reviews' ), $pinned );
			}
			if ( $hidden ) {
				/* translators: %d: number of reviews */
				$parts[] = sprintf( _n( 'Selected by the site owner: %d review hidden', 'Selected by the site owner: %d reviews hidden', $hidden, 'devenzi-reviews' ), $hidden );
			}
			if ( ! empty( $place['count'] ) && $shown < (int) $place['count'] ) {
				/* translators: 1: reviews shown, 2: all reviews */
				$parts[] = sprintf( __( '%1$s of %2$s reviews', 'devenzi-reviews' ), number_format_i18n( $shown ), number_format_i18n( (int) $place['count'] ) );
			}
		}
		$html  = '<p class="dzr-note">';
		$html .= esc_html( implode( ' · ', $parts ) );
		$html .= ( $parts ? ' · ' : '' ) . '<a href="https://support.google.com/contributionpolicy/answer/7400114" target="_blank" rel="noopener">' . esc_html__( 'How Google checks reviews', 'devenzi-reviews' ) . '</a>';
		// Google Maps attribution at the bottom edge of the widget, the same in every style (see reviews.css).
		$html .= '<span class="dzr-attr" translate="no">Google Maps</span>';
		return $html . '</p>';
	}

	/**
	 * The badge: rating, stars and count; a click opens all reviews on Google.
	 *
	 * @param array $place Place.
	 * @return string
	 */
	private static function badge( $place ) {
		$url  = ! empty( $place['reviews_url'] ) ? $place['reviews_url'] : '';
		$tag  = $url ? 'a' : 'div';
		$href = $url ? ' href="' . esc_url( $url ) . '" target="_blank" rel="noopener"' : '';
		/* translators: %s: business name */
		$label = sprintf( __( 'Google reviews of %s', 'devenzi-reviews' ), $place['name'] ?? '' );
		$html  = '<' . $tag . ' class="dzr-badge"' . $href . ' aria-label="' . esc_attr( $label . ': ' . self::num( $place['rating'] ?? 0 ) . ' / 5, ' . self::count_text( $place['count'] ?? 0 ) ) . '">';
		// Google Maps attribution (Places policies): near the edge, Roboto or the theme's sans, 400, grey or white.
		$html .= '<span class="dzr-badge-g dzr-attr" translate="no">Google Maps</span>';
		$html .= '<span class="dzr-badge-main" aria-hidden="true"><b class="dzr-num">' . esc_html( self::num( $place['rating'] ?? 0 ) ) . '</b>' . self::stars( $place['rating'] ?? 0, 's' ) . '</span>';
		$html .= '<span class="dzr-badge-count" aria-hidden="true">' . esc_html( self::count_text( $place['count'] ?? 0 ) ) . '</span>';
		$html .= '</' . $tag . '>';
		return $html;
	}

	/**
	 * Tags and attributes the widget uses – for wp_kses() where its HTML is printed outside the renderer.
	 *
	 * @return array
	 */
	public static function allowed() {
		$common = array(
			'class'       => true,
			'style'       => true,
			'lang'        => true,
			'role'        => true,
			'aria-label'  => true,
			'aria-hidden' => true,
			'aria-pressed' => true,
			'translate'   => true,
			'tabindex'    => true,
			'hidden'      => true,
			'data-dzr'    => true,
			'data-dzr-autoplay' => true,
			'data-review' => true,
			'data-dzr-gate' => true,
		);
		$tags   = array();
		foreach ( array( 'div', 'section', 'article', 'span', 'p', 'b', 'small', 'details', 'summary', 'button', 'a', 'img', 'time', 'br', 'template', 'label', 'input' ) as $tag ) {
			$tags[ $tag ] = $common;
		}
		$tags['a']      += array( 'href' => true, 'target' => true, 'rel' => true );
		$tags['img']    += array( 'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true, 'decoding' => true, 'referrerpolicy' => true );
		$tags['time']   += array( 'datetime' => true );
		$tags['button'] += array( 'type' => true );
		$tags['input']  += array( 'type' => true );
		$tags['svg']     = array( 'class' => true, 'viewbox' => true, 'aria-hidden' => true, 'focusable' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true );
		$tags['path']    = array( 'd' => true, 'transform' => true );
		$tags['rect']    = array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true );
		$tags['circle']  = array( 'cx' => true, 'cy' => true, 'r' => true );
		return $tags;
	}

	/**
	 * Small line icons.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'pen'   => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M14 6l4 4"/>',
			'out'   => '<path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
			'left'  => '<path d="M15 5l-7 7 7 7"/>',
			'right' => '<path d="M9 5l7 7-7 7"/>',
			'pause' => '<path d="M9 5v14M15 5v14"/>',
			'lang'  => '<path d="M4 5h8M8 3v2M6 5c0 4 3 7 6 8M10 5c0 3-3 7-6 8"/><path d="M13 21l4-9 4 9M14.5 18h5"/>',
			'spark' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 15l.7 2.3L22 18l-2.3.7L19 21l-.7-2.3L16 18l2.3-.7z"/>',
		);
		return '<svg class="dzr-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $paths[ $name ] ?? '' ) . '</svg>';
	}
}
