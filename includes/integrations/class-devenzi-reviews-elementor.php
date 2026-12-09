<?php
/**
 * Elementor: the widgets from the studio as an Elementor element ("Devenzi Reviews"). Loaded only when Elementor
 * registers its widgets – without Elementor this file is never read.
 *
 * @package DevenziReviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * The element: choose a widget made in the studio, optionally another layout here.
 */
class Devenzi_Reviews_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Machine name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'devenzi-reviews';
	}

	/**
	 * Name in the panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Devenzi Reviews', 'devenzi-reviews' );
	}

	/**
	 * Icon in the panel.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-rating';
	}

	/**
	 * Where it sits in the panel.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Words the panel search finds it by.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'reviews', 'google', 'rating', 'stars', 'bewertungen', 'testimonials' );
	}

	/**
	 * Styles the element needs.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'devenzi-reviews' );
	}

	/**
	 * Script the element needs.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'devenzi-reviews' );
	}

	/**
	 * The two choices; the look itself is made in the studio.
	 */
	protected function register_controls() {
		$options = array( '' => __( '– Choose a widget –', 'devenzi-reviews' ) );
		foreach ( Devenzi_Reviews_Widgets::all() as $w ) {
			$options[ (string) $w['id'] ] = '' !== $w['title'] ? $w['title'] : '#' . $w['id'];
		}
		$this->start_controls_section( 'reviews', array( 'label' => __( 'Reviews', 'devenzi-reviews' ) ) );
		$this->add_control(
			'widget',
			array(
				'label'   => __( 'Widget', 'devenzi-reviews' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $options,
				'default' => '',
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout here', 'devenzi-reviews' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''         => __( 'As in the studio', 'devenzi-reviews' ),
					'carousel' => __( 'Carousel', 'devenzi-reviews' ),
					'grid'     => __( 'Grid', 'devenzi-reviews' ),
					'list'     => __( 'List', 'devenzi-reviews' ),
					'badge'    => __( 'Badge', 'devenzi-reviews' ),
				),
				'default' => '',
			)
		);
		$this->add_control(
			'studio',
			array(
				'type' => \Elementor\Controls_Manager::RAW_HTML,
				'raw'  => '<a href="' . esc_url( Devenzi_Reviews_Studio::url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Make or change a widget in the studio', 'devenzi-reviews' ) . '</a>',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * The widget, rendered by the same code as block and shortcode. In Elementor's editor the reviews show without
	 * the privacy click, as in the block editor.
	 */
	protected function render() {
		$s  = $this->get_settings_for_display();
		$id = (int) ( $s['widget'] ?? 0 );
		$edit = \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
		if ( ! $id ) {
			if ( $edit ) {
				echo '<p style="padding:16px;border:1px dashed #c3c4c7;text-align:center">' . esc_html__( 'Choose a widget you made in the studio – on the left.', 'devenzi-reviews' ) . '</p>';
			}
			return;
		}
		$over = ! empty( $s['layout'] ) ? array( 'layout' => sanitize_key( $s['layout'] ) ) : array();
		Devenzi_Reviews_Render::$owner_view = $edit;
		echo wp_kses( Devenzi_Reviews_Render::widget( $id, $over ), Devenzi_Reviews_Render::allowed() );
		Devenzi_Reviews_Render::$owner_view = false;
	}
}
