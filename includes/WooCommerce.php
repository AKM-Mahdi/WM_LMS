<?php
/**
 * Sell courses through WooCommerce. Optional: free courses work without it.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce bridge.
 */
final class WooCommerce {

	/**
	 * Hooks (only when WooCommerce is loaded).
	 */
	public static function hooks() {
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'enrol_from_order' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'enrol_from_order' ) );
		add_action( 'woocommerce_order_status_refunded', array( __CLASS__, 'unenrol_from_order' ) );
		add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'unenrol_from_order' ) );
		add_filter( 'woocommerce_checkout_registration_required', array( __CLASS__, 'require_account' ) );
	}

	/**
	 * Is WooCommerce active?
	 *
	 * @return bool
	 */
	public static function active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Create or update the course's product.
	 *
	 * @param int    $course_id Course.
	 * @param string $price     Regular price.
	 * @param string $sale      Sale price ('' for none).
	 * @return int Product ID (0 when WooCommerce is missing).
	 */
	public static function sync_product( $course_id, $price, $sale ) {
		if ( ! self::active() ) {
			return 0;
		}
		$product_id = (int) get_post_meta( $course_id, '_wemisc_product_id', true );
		$product    = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product ) {
			$product = new \WC_Product_Simple();
		}
		$product->set_name( get_the_title( $course_id ) );
		$product->set_status( 'publish' );
		$product->set_virtual( true );
		$product->set_sold_individually( true );
		$product->set_regular_price( wc_format_decimal( $price ) );
		$product->set_sale_price( '' === $sale ? '' : wc_format_decimal( $sale ) );
		if ( has_post_thumbnail( $course_id ) ) {
			$product->set_image_id( get_post_thumbnail_id( $course_id ) );
		}
		$product->update_meta_data( '_wemisc_course_id', $course_id );
		$product_id = $product->save();
		update_post_meta( $course_id, '_wemisc_product_id', $product_id );
		return $product_id;
	}

	/**
	 * Product for a course, or null.
	 *
	 * @param int $course_id Course.
	 * @return \WC_Product|null
	 */
	public static function product( $course_id ) {
		if ( ! self::active() ) {
			return null;
		}
		$id = (int) get_post_meta( $course_id, '_wemisc_product_id', true );
		$p  = $id ? wc_get_product( $id ) : null;
		return $p ? $p : null;
	}

	/**
	 * URL that adds the course to the cart and opens checkout.
	 *
	 * @param int $course_id Course.
	 * @return string
	 */
	public static function buy_url( $course_id ) {
		$product = self::product( $course_id );
		return $product ? add_query_arg( 'add-to-cart', $product->get_id(), wc_get_checkout_url() ) : '';
	}

	/**
	 * Course IDs bought in an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return int[]
	 */
	private static function courses_in( $order ) {
		$ids = array();
		foreach ( $order->get_items() as $item ) {
			$course = (int) get_post_meta( $item->get_product_id(), '_wemisc_course_id', true );
			if ( $course ) {
				$ids[] = $course;
			}
		}
		return $ids;
	}

	/**
	 * Enrol the buyer when the order is paid.
	 *
	 * @param int $order_id Order.
	 */
	public static function enrol_from_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->get_user_id() ) {
			return;
		}
		foreach ( self::courses_in( $order ) as $course_id ) {
			Enrolment::enrol( $order->get_user_id(), $course_id, 'order:' . $order_id );
		}
	}

	/**
	 * Remove access when the order that granted it is refunded or cancelled.
	 *
	 * @param int $order_id Order.
	 */
	public static function unenrol_from_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->get_user_id() ) {
			return;
		}
		foreach ( self::courses_in( $order ) as $course_id ) {
			$row = Enrolment::get( $order->get_user_id(), $course_id );
			if ( $row && 'order:' . $order_id === $row->source ) {
				Enrolment::unenrol( $order->get_user_id(), $course_id );
			}
		}
	}

	/**
	 * Buying a course needs an account so the course can be attached to it.
	 *
	 * @param bool $required Current value.
	 * @return bool
	 */
	public static function require_account( $required ) {
		if ( $required || ! WC()->cart ) {
			return $required;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( get_post_meta( $item['product_id'], '_wemisc_course_id', true ) ) {
				return true;
			}
		}
		return $required;
	}
}
