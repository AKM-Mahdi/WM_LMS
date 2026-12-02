<?php
/**
 * Course fields (read for the builder, save from the builder).
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Course model.
 */
final class Course {

	/**
	 * Price types. Pro adds subscription etc.
	 *
	 * @return array
	 */
	public static function price_types() {
		return apply_filters(
			'wemisc_price_types',
			array(
				'free'    => __( 'Free', 'wemisc-lms' ),
				'onetime' => __( 'One-time', 'wemisc-lms' ),
			)
		);
	}

	/**
	 * Lines stored as an array meta.
	 *
	 * @param int    $id  Course.
	 * @param string $key Meta key.
	 * @return string[]
	 */
	public static function lines( $id, $key ) {
		$v = get_post_meta( $id, $key, true );
		return is_array( $v ) ? $v : array();
	}

	/**
	 * Is the course paid?
	 *
	 * @param int $id Course.
	 * @return bool
	 */
	public static function is_paid( $id ) {
		return 'free' !== ( get_post_meta( $id, '_wemisc_price_type', true ) ? get_post_meta( $id, '_wemisc_price_type', true ) : 'free' );
	}

	/**
	 * Everything the builder needs.
	 *
	 * @param int $id Course.
	 * @return array
	 */
	public static function data( $id ) {
		$post   = get_post( $id );
		$level  = wp_get_object_terms( $id, 'wemisc_level', array( 'fields' => 'ids' ) );
		$thumb  = get_post_thumbnail_id( $id );
		$status = in_array( $post->post_status, array( 'auto-draft', 'draft' ), true ) ? 'draft' : $post->post_status;
		return array(
			'id'           => $id,
			'title'        => 'auto-draft' === $post->post_status ? '' : $post->post_title,
			'status'       => $status,
			'excerpt'      => $post->post_excerpt,
			'has_content'  => '' !== trim( $post->post_content ),
			'thumbnail'    => $thumb ? array(
				'id'  => $thumb,
				'url' => wp_get_attachment_image_url( $thumb, 'medium' ),
			) : null,
			'intro_video'  => (string) get_post_meta( $id, '_wemisc_intro_video', true ),
			'learn'        => self::lines( $id, '_wemisc_learn' ),
			'requirements' => self::lines( $id, '_wemisc_requirements' ),
			'price_type'   => get_post_meta( $id, '_wemisc_price_type', true ) ? get_post_meta( $id, '_wemisc_price_type', true ) : 'free',
			'price'        => (string) get_post_meta( $id, '_wemisc_price', true ),
			'sale_price'   => (string) get_post_meta( $id, '_wemisc_sale_price', true ),
			'product_id'   => (int) get_post_meta( $id, '_wemisc_product_id', true ),
			'level'        => $level && ! is_wp_error( $level ) ? (int) $level[0] : 0,
			'categories'   => wp_get_object_terms( $id, 'wemisc_category', array( 'fields' => 'ids' ) ),
			'students'     => (int) ( Enrolment::counts( array( $id ) )[ $id ] ?? 0 ),
			'edit_content' => admin_url( 'post.php?post=' . $id . '&action=edit' ),
			'view_url'     => 'publish' === $post->post_status ? get_permalink( $id ) : get_preview_post_link( $id ),
			'sections'     => Curriculum::get( $id )['sections'],
			'extra'        => apply_filters( 'wemisc_course_builder_data', array(), $id ),
		);
	}

	/**
	 * Save builder fields.
	 *
	 * @param int   $id   Course.
	 * @param array $data Fields.
	 * @return array|\WP_Error Saved data.
	 */
	public static function save( $id, array $data ) {
		$post = array( 'ID' => $id );
		if ( isset( $data['title'] ) ) {
			$post['post_title'] = sanitize_text_field( $data['title'] );
		}
		if ( isset( $data['excerpt'] ) ) {
			$post['post_excerpt'] = sanitize_textarea_field( $data['excerpt'] );
		}
		if ( isset( $data['status'] ) && in_array( $data['status'], array( 'draft', 'publish' ), true ) ) {
			$post['post_status'] = $data['status'];
		} elseif ( 'auto-draft' === get_post_status( $id ) ) {
			$post['post_status'] = 'draft';
		}
		$result = wp_update_post( $post, true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( array_key_exists( 'thumbnail', $data ) ) {
			$thumb = is_array( $data['thumbnail'] ) && ! empty( $data['thumbnail']['id'] ) ? (int) $data['thumbnail']['id'] : 0;
			$thumb ? set_post_thumbnail( $id, $thumb ) : delete_post_thumbnail( $id );
		}
		if ( isset( $data['intro_video'] ) ) {
			update_post_meta( $id, '_wemisc_intro_video', esc_url_raw( $data['intro_video'] ) );
		}
		foreach ( array( 'learn' => '_wemisc_learn', 'requirements' => '_wemisc_requirements' ) as $field => $key ) {
			if ( isset( $data[ $field ] ) ) {
				update_post_meta( $id, $key, array_values( array_filter( array_map( 'sanitize_text_field', (array) $data[ $field ] ), 'strlen' ) ) );
			}
		}
		if ( isset( $data['level'] ) ) {
			wp_set_object_terms( $id, $data['level'] ? array( (int) $data['level'] ) : array(), 'wemisc_level' );
		}
		if ( isset( $data['categories'] ) ) {
			wp_set_object_terms( $id, array_map( 'intval', (array) $data['categories'] ), 'wemisc_category' );
		}

		if ( isset( $data['price_type'] ) && array_key_exists( $data['price_type'], self::price_types() ) ) {
			update_post_meta( $id, '_wemisc_price_type', $data['price_type'] );
			$price = isset( $data['price'] ) ? self::money( $data['price'] ) : '';
			$sale  = isset( $data['sale_price'] ) ? self::money( $data['sale_price'] ) : '';
			update_post_meta( $id, '_wemisc_price', $price );
			update_post_meta( $id, '_wemisc_sale_price', $sale );
			if ( 'onetime' === $data['price_type'] && '' !== $price ) {
				WooCommerce::sync_product( $id, $price, $sale );
			}
		}

		if ( isset( $data['sections'] ) && is_array( $data['sections'] ) ) {
			Curriculum::save( $id, $data['sections'] );
		}

		/**
		 * Fires after the course builder saves. Pro saves its panels here.
		 *
		 * @param int   $id   Course.
		 * @param array $data Raw data.
		 */
		do_action( 'wemisc_course_saved', $id, $data );
		Curriculum::flush( $id );
		return self::data( $id );
	}

	/**
	 * Clean a price.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	private static function money( $v ) {
		$v = preg_replace( '/[^0-9.]/', '', (string) $v );
		return '' === $v ? '' : (string) round( (float) $v, 2 );
	}

	/**
	 * Price label for the front end.
	 *
	 * @param int $id Course.
	 * @return string HTML.
	 */
	public static function price_html( $id ) {
		if ( ! self::is_paid( $id ) ) {
			return esc_html__( 'Free', 'wemisc-lms' );
		}
		$product = WooCommerce::product( $id );
		if ( $product ) {
			return wp_kses_post( $product->get_price_html() );
		}
		return esc_html( get_post_meta( $id, '_wemisc_price', true ) );
	}
}
