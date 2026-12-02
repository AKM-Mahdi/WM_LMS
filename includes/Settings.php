<?php
/**
 * All settings live in one small option, read once per request.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Settings store.
 */
final class Settings {

	const OPTION = 'wemisc_settings';

	/**
	 * Request cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default values. Types here drive sanitising.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'course_base'      => 'course',
			'lesson_base'      => 'lesson',
			'dashboard_page'   => 0,
			'courses_page'     => 0,
			'dark_mode'        => true,
			'pip'              => true,
			'resume'           => true,
			'notes'            => true,
			'lessons_in_order' => false,
			'email_enrolled'   => true,
			'email_completed'  => true,
			'email_from_name'  => '',
			'email_from'       => '',
			'delete_data'      => false,
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Save a partial set of values. Unknown keys are kept as plain text so
	 * add-ons can store their own settings through the same filter.
	 *
	 * @param array $values Values.
	 * @return array Saved settings.
	 */
	public static function update( array $values ) {
		$current  = self::all();
		$defaults = self::defaults();
		foreach ( $values as $key => $value ) {
			$key = sanitize_key( $key );
			if ( ! array_key_exists( $key, $defaults ) ) {
				$current[ $key ] = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : null;
				continue;
			}
			$type = gettype( $defaults[ $key ] );
			if ( 'boolean' === $type ) {
				$current[ $key ] = (bool) $value;
			} elseif ( 'integer' === $type ) {
				$current[ $key ] = absint( $value );
			} elseif ( 'email_from' === $key ) {
				$current[ $key ] = sanitize_email( $value );
			} elseif ( in_array( $key, array( 'course_base', 'lesson_base' ), true ) ) {
				$current[ $key ] = sanitize_title( $value ) ? sanitize_title( $value ) : $defaults[ $key ];
			} else {
				$current[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		/**
		 * Filter settings before they are saved.
		 *
		 * @param array $current Settings.
		 * @param array $values  Raw submitted values.
		 */
		$current = apply_filters( 'wemisc_sanitize_settings', $current, $values );

		$old = self::all();
		if ( $old['course_base'] !== $current['course_base'] || $old['lesson_base'] !== $current['lesson_base'] ) {
			update_option( 'wemisc_flush_rewrite', 1 );
		}
		update_option( self::OPTION, $current );
		self::$cache = $current;
		return $current;
	}
}
