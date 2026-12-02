<?php
/**
 * Lesson progress and course completion.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Progress API.
 */
final class Progress {

	/**
	 * Request cache, keyed "user:course".
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * All progress rows for a user in a course (one query).
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return array lesson_id => { status, position }
	 */
	public static function for_course( $user_id, $course_id ) {
		global $wpdb;
		$key = (int) $user_id . ':' . (int) $course_id;
		if ( ! isset( self::$memo[ $key ] ) ) {
			$table = Install::table( 'progress' );
			$rows  = $user_id ? $wpdb->get_results( $wpdb->prepare( "SELECT lesson_id, status, position FROM {$table} WHERE user_id = %d AND course_id = %d", $user_id, $course_id ), OBJECT_K ) : array(); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

			self::$memo[ $key ] = $rows;
		}
		return self::$memo[ $key ];
	}

	/**
	 * Whether a lesson is complete.
	 *
	 * @param int $user_id   User.
	 * @param int $lesson_id Lesson.
	 * @return bool
	 */
	public static function is_complete( $user_id, $lesson_id ) {
		$rows = self::for_course( $user_id, wp_get_post_parent_id( $lesson_id ) );
		return isset( $rows[ $lesson_id ] ) && 'completed' === $rows[ $lesson_id ]->status;
	}

	/**
	 * Completed lessons and percent for a course.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return array{done: int, total: int, percent: int}
	 */
	public static function summary( $user_id, $course_id ) {
		$ids   = Curriculum::get( $course_id )['lesson_ids'];
		$rows  = self::for_course( $user_id, $course_id );
		$done  = 0;
		foreach ( $ids as $id ) {
			if ( isset( $rows[ $id ] ) && 'completed' === $rows[ $id ]->status ) {
				++$done;
			}
		}
		$total = count( $ids );
		return array(
			'done'    => $done,
			'total'   => $total,
			'percent' => $total ? (int) floor( $done / $total * 100 ) : 0,
		);
	}

	/**
	 * Mark a lesson complete; completes the course when it was the last one.
	 *
	 * @param int $user_id   User.
	 * @param int $lesson_id Lesson.
	 * @return array Summary after the change, plus course_completed flag.
	 */
	public static function complete( $user_id, $lesson_id ) {
		global $wpdb;
		$course_id = (int) wp_get_post_parent_id( $lesson_id );
		$now       = current_time( 'mysql', true );
		$table     = Install::table( 'progress' );
		$already   = self::is_complete( $user_id, $lesson_id );

		$wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (user_id, lesson_id, course_id, status, completed_at, updated_at) VALUES (%d, %d, %d, 'completed', %s, %s) ON DUPLICATE KEY UPDATE status = 'completed', completed_at = IFNULL(completed_at, VALUES(completed_at)), updated_at = VALUES(updated_at)", $user_id, $lesson_id, $course_id, $now, $now ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		unset( self::$memo[ $user_id . ':' . $course_id ] );

		if ( ! $already ) {
			/**
			 * Fires when a student completes a lesson.
			 *
			 * @param int $user_id   User.
			 * @param int $lesson_id Lesson.
			 * @param int $course_id Course.
			 */
			do_action( 'wemisc_lesson_completed', $user_id, $lesson_id, $course_id );
		}

		$summary                     = self::summary( $user_id, $course_id );
		$summary['course_completed'] = false;
		if ( $summary['total'] && $summary['done'] >= $summary['total'] && Enrolment::complete( $user_id, $course_id ) ) {
			$summary['course_completed'] = true;
			/**
			 * Fires when a student completes every lesson in a course.
			 *
			 * @param int $user_id   User.
			 * @param int $course_id Course.
			 */
			do_action( 'wemisc_course_completed', $user_id, $course_id );
		}
		return $summary;
	}

	/**
	 * Save the video resume position (seconds).
	 *
	 * @param int $user_id   User.
	 * @param int $lesson_id Lesson.
	 * @param int $position  Seconds.
	 */
	public static function save_position( $user_id, $lesson_id, $position ) {
		global $wpdb;
		$table = Install::table( 'progress' );
		$now   = current_time( 'mysql', true );
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (user_id, lesson_id, course_id, status, position, updated_at) VALUES (%d, %d, %d, 'started', %d, %s) ON DUPLICATE KEY UPDATE position = VALUES(position), updated_at = VALUES(updated_at)", $user_id, $lesson_id, wp_get_post_parent_id( $lesson_id ), $position, $now ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * First lesson the user has not completed (where "Continue" goes).
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return int Lesson ID or 0.
	 */
	public static function next_lesson( $user_id, $course_id ) {
		$ids  = Curriculum::get( $course_id )['lesson_ids'];
		$rows = self::for_course( $user_id, $course_id );
		foreach ( $ids as $id ) {
			if ( ! isset( $rows[ $id ] ) || 'completed' !== $rows[ $id ]->status ) {
				return $id;
			}
		}
		return $ids ? $ids[0] : 0;
	}
}
