<?php
/**
 * "MentalCart cart icon" Elementor widget.
 *
 * Free Elementor has no cart widget, so a header built with it (Hello
 * Elementor and similar) had no way to show the cart without the shortcode.
 * The widget draws the same button as [mentalcart_icon]; size, thickness and
 * background come from Side cart > Cart icon, so every icon on the site
 * looks the same. Loaded only when Elementor registers its widgets.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MentalCart_Elementor_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'mentalcart-cart-icon';
	}

	public function get_title() {
		return esc_html__( 'MentalCart cart icon', 'mentalcart' );
	}

	public function get_icon() {
		return 'eicon-cart';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'cart', 'basket', 'mini cart', 'side cart', 'mentalcart' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_icon',
			array(
				'label' => esc_html__( 'Cart icon', 'mentalcart' ),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => esc_html__( 'Alignment', 'mentalcart' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => esc_html__( 'Left', 'mentalcart' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => esc_html__( 'Center', 'mentalcart' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => esc_html__( 'Right', 'mentalcart' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .mcart-el-icon' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Size, line thickness and background are set once for every cart icon in MentalCart > Side cart > Cart icon.', 'mentalcart' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		echo '<div class="mcart-el-icon" style="display:flex">'
			. MentalCart_Drawer::instance()->icon_html() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
			. '</div>';
	}
}
