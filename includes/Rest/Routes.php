<?php
/**
 * REST API (namespace wemisc-lms/v1).
 *
 * Admin routes need a wemisc_* capability. Student routes need a login and
 * lesson access. Cookie auth means every call also carries the wp_rest nonce.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS\Rest;

use Wemisc\LMS\Access;
use Wemisc\LMS\Course;
use Wemisc\LMS\Curriculum;
use Wemisc\LMS\Emails;
use Wemisc\LMS\Enrolment;
use Wemisc\LMS\Install;
use Wemisc\LMS\Progress;
use Wemisc\LMS\Settings;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Routes.
 */
final class Routes {

	const NS = 'wemisc-lms/v1';

	/**
	 * Register routes.
	 */
	public static function register() {
		$courses  = self::cap( 'wemisc_manage_courses' );
		$students = self::cap( 'wemisc_manage_students' );
		$id       = '(?P<id>\d+)';

		$routes = array(
			// Admin.
			array( 'courses/' . $id, 'GET', 'course_get', $courses ),
			array( 'courses/' . $id, 'POST', 'course_save', $courses ),
			array( 'courses/' . $id . '/sections', 'POST', 'section_add', $courses ),
			array( 'courses/' . $id . '/lessons', 'POST', 'lesson_add', $courses ),
			array( 'lessons/' . $id, 'GET', 'lesson_get', $courses ),
			array( 'lessons/' . $id, 'POST', 'lesson_save', $courses ),
			array( 'lessons/' . $id, 'DELETE', 'lesson_delete', $courses ),
			array( 'students', 'GET', 'students', $students ),
			array( 'students/' . $id, 'GET', 'student', $students ),
			array( 'enrolments', 'POST', 'enrol', $students ),
			array( 'enrolments', 'DELETE', 'unenrol', $students ),
			array( 'settings', 'GET', 'settings_get', self::cap( 'wemisc_manage_settings' ) ),
			array( 'settings', 'POST', 'settings_save', self::cap( 'wemisc_manage_settings' ) ),
			// Student.
			array( 'lessons/' . $id . '/complete', 'POST', 'complete', array( __CLASS__, 'can_lesson' ) ),
			array( 'lessons/' . $id . '/position', 'POST', 'position', array( __CLASS__, 'can_lesson' ) ),
			array( 'lessons/' . $id . '/notes', 'GET', 'notes', array( __CLASS__, 'can_lesson' ) ),
			array( 'lessons/' . $id . '/notes', 'POST', 'note_add', array( __CLASS__, 'can_lesson' ) ),
			array( 'notes/' . $id, 'DELETE', 'note_delete', 'is_user_logged_in' ),
			array( 'courses/' . $id . '/enrol', 'POST', 'enrol_self', 'is_user_logged_in' ),
		);

		foreach ( $routes as $r ) {
			register_rest_route(
				self::NS,
				'/' . $r[0],
				array(
					'methods'             => $r[1],
					'callback'            => array( __CLASS__, $r[2] ),
					'permission_callback' => $r[3],
				)
			);
		}

		/**
		 * Register more routes under the same namespace (Pro).
		 */
		do_action( 'wemisc_rest_routes', self::NS );
	}

	/**
	 * Capability permission callback.
	 *
	 * @param string $cap Capability.
	 * @return callable
	 */
	private static function cap( $cap ) {
		return static function () use ( $cap ) {
			return current_user_can( $cap );
		};
	}

	/**
	 * Student may use this lesson.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return bool|WP_Error
	 */
	public static function can_lesson( WP_REST_Request $req ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$reason = Access::check( (int) $req['id'] );
		return '' === $reason ? true : new WP_Error( 'wemisc_' . $reason, Access::message( $reason ), array( 'status' => 403 ) );
	}

