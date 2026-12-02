<?php
/**
 * Activation, tables and upgrades.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Installer.
 */
final class Install {

	const CAPS = array( 'wemisc_manage_courses', 'wemisc_manage_students', 'wemisc_view_reports', 'wemisc_manage_settings' );

	/**
	 * Activation hook.
	 */
	public static function activate() {
		self::run();
		PostTypes::register();

		foreach ( array( 'Beginner', 'Intermediate', 'Advanced', 'All levels' ) as $level ) {
			if ( ! term_exists( $level, 'wemisc_level' ) ) {
				wp_insert_term( $level, 'wemisc_level' );
			}
		}

		$settings = Settings::all();
		if ( empty( $settings['dashboard_page'] ) || ! get_post( $settings['dashboard_page'] ) ) {
			$page = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Student Dashboard', 'wemisc-lms' ),
					'post_content' => '<!-- wp:wemisc/dashboard /-->',
				)
			);
			if ( $page && ! is_wp_error( $page ) ) {
				Settings::update( array( 'dashboard_page' => $page ) );
			}
		}
		update_option( 'wemisc_flush_rewrite', 1 );
	}

	/**
	 * Create or migrate tables and grant capabilities. Safe to run repeatedly.
	 */
	public static function run() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$c = $wpdb->get_charset_collate();
		$p = $wpdb->prefix . 'wemisc_';

		dbDelta(
			"CREATE TABLE {$p}sections (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				course_id bigint(20) unsigned NOT NULL,
				title varchar(255) NOT NULL DEFAULT '',
				sort_order int(11) NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY course_id (course_id)
			) $c;
			CREATE TABLE {$p}enrolments (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				course_id bigint(20) unsigned NOT NULL,
				status varchar(20) NOT NULL DEFAULT 'active',
				source varchar(40) NOT NULL DEFAULT 'free',
				enrolled_at datetime NOT NULL,
				completed_at datetime DEFAULT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY user_course (user_id,course_id),
				KEY course_status (course_id,status),
				KEY enrolled_at (enrolled_at),
				KEY completed_at (completed_at)
			) $c;
			CREATE TABLE {$p}progress (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				lesson_id bigint(20) unsigned NOT NULL,
				course_id bigint(20) unsigned NOT NULL,
				status varchar(20) NOT NULL DEFAULT 'started',
				position int(10) unsigned NOT NULL DEFAULT 0,
				completed_at datetime DEFAULT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY user_lesson (user_id,lesson_id),
				KEY user_course (user_id,course_id),
				KEY updated_at (updated_at),
				KEY completed_at (completed_at)
			) $c;
			CREATE TABLE {$p}notes (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				lesson_id bigint(20) unsigned NOT NULL,
				video_time int(10) unsigned NOT NULL DEFAULT 0,
				text text NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY user_lesson (user_id,lesson_id)
			) $c;"
		);

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::CAPS as $cap ) {
				$admin->add_cap( $cap );
			}
		}

		update_option( 'wemisc_db_version', WEMISC_LMS_DB_VERSION );
	}

	/**
	 * Table name helper.
	 *
	 * @param string $name Short name, e.g. 'enrolments'.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'wemisc_' . $name;
	}
}
