<?php
/**
 * Enrolments (custom table, one row per user + course).
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Enrolment API.
 */
final class Enrolment {

	/**
	 * Request cache of rows, keyed "user:course".
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * Enrolment row or null.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return object|null
	 */
	public static function get( $user_id, $course_id ) {
		global $wpdb;
		$key = (int) $user_id . ':' . (int) $course_id;
		if ( ! array_key_exists( $key, self::$memo ) ) {
			$table              = Install::table( 'enrolments' );
			self::$memo[ $key ] = $user_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND course_id = %d", $user_id, $course_id ) ) : null; // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return self::$memo[ $key ];
	}

	/**
	 * Whether the user can study the course.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool
	 */
	public static function is_enrolled( $user_id, $course_id ) {
		$row = self::get( $user_id, $course_id );
		return $row && in_array( $row->status, array( 'active', 'completed' ), true );
	}

	/**
	 * Enrol a user. Re-activates a cancelled enrolment.
	 *
	 * @param int    $user_id   User.
	 * @param int    $course_id Course.
	 * @param string $source    'free', 'manual' or 'order:123'.
	 * @return bool True if newly enrolled.
	 */
	public static function enrol( $user_id, $course_id, $source = 'free' ) {
		global $wpdb;
		$user_id   = (int) $user_id;
		$course_id = (int) $course_id;
		if ( ! $user_id || 'wemisc_course' !== get_post_type( $course_id ) ) {
			return false;
		}
		$row   = self::get( $user_id, $course_id );
		$table = Install::table( 'enrolments' );
		if ( $row && 'cancelled' !== $row->status ) {
			return false;
		}
		if ( $row ) {
			$wpdb->update( $table, array( 'status' => 'active', 'source' => $source, 'enrolled_at' => current_time( 'mysql', true ) ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array(
					'user_id'     => $user_id,
					'course_id'   => $course_id,
					'status'      => 'active',
					'source'      => substr( sanitize_text_field( $source ), 0, 40 ),
					'enrolled_at' => current_time( 'mysql', true ),
				)
			);
		}
		unset( self::$memo[ $user_id . ':' . $course_id ] );

		/**
		 * Fires when a user is enrolled in a course.
		 *
		 * @param int    $user_id   User.
		 * @param int    $course_id Course.
		 * @param string $source    Source.
		 */
		do_action( 'wemisc_enrolled', $user_id, $course_id, $source );
		return true;
	}

	/**
	 * Cancel an enrolment. Progress is kept so re-enrolling resumes.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 */
	public static function unenrol( $user_id, $course_id ) {
		global $wpdb;
		$wpdb->update( Install::table( 'enrolments' ), array( 'status' => 'cancelled' ), array( 'user_id' => (int) $user_id, 'course_id' => (int) $course_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		unset( self::$memo[ (int) $user_id . ':' . (int) $course_id ] );
		do_action( 'wemisc_unenrolled', (int) $user_id, (int) $course_id );
	}

	/**
	 * Mark completed (called by Progress).
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool True when this call completed it.
	 */
	public static function complete( $user_id, $course_id ) {
		global $wpdb;
		$done = $wpdb->query( $wpdb->prepare( 'UPDATE ' . Install::table( 'enrolments' ) . " SET status = 'completed', completed_at = %s WHERE user_id = %d AND course_id = %d AND status = 'active'", current_time( 'mysql', true ), $user_id, $course_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		unset( self::$memo[ (int) $user_id . ':' . (int) $course_id ] );
		return (bool) $done;
	}

	/**
	 * A user's active and completed enrolments, newest first.
	 *
	 * @param int $user_id User.
	 * @return object[]
	 */
	public static function for_user( $user_id ) {
		global $wpdb;
		$table = Install::table( 'enrolments' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND status IN ('active','completed') ORDER BY enrolled_at DESC", $user_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Student counts for many courses in one query.
	 *
	 * @param int[] $course_ids Course IDs.
	 * @return array course_id => count
	 */
	public static function counts( array $course_ids ) {
		global $wpdb;
		$course_ids = array_filter( array_map( 'intval', $course_ids ) );
		if ( ! $course_ids ) {
			return array();
		}
		$table = Install::table( 'enrolments' );
		$in    = implode( ',', $course_ids );
		$rows  = $wpdb->get_results( "SELECT course_id, COUNT(*) n FROM {$table} WHERE course_id IN ({$in}) AND status IN ('active','completed') GROUP BY course_id" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return wp_list_pluck( $rows, 'n', 'course_id' );
	}
}
