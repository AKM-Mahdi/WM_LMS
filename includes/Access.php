<?php
/**
 * Who may open a lesson.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Access rules.
 */
final class Access {

	/**
	 * Check lesson access.
	 *
	 * Returns '' when allowed, otherwise a reason code: login, enrol, order,
	 * unavailable, or any code an add-on returns.
	 *
	 * @param int      $lesson_id Lesson.
	 * @param int|null $user_id   User (defaults to current).
	 * @return string
	 */
	public static function check( $lesson_id, $user_id = null ) {
		$user_id   = null === $user_id ? get_current_user_id() : (int) $user_id;
		$lesson    = get_post( $lesson_id );
		$course_id = $lesson ? (int) $lesson->post_parent : 0;
		$course    = $course_id ? get_post( $course_id ) : null;
		$reason    = '';

		if ( ! $lesson || ! $course || 'wemisc_lesson' !== $lesson->post_type ) {
			$reason = 'unavailable';
		} elseif ( user_can( $user_id, 'wemisc_manage_courses' ) ) {
			return '';
		} elseif ( 'publish' !== $course->post_status || 'publish' !== $lesson->post_status ) {
			$reason = 'unavailable';
		} elseif ( get_post_meta( $lesson_id, '_wemisc_preview', true ) ) {
			$reason = '';
		} elseif ( ! $user_id ) {
			$reason = 'login';
		} elseif ( ! Enrolment::is_enrolled( $user_id, $course_id ) ) {
			$reason = 'enrol';
		} elseif ( Settings::get( 'lessons_in_order' ) ) {
			$ids = Curriculum::get( $course_id )['lesson_ids'];
			$pos = array_search( (int) $lesson_id, $ids, true );
			if ( $pos && ! Progress::is_complete( $user_id, $ids[ $pos - 1 ] ) ) {
				$reason = 'order';
			}
		}

		/**
		 * Filter lesson access. Return '' to allow, or a reason code to block.
		 * Pro uses this for drip, prerequisites and expiry.
		 *
		 * @param string $reason    '' when allowed.
		 * @param int    $lesson_id Lesson.
		 * @param int    $user_id   User.
		 * @param int    $course_id Course.
		 */
		return (string) apply_filters( 'wemisc_can_access_lesson', $reason, (int) $lesson_id, $user_id, $course_id );
	}

	/**
	 * Message for a reason code.
	 *
	 * @param string $reason Reason.
	 * @return string
	 */
	public static function message( $reason ) {
		$messages = array(
			'login'       => __( 'Please log in to view this lesson.', 'wemisc-lms' ),
			'enrol'       => __( 'Enrol in this course to view this lesson.', 'wemisc-lms' ),
			'order'       => __( 'Complete the previous lesson first.', 'wemisc-lms' ),
			'unavailable' => __( 'This lesson is not available.', 'wemisc-lms' ),
		);
		$messages = apply_filters( 'wemisc_access_messages', $messages );
		return isset( $messages[ $reason ] ) ? $messages[ $reason ] : __( 'This lesson is locked.', 'wemisc-lms' );
	}
}
