<?php
/**
 * Front-end hooks. Assets load only on LMS pages.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS\Frontend;

use Wemisc\LMS\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
final class Frontend {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_filter( 'the_content', array( CoursePage::class, 'filter' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'post_type_archive_link', array( __CLASS__, 'archive_link' ), 10, 2 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
	}

	/**
	 * Lessons open in the full-screen course player.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	public static function template( $template ) {
		if ( is_singular( 'wemisc_lesson' ) ) {
			return WEMISC_LMS_DIR . 'templates/player.php';
		}
		if ( self::is_dashboard() ) {
			return WEMISC_LMS_DIR . 'templates/dashboard.php';
		}
		return $template;
	}

	/**
	 * Register shared assets and enqueue on LMS pages only.
	 */
	public static function assets() {
		if ( self::is_dashboard() || is_singular( 'wemisc_lesson' ) ) {
			add_filter( 'wp_preload_resources', array( __CLASS__, 'preload_font' ) );
		}
		if ( self::is_dashboard() ) {
			wp_enqueue_style( 'wemisc-app' );
			return;
		}
		if ( is_singular( 'wemisc_lesson' ) ) {
			wp_enqueue_style( 'wemisc-app' );
			wp_enqueue_script_module( 'wemisc-player', WEMISC_LMS_URL . 'assets/js/player.js', array( '@wordpress/interactivity' ), WEMISC_LMS_VERSION );
			return;
		}

		if ( is_singular( 'wemisc_course' ) || is_post_type_archive( 'wemisc_course' ) || is_tax( array( 'wemisc_category', 'wemisc_level' ) ) ) {
			wp_enqueue_style( 'wemisc-front' );
		}
	}

	/**
	 * Preload the app font so text does not swap after first paint.
	 *
	 * @param array $resources Resources.
	 * @return array
	 */
	public static function preload_font( $resources ) {
		$resources[] = array(
			'href'        => WEMISC_LMS_URL . 'assets/fonts/bricolage-grotesque-latin.woff2',
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		);
		return $resources;
	}

	/**
	 * Students get the full-screen player and dashboard without the admin bar.
	 *
	 * @param bool $show Show.
	 * @return bool
	 */
	public static function admin_bar( $show ) {
		if ( $show && ! current_user_can( 'edit_posts' ) && ( is_singular( 'wemisc_lesson' ) || self::is_dashboard() ) ) {
			return false;
		}
		return $show;
	}

	/**
	 * Is this the student dashboard page?
	 *
	 * @return bool
	 */
	public static function is_dashboard() {
		$page = (int) Settings::get( 'dashboard_page' );
		return $page && is_page( $page );
	}

	/**
	 * Point the course archive link at the chosen Courses page.
	 *
	 * @param string $link      Link.
	 * @param string $post_type Post type.
	 * @return string
	 */
	public static function archive_link( $link, $post_type ) {
		$page = (int) Settings::get( 'courses_page' );
		return 'wemisc_course' === $post_type && $page ? get_permalink( $page ) : $link;
	}
}
