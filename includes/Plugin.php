<?php
/**
 * Bootstrap. Hooks only; real work lives in classes that autoload on demand.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap.
 */
final class Plugin {

	/**
	 * Wire up hooks. Admin, REST and front-end code are kept apart so a
	 * request only loads the classes it needs.
	 */
	public static function init() {
		if ( get_option( 'wemisc_db_version' ) !== WEMISC_LMS_DB_VERSION ) {
			Install::run();
		}

		add_action( 'init', array( PostTypes::class, 'register' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_action( 'init', array( Blocks::class, 'register' ) );
		add_action( 'rest_api_init', array( Rest\Routes::class, 'register' ) );

		// Course data caches.
		add_action( 'save_post_wemisc_course', array( Curriculum::class, 'flush' ) );
		add_action( 'save_post_wemisc_lesson', array( Curriculum::class, 'flush_for_lesson' ) );
		add_action( 'before_delete_post', array( Curriculum::class, 'on_delete' ) );

		Emails::hooks();

		if ( class_exists( 'WooCommerce' ) || did_action( 'woocommerce_loaded' ) ) {
			WooCommerce::hooks();
		} else {
			add_action( 'woocommerce_loaded', array( WooCommerce::class, 'hooks' ) );
		}
		add_action(
			'before_woocommerce_init',
			static function () {
				if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WEMISC_LMS_FILE, true );
				}
			}
		);

		if ( is_admin() ) {
			Admin\Admin::hooks();
		} else {
			Frontend\Frontend::hooks();
		}

		/**
		 * Fires after Wemisc LMS has loaded. Add-ons (such as Pro) attach here.
		 */
		do_action( 'wemisc_loaded' );
	}

	/**
	 * Flush rewrite rules once after URL bases change or on activation.
	 */
	public static function maybe_flush() {
		if ( get_option( 'wemisc_flush_rewrite' ) ) {
			delete_option( 'wemisc_flush_rewrite' );
			flush_rewrite_rules();
		}
	}
}
