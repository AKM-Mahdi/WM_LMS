<?php
/**
 * Gutenberg blocks and matching shortcodes (for Elementor and classic pages).
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks.
 */
final class Blocks {

	/**
	 * Register blocks and shortcodes.
	 */
	public static function register() {
		wp_register_script(
			'wemisc-blocks-editor',
			WEMISC_LMS_URL . 'assets/js/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			WEMISC_LMS_VERSION,
			true
		);
		wp_register_style( 'wemisc-font', WEMISC_LMS_URL . 'assets/css/font.css', array(), WEMISC_LMS_VERSION );
		wp_register_style( 'wemisc-front', WEMISC_LMS_URL . 'assets/css/front.css', array( 'wemisc-font' ), WEMISC_LMS_VERSION );
		wp_register_style( 'wemisc-app', WEMISC_LMS_URL . 'assets/css/app.css', array( 'wemisc-font' ), WEMISC_LMS_VERSION );

		register_block_type(
			WEMISC_LMS_DIR . 'blocks/courses',
			array(
				'render_callback' => array( Frontend\Courses::class, 'grid' ),
			)
		);
		register_block_type(
			WEMISC_LMS_DIR . 'blocks/dashboard',
			array(
				'render_callback' => array( Frontend\Dashboard::class, 'render' ),
			)
		);

		add_shortcode(
			'wemisc_courses',
			static function ( $atts ) {
				$atts = shortcode_atts(
					array(
						'per_page' => 9,
						'columns'  => 3,
						'category' => '',
					),
					$atts
				);
				return Frontend\Courses::grid(
					array(
						'perPage'  => $atts['per_page'],
						'columns'  => $atts['columns'],
						'category' => $atts['category'],
					)
				);
			}
		);
		add_shortcode( 'wemisc_dashboard', array( Frontend\Dashboard::class, 'render' ) );
	}
}
