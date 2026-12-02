<?php
/**
 * Course curriculum: sections + lessons, cached as one transient per course.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Curriculum reader / writer.
 */
final class Curriculum {

	/**
	 * Request cache.
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * Full curriculum for a course.
	 *
	 * @param int $course_id Course ID.
	 * @return array{sections: array, lesson_ids: int[], count: int, duration: int}
	 */
	public static function get( $course_id ) {
		$course_id = (int) $course_id;
		if ( isset( self::$memo[ $course_id ] ) ) {
			return self::$memo[ $course_id ];
		}
		$data = get_transient( 'wemisc_curr_' . $course_id );
		if ( ! is_array( $data ) ) {
			$data = self::build( $course_id );
			set_transient( 'wemisc_curr_' . $course_id, $data, WEEK_IN_SECONDS );
		}
		self::$memo[ $course_id ] = $data;
		return $data;
	}

	/**
	 * Build curriculum from the database (3 queries).
	 *
	 * @param int $course_id Course ID.
	 * @return array
	 */
	private static function build( $course_id ) {
		global $wpdb;
		$table    = Install::table( 'sections' );
		$sections = $wpdb->get_results( $wpdb->prepare( "SELECT id, title FROM {$table} WHERE course_id = %d ORDER BY sort_order, id", $course_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$lessons = get_posts(
			array(
				'post_type'              => 'wemisc_lesson',
				'post_parent'            => $course_id,
				'post_status'            => array( 'publish', 'draft', 'private' ),
				'orderby'                => 'menu_order',
				'order'                  => 'ASC',
				'numberposts'            => -1,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		$out = array();
		$map = array();
		foreach ( $sections as $s ) {
			$map[ (int) $s['id'] ] = count( $out );
			$out[]                 = array(
				'id'      => (int) $s['id'],
				'title'   => $s['title'],
				'lessons' => array(),
			);
		}

		$ids      = array();
		$duration = 0;
		foreach ( $lessons as $l ) {
			$sid = (int) get_post_meta( $l->ID, '_wemisc_section', true );
			if ( ! isset( $map[ $sid ] ) ) {
				if ( ! $out ) {
					$out[] = array(
						'id'      => 0,
						'title'   => __( 'Lessons', 'wemisc-lms' ),
						'lessons' => array(),
					);
				}
				$sid         = $out[0]['id'];
				$map[ $sid ] = 0;
			}
			$len  = (string) get_post_meta( $l->ID, '_wemisc_duration', true );
			$secs = self::seconds( $len );

			$out[ $map[ $sid ] ]['lessons'][] = array(
				'id'       => $l->ID,
				'title'    => $l->post_title,
				'status'   => $l->post_status,
				'url'      => get_permalink( $l ),
				'type'     => (string) get_post_meta( $l->ID, '_wemisc_type', true ),
				'source'   => (string) get_post_meta( $l->ID, '_wemisc_video_source', true ),
				'video'    => (string) get_post_meta( $l->ID, '_wemisc_video_url', true ),
				'duration' => $len,
				'preview'  => (bool) get_post_meta( $l->ID, '_wemisc_preview', true ),
			);
			if ( 'publish' === $l->post_status ) {
				$ids[]     = $l->ID;
				$duration += $secs;
			}
		}

		// Lesson IDs in reading order (section order, then lesson order).
		$ordered = array();
		foreach ( $out as $s ) {
			foreach ( $s['lessons'] as $l ) {
				if ( in_array( $l['id'], $ids, true ) ) {
					$ordered[] = $l['id'];
				}
			}
		}

		/**
		 * Filter the curriculum before it is cached. Pro adds quiz IDs here.
		 *
		 * @param array $data      Curriculum.
		 * @param int   $course_id Course.
		 */
		return apply_filters(
			'wemisc_curriculum',
			array(
			'sections'   => $out,
			'lesson_ids' => $ordered,
			'count'      => count( $ordered ),
			'duration'   => $duration,
			),
			$course_id
		);
	}

	/**
	 * Save section titles, section order and lesson placement in one go.
	 *
	 * @param int   $course_id Course ID.
	 * @param array $sections  [ { id, title, lessons: [ids] } ].
	 */
	public static function save( $course_id, array $sections ) {
		global $wpdb;
		$table = Install::table( 'sections' );
		$keep  = array();

		foreach ( array_values( $sections ) as $i => $s ) {
			$sid   = isset( $s['id'] ) ? (int) $s['id'] : 0;
			$title = isset( $s['title'] ) ? sanitize_text_field( $s['title'] ) : '';
			if ( $sid ) {
				$wpdb->update( $table, array( 'title' => $title, 'sort_order' => $i ), array( 'id' => $sid, 'course_id' => $course_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			} else {
				$wpdb->insert( $table, array( 'course_id' => $course_id, 'title' => $title, 'sort_order' => $i ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$sid = (int) $wpdb->insert_id;
			}
			$keep[] = $sid;

			foreach ( array_values( isset( $s['lessons'] ) ? (array) $s['lessons'] : array() ) as $order => $lesson_id ) {
				$lesson = get_post( (int) $lesson_id );
				if ( ! $lesson || 'wemisc_lesson' !== $lesson->post_type ) {
					continue;
				}
				if ( (int) $lesson->post_parent !== $course_id || (int) $lesson->menu_order !== $order ) {
					$wpdb->update( $wpdb->posts, array( 'post_parent' => $course_id, 'menu_order' => $order ), array( 'ID' => $lesson->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					clean_post_cache( $lesson->ID );
				}
				update_post_meta( $lesson->ID, '_wemisc_section', $sid );
			}
		}

		// Remove sections that are no longer listed.
		$existing = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE course_id = %d", $course_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( array_diff( array_map( 'intval', $existing ), $keep ) as $gone ) {
			$wpdb->delete( $table, array( 'id' => $gone ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		self::flush( $course_id );
	}

	/**
	 * Add a section.
	 *
	 * @param int    $course_id Course ID.
	 * @param string $title     Title.
	 * @return int Section ID.
	 */
	public static function add_section( $course_id, $title ) {
		global $wpdb;
		$table = Install::table( 'sections' );
		$max   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(sort_order) FROM {$table} WHERE course_id = %d", $course_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->insert( $table, array( 'course_id' => $course_id, 'title' => sanitize_text_field( $title ), 'sort_order' => $max + 1 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::flush( $course_id );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Lesson by ID from its course curriculum (cached), or null.
	 *
	 * @param int $lesson_id Lesson ID.
	 * @return array|null
	 */
	public static function lesson( $lesson_id ) {
		$course_id = (int) wp_get_post_parent_id( $lesson_id );
		foreach ( self::get( $course_id )['sections'] as $s ) {
			foreach ( $s['lessons'] as $l ) {
				if ( (int) $l['id'] === (int) $lesson_id ) {
					return $l;
				}
			}
		}
		return null;
	}

	/**
	 * "12:30" or "1:02:00" or "15" (minutes) to seconds.
	 *
	 * @param string $len Length.
	 * @return int
	 */
	public static function seconds( $len ) {
		$parts = array_map( 'intval', explode( ':', trim( (string) $len ) ) );
		if ( 1 === count( $parts ) ) {
			return $parts[0] * 60;
		}
		$secs = 0;
		foreach ( $parts as $p ) {
			$secs = $secs * 60 + $p;
		}
		return $secs;
	}

	/**
	 * Seconds to a short label, e.g. "2h 5m".
	 *
	 * @param int $secs Seconds.
	 * @return string
	 */
	public static function human( $secs ) {
		$h = (int) floor( $secs / 3600 );
		$m = (int) round( ( $secs % 3600 ) / 60 );
		/* translators: 1: hours, 2: minutes */
		return $h ? sprintf( __( '%1$dh %2$dm', 'wemisc-lms' ), $h, $m ) : sprintf( __( '%dm', 'wemisc-lms' ), $m ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
	}

	/**
	 * Clear a course's cache.
	 *
	 * @param int $course_id Course ID.
	 */
	public static function flush( $course_id ) {
		unset( self::$memo[ (int) $course_id ] );
		delete_transient( 'wemisc_curr_' . (int) $course_id );
	}

	/**
	 * Clear cache when a lesson is saved.
	 *
	 * @param int $lesson_id Lesson ID.
	 */
	public static function flush_for_lesson( $lesson_id ) {
		self::flush( wp_get_post_parent_id( $lesson_id ) );
	}

	/**
	 * Clean up when posts are deleted for good.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_delete( $post_id ) {
		global $wpdb;
		$type = get_post_type( $post_id );
		if ( 'wemisc_course' === $type ) {
			$wpdb->delete( Install::table( 'sections' ), array( 'course_id' => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::flush( $post_id );
		} elseif ( 'wemisc_lesson' === $type ) {
			self::flush_for_lesson( $post_id );
		}
	}
}