	/**
	 * Course ID from the request, validated.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return int|WP_Error
	 */
	private static function course_id( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		return 'wemisc_course' === get_post_type( $id ) ? $id : new WP_Error( 'wemisc_not_found', __( 'Course not found.', 'wemisc-lms' ), array( 'status' => 404 ) );
	}

	/* ---------- Courses ---------- */

	/**
	 * GET courses/{id}.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function course_get( WP_REST_Request $req ) {
		$id = self::course_id( $req );
		return is_wp_error( $id ) ? $id : Course::data( $id );
	}

	/**
	 * POST courses/{id}: fields + curriculum in one call.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function course_save( WP_REST_Request $req ) {
		$id = self::course_id( $req );
		return is_wp_error( $id ) ? $id : Course::save( $id, (array) $req->get_json_params() );
	}

	/**
	 * POST courses/{id}/sections.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function section_add( WP_REST_Request $req ) {
		$id = self::course_id( $req );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$title = (string) $req['title'];
		return array(
			'id'      => Curriculum::add_section( $id, '' !== $title ? $title : __( 'New chapter', 'wemisc-lms' ) ),
			'title'   => sanitize_text_field( $title ),
			'lessons' => array(),
		);
	}

	/**
	 * POST courses/{id}/lessons: create a lesson from the "+ Lesson" popup.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function lesson_add( WP_REST_Request $req ) {
		$course = self::course_id( $req );
		if ( is_wp_error( $course ) ) {
			return $course;
		}
		$types = \Wemisc\LMS\PostTypes::lesson_types();
		$type  = isset( $types[ $req['type'] ] ) ? $req['type'] : 'video';
		$id    = wp_insert_post(
			array(
				'post_type'    => 'wemisc_lesson',
				'post_status'  => 'publish',
				'post_title'   => sanitize_text_field( (string) $req['title'] ),
				// Text lessons can be written in the popup; same HTML rules as post content.
				'post_content' => 'text' === $type ? wp_kses_post( (string) $req['content'] ) : '',
				'post_parent'  => $course,
				'menu_order'   => 999,
				'meta_input'   => array(
					'_wemisc_section'      => (int) $req['section_id'],
					'_wemisc_type'         => $type,
					'_wemisc_video_source' => in_array( $req['source'], array( 'youtube', 'vimeo', 'url' ), true ) ? $req['source'] : 'youtube',
					'_wemisc_video_url'    => esc_url_raw( (string) $req['url'] ),
					'_wemisc_duration'     => sanitize_text_field( (string) $req['duration'] ),
					'_wemisc_preview'      => (bool) $req['preview'],
				),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		Curriculum::flush( $course );
		return Curriculum::lesson( $id );
	}

	/**
	 * Blocks the popup's text editor can show and save without losing anything.
	 */
	const SIMPLE_BLOCKS = array( 'core/paragraph', 'core/heading', 'core/list', 'core/list-item', 'core/quote', 'core/image' );

	/**
	 * Can the popup edit this content? Yes for plain HTML, and for block content
	 * made only of simple blocks (text, headings, lists, quotes, images).
	 *
	 * @param string $content Post content.
	 * @return bool
	 */
	private static function popup_editable( $content ) {
		if ( ! has_blocks( $content ) ) {
			return true;
		}
		$check = static function ( $blocks ) use ( &$check ) {
			foreach ( $blocks as $b ) {
				if ( null === $b['blockName'] ) {
					if ( '' !== trim( $b['innerHTML'] ) ) {
						return false; // Loose HTML between blocks: leave it to be safe.
					}
					continue;
				}
				if ( ! in_array( $b['blockName'], self::SIMPLE_BLOCKS, true ) || ! $check( $b['innerBlocks'] ) ) {
					return false;
				}
			}
			return true;
		};
		return $check( parse_blocks( $content ) );
	}

