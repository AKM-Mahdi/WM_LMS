<?php
/**
 * Student emails: enrolment and course completed.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Emails.
 */
final class Emails {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action(
			'wemisc_enrolled',
			static function ( $user_id, $course_id ) {
				self::send( 'enrolled', $user_id, array( 'course_id' => $course_id ) );
			},
			10,
			2
		);
		add_action(
			'wemisc_course_completed',
			static function ( $user_id, $course_id ) {
				self::send( 'completed', $user_id, array( 'course_id' => $course_id ) );
			},
			10,
			2
		);
	}

	/**
	 * Email triggers with default text. Pro adds triggers and editable templates.
	 *
	 * @return array
	 */
	public static function triggers() {
		return apply_filters(
			'wemisc_email_triggers',
			array(
				'enrolled'  => array(
					'label'   => __( 'Enrolment confirmation', 'wemisc-lms' ),
					/* translators: {course} is replaced with the course title. */
					'subject' => __( 'You are enrolled in {course}', 'wemisc-lms' ),
					'body'    => __( "Hi {student},\n\nYou are now enrolled in {course}. Start learning any time:\n{course_url}\n\nHappy learning!", 'wemisc-lms' ),
				),
				'completed' => array(
					'label'   => __( 'Course completed', 'wemisc-lms' ),
					'subject' => __( 'Congratulations on finishing {course}', 'wemisc-lms' ),
					'body'    => __( "Hi {student},\n\nWell done! You have completed {course}.\n{course_url}", 'wemisc-lms' ),
				),
			)
		);
	}

	/**
	 * Send one email if it is turned on.
	 *
	 * @param string $key     Trigger key.
	 * @param int    $user_id Recipient.
	 * @param array  $data    Placeholders.
	 */
	public static function send( $key, $user_id, array $data ) {
		$triggers = self::triggers();
		$user     = get_userdata( $user_id );
		$setting  = Settings::get( 'email_' . $key );
		if ( ! $user || ! isset( $triggers[ $key ] ) || false === $setting ) {
			return;
		}
		$course = isset( $data['course_id'] ) ? (int) $data['course_id'] : 0;
		$vars   = array(
			'{student}'    => $user->display_name,
			'{course}'     => $course ? get_the_title( $course ) : '',
			'{course_url}' => $course ? get_permalink( $course ) : '',
			'{site}'       => get_bloginfo( 'name' ),
			'{score}'      => isset( $data['score'] ) ? $data['score'] : '',
			'{result}'     => isset( $data['result'] ) ? $data['result'] : '',
		);
		$subject = strtr( $triggers[ $key ]['subject'], $vars );
		$body    = strtr( esc_html( $triggers[ $key ]['body'] ), array_map( 'esc_html', $vars ) );
		$body    = make_clickable( nl2br( $body ) );
		$html    = '<div style="font:15px/1.6 -apple-system,Segoe UI,Roboto,sans-serif;color:#1d2327;max-width:560px;margin:0 auto;padding:24px">' . $body . '<p style="color:#787c82;font-size:13px;margin-top:32px">' . esc_html( get_bloginfo( 'name' ) ) . '</p></div>';

		$from      = Settings::get( 'email_from' );
		$from_name = Settings::get( 'email_from_name' );
		$set_from  = static function () use ( $from ) {
			return $from;
		};
		$set_name  = static function () use ( $from_name ) {
			return $from_name;
		};
		if ( $from ) {
			add_filter( 'wp_mail_from', $set_from );
		}
		if ( $from_name ) {
			add_filter( 'wp_mail_from_name', $set_name );
		}

		wp_mail( $user->user_email, $subject, apply_filters( 'wemisc_email_body', $html, $key, $user_id, $data ), array( 'Content-Type: text/html; charset=UTF-8' ) );

		remove_filter( 'wp_mail_from', $set_from );
		remove_filter( 'wp_mail_from_name', $set_name );
	}
}
