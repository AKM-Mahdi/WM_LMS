<?php
/**
 * Course grid (block + shortcode).
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS\Frontend;

use Wemisc\LMS\Course;
use Wemisc\LMS\Curriculum;

defined( 'ABSPATH' ) || exit;

/**
 * Courses grid.
 */
final class Courses {

	/**
	 * Render a grid.
	 *
	 * @param array $atts { perPage, columns, category (slug) }.
	 * @return string
	 */
	public static function grid( $atts ) {
		wp_enqueue_style( 'wemisc-front' );
		$atts = wp_parse_args(
			(array) $atts,
			array(
				'perPage'  => 9,
				'columns'  => 3,
				'category' => '',
			)
		);
		$args = array(
			'post_type'      => 'wemisc_course',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 48, (int) $atts['perPage'] ) ),
			'no_found_rows'  => true,
		);
		if ( $atts['category'] ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'wemisc_category',
					'field'    => 'slug',
					'terms'    => sanitize_title( $atts['category'] ),
				),
			);
		}
		$q = new \WP_Query( $args );
		if ( ! $q->posts ) {
			return '<p class="wemisc-empty">' . esc_html__( 'No courses yet.', 'wemisc-lms' ) . '</p>';
		}
		$html = '<div class="wemisc-grid" style="--wemisc-cols:' . (int) $atts['columns'] . '">';
		foreach ( $q->posts as $p ) {
			$curr   = Curriculum::get( $p->ID );
			$levels = get_the_terms( $p, 'wemisc_level' );
			$html  .= '<article class="wemisc-card"><a class="wemisc-thumb" href="' . esc_url( get_permalink( $p ) ) . '">' . get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) ) . '</a><div class="wemisc-card-body">'
				. ( $levels && ! is_wp_error( $levels ) ? '<span class="wemisc-tag">' . esc_html( $levels[0]->name ) . '</span>' : '' )
				. '<h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>'
				/* translators: 1: lessons, 2: length */
				. '<p class="wemisc-muted">' . esc_html( sprintf( _n( '%1$d lesson · %2$s', '%1$d lessons · %2$s', $curr['count'], 'wemisc-lms' ), $curr['count'], Curriculum::human( $curr['duration'] ) ) ) . '</p>'
				. '<div class="wemisc-price">' . Course::price_html( $p->ID ) . '</div>'
				. '</div></article>';
		}
		return $html . '</div>';
	}
}
