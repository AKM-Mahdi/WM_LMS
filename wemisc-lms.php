<?php
/**
 * Plugin Name:       Wemisc LMS
 * Plugin URI:        https://wemisc.com/
 * Description:       A fast, complete LMS: course builder, course player, quizzes, student dashboard and WooCommerce selling.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Wemisc
 * Author URI:        https://wemisc.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wemisc-lms
 * Domain Path:       /languages
 *
 * @package Wemisc\LMS
 */

defined( 'ABSPATH' ) || exit;

define( 'WEMISC_LMS_VERSION', '1.0.0' );
define( 'WEMISC_LMS_DB_VERSION', '1' );
define( 'WEMISC_LMS_FILE', __FILE__ );
define( 'WEMISC_LMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEMISC_LMS_URL', plugin_dir_url( __FILE__ ) );

/*
 * Tiny PSR-4 autoloader: Wemisc\LMS\Admin\Menu => includes/Admin/Menu.php.
 * Classes load only when first used, so each request pays for what it needs.
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'Wemisc\\LMS\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$file = WEMISC_LMS_DIR . 'includes/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'Wemisc\\LMS\\Install', 'activate' ) );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'plugins_loaded', array( 'Wemisc\\LMS\\Plugin', 'init' ) );