	/**
	 * GET lessons/{id}: lesson fields plus its content, for the edit popup.
	 * Simple block content is sent as plain HTML (block markers removed); "blocks"
	 * is true only when the content has blocks the popup can't edit, and the
	 * popup then leaves the content alone.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function lesson_get( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( 'wemisc_lesson' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'wemisc_not_found', __( 'Lesson not found.', 'wemisc-lms' ), array( 'status' => 404 ) );
		}
		$content  = (string) get_post_field( 'post_content', $id, 'raw' );
		$editable = self::popup_editable( $content );
		return array(
			'lesson'  => Curriculum::lesson( $id ),
			'content' => $editable ? trim( preg_replace( '/<!--\s*\/?wp:[^>]*-->\s*/', '', $content ) ) : '',
			'blocks'  => ! $editable,
		);
	}

	/**
	 * POST lessons/{id}: save the edit popup. Content is only replaced when sent.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function lesson_save( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( 'wemisc_lesson' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'wemisc_not_found', __( 'Lesson not found.', 'wemisc-lms' ), array( 'status' => 404 ) );
		}
		$types = \Wemisc\LMS\PostTypes::lesson_types();
		$type  = isset( $types[ $req['type'] ] ) ? $req['type'] : (string) get_post_meta( $id, '_wemisc_type', true );
		$post  = array(
			'ID'         => $id,
			'post_title' => sanitize_text_field( (string) $req['title'] ),
		);
		if ( 'text' === $type && null !== $req['content'] && self::popup_editable( (string) get_post_field( 'post_content', $id, 'raw' ) ) ) {
			$post['post_content'] = wp_kses_post( (string) $req['content'] );
		}
		$saved = wp_update_post( $post, true );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		update_post_meta( $id, '_wemisc_type', $type );
		update_post_meta( $id, '_wemisc_video_source', in_array( $req['source'], array( 'youtube', 'vimeo', 'url' ), true ) ? $req['source'] : 'youtube' );
		update_post_meta( $id, '_wemisc_video_url', esc_url_raw( (string) $req['url'] ) );
		update_post_meta( $id, '_wemisc_duration', sanitize_text_field( (string) $req['duration'] ) );
		update_post_meta( $id, '_wemisc_preview', (bool) $req['preview'] );
		Curriculum::flush( wp_get_post_parent_id( $id ) );
		return Curriculum::lesson( $id );
	}

	/**
	 * DELETE lessons/{id} (moves to trash).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function lesson_delete( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( 'wemisc_lesson' !== get_post_type( $id ) ) {
			return new WP_Error( 'wemisc_not_found', __( 'Lesson not found.', 'wemisc-lms' ), array( 'status' => 404 ) );
		}
		$course = wp_get_post_parent_id( $id );
		wp_trash_post( $id );
		Curriculum::flush( $course );
		return array( 'deleted' => true );
	}

	/* ---------- Students ---------- */

	/**
	 * GET students?search=&course=&status=&page=.
	 * status: all | active (learned in the last 7 days) | completed | inactive.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function students( WP_REST_Request $req ) {
		global $wpdb;
		$e      = Install::table( 'enrolments' );
		$p      = Install::table( 'progress' );
		$course = (int) $req['course'];
		$page   = max( 1, (int) $req['page'] );
		$per    = 20;
		$week   = gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS );
		$where  = "e.status <> 'cancelled'";
		$args   = array();
		if ( $course ) {
			$where .= ' AND e.course_id = %d';
			$args[] = $course;
		}
		$search = trim( (string) $req['search'] );
		if ( '' !== $search ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= ' AND (u.display_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s)';
			array_push( $args, $like, $like, $like );
		}

		// Status filters as SQL fragments (values prepared below).
		$recent  = "EXISTS (SELECT 1 FROM {$p} p WHERE p.user_id = e.user_id AND p.updated_at >= %s)";
		$done    = "EXISTS (SELECT 1 FROM {$e} e2 WHERE e2.user_id = e.user_id AND e2.status = 'completed'" . ( $course ? ' AND e2.course_id = ' . $course : '' ) . ')';
		$filters = array(
			'all'       => array( '', array() ),
			'active'    => array( " AND {$recent}", array( $week ) ),
			'completed' => array( " AND {$done}", array() ),
			'inactive'  => array( " AND NOT {$recent}", array( $week ) ),
		);
		$status = isset( $filters[ $req['status'] ] ) ? $req['status'] : 'all';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
		$from   = "FROM {$e} e JOIN {$wpdb->users} u ON u.ID = e.user_id WHERE {$where}";
		$counts = array();
		foreach ( $filters as $key => $f ) {
			$a              = array_merge( $args, $f[1] );
			$sql            = "SELECT COUNT(DISTINCT e.user_id) {$from}{$f[0]}";
			$counts[ $key ] = (int) $wpdb->get_var( $a ? $wpdb->prepare( $sql, $a ) : $sql );
		}
		$sql  = "SELECT u.ID id, u.display_name name, u.user_email email, COUNT(e.id) courses, SUM(e.status = 'completed') completed, MAX(e.enrolled_at) enrolled {$from}{$filters[ $status ][0]} GROUP BY u.ID ORDER BY enrolled DESC LIMIT %d OFFSET %d";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, $filters[ $status ][1], array( $per, ( $page - 1 ) * $per ) ) ) );

		$active = array();
		$enrols = array();
		$doneby = array();
		if ( $rows ) {
			$ids    = implode( ',', array_map( 'intval', wp_list_pluck( $rows, 'id' ) ) );
			$cf     = $course ? ' AND course_id = ' . $course : '';
			$active = $wpdb->get_results( "SELECT user_id, MAX(updated_at) last FROM {$p} WHERE user_id IN ({$ids}){$cf} GROUP BY user_id", OBJECT_K );
			$enrols = $wpdb->get_results( "SELECT user_id, course_id FROM {$e} WHERE user_id IN ({$ids}) AND status <> 'cancelled'{$cf}" );
			foreach ( $wpdb->get_results( "SELECT user_id, course_id, COUNT(*) n FROM {$p} WHERE user_id IN ({$ids}) AND status = 'completed'{$cf} GROUP BY user_id, course_id" ) as $d ) {
				$doneby[ $d->user_id . ':' . $d->course_id ] = (int) $d->n;
			}
		}
		// phpcs:enable

		// Average progress per student across their courses (2 queries total).
		$avg = array();
		foreach ( $enrols as $en ) {
			$total = Curriculum::get( (int) $en->course_id )['count'];
			$k     = $en->user_id . ':' . $en->course_id;
			$pct   = $total ? min( 100, ( isset( $doneby[ $k ] ) ? $doneby[ $k ] : 0 ) / $total * 100 ) : 0;
			$avg[ $en->user_id ][] = $pct;
		}

		$items = array();
		foreach ( $rows as $r ) {
			$last  = isset( $active[ $r->id ] ) ? $active[ $r->id ]->last : null;
			$state = (int) $r->completed >= (int) $r->courses ? 'completed' : ( $last && $last >= $week ? 'active' : 'inactive' );
			$list  = isset( $avg[ $r->id ] ) ? $avg[ $r->id ] : array( 0 );
			$items[] = array(
				'id'          => (int) $r->id,
				'name'        => $r->name,
				'email'       => $r->email,
				'courses'     => (int) $r->courses,
				'completed'   => (int) $r->completed,
				'progress'    => (int) round( array_sum( $list ) / count( $list ) ),
				'last_active' => $last ? mysql_to_rfc3339( $last ) : null,
				'status'      => $state,
			);
		}

		return array(
			'items'  => $items,
			'counts' => $counts,
			'total'  => $counts[ $status ],
			'pages'  => (int) ceil( $counts[ $status ] / $per ),
		);
	}

	/**
	 * GET students/{id}.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function student( WP_REST_Request $req ) {
		global $wpdb;
		$user = get_userdata( (int) $req['id'] );
		if ( ! $user ) {
			return new WP_Error( 'wemisc_not_found', __( 'Student not found.', 'wemisc-lms' ), array( 'status' => 404 ) );
		}
		$table = Install::table( 'enrolments' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY enrolled_at DESC", $user->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$list  = array();
		foreach ( $rows as $r ) {
			$list[] = array(
				'course_id'    => (int) $r->course_id,
				'course'       => get_the_title( $r->course_id ),
				'status'       => $r->status,
				'source'       => $r->source,
				'enrolled_at'  => mysql_to_rfc3339( $r->enrolled_at ),
				'completed_at' => $r->completed_at ? mysql_to_rfc3339( $r->completed_at ) : null,
				'progress'     => Progress::summary( $user->ID, (int) $r->course_id ),
			);
		}
		return array(
			'id'          => $user->ID,
			'name'        => $user->display_name,
			'email'       => $user->user_email,
			'avatar'      => get_avatar_url( $user->ID, array( 'size' => 96 ) ),
			'registered'  => mysql_to_rfc3339( $user->user_registered ),
			'enrolments'  => $list,
		);
	}

	/**
	 * Resolve a user from an ID, email or username.
	 *
	 * @param mixed $value Value.
	 * @return \WP_User|false
	 */
	private static function find_user( $value ) {
		$value = trim( (string) $value );
		if ( ctype_digit( $value ) ) {
			return get_userdata( (int) $value );
		}
		return is_email( $value ) ? get_user_by( 'email', $value ) : get_user_by( 'login', $value );
	}

	/**
	 * POST enrolments { user, course }.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function enrol( WP_REST_Request $req ) {
		$user = self::find_user( $req['user'] );
		if ( ! $user ) {
			return new WP_Error( 'wemisc_no_user', __( 'No user found with that email or username.', 'wemisc-lms' ), array( 'status' => 400 ) );
		}
		if ( 'wemisc_course' !== get_post_type( (int) $req['course'] ) ) {
			return new WP_Error( 'wemisc_not_found', __( 'Course not found.', 'wemisc-lms' ), array( 'status' => 404 ) );
		}
		Enrolment::enrol( $user->ID, (int) $req['course'], 'manual' );
		return array( 'user' => $user->ID );
	}

	/**
	 * DELETE enrolments { user, course }.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function unenrol( WP_REST_Request $req ) {
		Enrolment::unenrol( (int) $req['user'], (int) $req['course'] );
		return array( 'ok' => true );
	}

	/* ---------- Settings ---------- */

	/**
	 * GET settings.
	 */
	public static function settings_get() {
		$pages  = array();
		foreach ( get_pages( array( 'post_status' => 'publish' ) ) as $p ) {
			$pages[] = array(
				'id'    => $p->ID,
				'title' => $p->post_title,
			);
		}
		$emails = array();
		foreach ( Emails::triggers() as $key => $t ) {
			$emails[ $key ] = $t['label'];
		}
		return array(
			'values' => Settings::all(),
			'tabs'   => apply_filters(
				'wemisc_settings_tabs',
				array(
					'pages'    => __( 'Pages', 'wemisc-lms' ),
					'player'   => __( 'Course player', 'wemisc-lms' ),
					'access'   => __( 'Access', 'wemisc-lms' ),
					'emails'   => __( 'Emails', 'wemisc-lms' ),
					'advanced' => __( 'Advanced', 'wemisc-lms' ),
				)
				// Upsell tab; hidden once Pro is active (Pro defines WEMISC_LMS_PRO_VERSION).
				+ ( defined( 'WEMISC_LMS_PRO_VERSION' ) ? array() : array( 'pro' => __( 'Pro features', 'wemisc-lms' ) ) )
			),
			'proUrl' => \Wemisc\LMS\Admin\Admin::PRO_URL,
			'pages'  => $pages,
			'emails' => $emails,
		);
	}

	/**
	 * POST settings.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function settings_save( WP_REST_Request $req ) {
		Settings::update( (array) $req->get_json_params() );
		return self::settings_get();
	}

	/* ---------- Student ---------- */

	/**
	 * POST lessons/{id}/complete.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function complete( WP_REST_Request $req ) {
		$course = wp_get_post_parent_id( (int) $req['id'] );
		if ( ! Enrolment::is_enrolled( get_current_user_id(), $course ) ) {
			return new WP_Error( 'wemisc_enrol', Access::message( 'enrol' ), array( 'status' => 403 ) );
		}
		return Progress::complete( get_current_user_id(), (int) $req['id'] );
	}

	/**
	 * POST lessons/{id}/position { position }.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function position( WP_REST_Request $req ) {
		if ( Enrolment::is_enrolled( get_current_user_id(), wp_get_post_parent_id( (int) $req['id'] ) ) ) {
			Progress::save_position( get_current_user_id(), (int) $req['id'], absint( $req['position'] ) );
		}
		return array( 'ok' => true );
	}

	/**
	 * GET lessons/{id}/notes.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function notes( WP_REST_Request $req ) {
		return self::user_notes( get_current_user_id(), (int) $req['id'] );
	}

	/**
	 * A user's notes for a lesson.
	 *
	 * @param int $user_id   User.
	 * @param int $lesson_id Lesson.
	 * @return array
	 */
	public static function user_notes( $user_id, $lesson_id ) {
		global $wpdb;
		$table = Install::table( 'notes' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, video_time, text, created_at FROM {$table} WHERE user_id = %d AND lesson_id = %d ORDER BY id DESC", $user_id, $lesson_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		$today = current_time( 'Y-m-d' );
		foreach ( $rows as $r ) {
			$day   = get_date_from_gmt( $r->created_at, 'Y-m-d' );
			$t     = (int) $r->video_time;
			$out[] = array(
				'id'    => (int) $r->id,
				'time'  => $t,
				'label' => sprintf( '%02d:%02d', floor( $t / 60 ), $t % 60 ),
				'text'  => $r->text,
				'date'  => $day === $today ? __( 'Today', 'wemisc-lms' ) : ( gmdate( 'Y-m-d', strtotime( $today . ' -1 day' ) ) === $day ? __( 'Yesterday', 'wemisc-lms' ) : date_i18n( get_option( 'date_format' ), strtotime( $day ) ) ),
			);
		}
		return $out;
	}

	/**
	 * POST lessons/{id}/notes { text, time }.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function note_add( WP_REST_Request $req ) {
		global $wpdb;
		$text = sanitize_textarea_field( (string) $req['text'] );
		if ( '' === $text ) {
			return new WP_Error( 'wemisc_empty', __( 'Write something first.', 'wemisc-lms' ), array( 'status' => 400 ) );
		}
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			Install::table( 'notes' ),
			array(
				'user_id'    => get_current_user_id(),
				'lesson_id'  => (int) $req['id'],
				'video_time' => absint( $req['time'] ),
				'text'       => $text,
				'created_at' => current_time( 'mysql', true ),
			)
		);
		return self::user_notes( get_current_user_id(), (int) $req['id'] );
	}

	/**
	 * DELETE notes/{id} (own notes only).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function note_delete( WP_REST_Request $req ) {
		global $wpdb;
		$wpdb->delete( Install::table( 'notes' ), array( 'id' => (int) $req['id'], 'user_id' => get_current_user_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array( 'deleted' => true );
	}

	/**
	 * POST courses/{id}/enrol (free courses only).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function enrol_self( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( 'wemisc_course' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || Course::is_paid( $id ) ) {
			return new WP_Error( 'wemisc_not_free', __( 'This course cannot be joined for free.', 'wemisc-lms' ), array( 'status' => 403 ) );
		}
		Enrolment::enrol( get_current_user_id(), $id, 'free' );
		return array( 'enrolled' => true );
	}
}
