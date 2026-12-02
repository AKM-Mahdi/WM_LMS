<?php
/**
 * Columns and filters on the native Courses and Lessons lists.
 * Native list tables give status tabs, search, paging and bulk actions for
 * free and render on the server; admin.css gives them the Wemisc look.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS\Admin;

use Wemisc\LMS\Course;
use Wemisc\LMS\Curriculum;
use Wemisc\LMS\Enrolment;
use Wemisc\LMS\PostTypes;

defined( 'ABSPATH' ) || exit;

/**
 * List tables.
 */
final class ListTables {

	/**
	 * Per-request aggregate cache.
	 *
	 * @var array
	 */
	private static $agg = array();

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'manage_wemisc_course_posts_columns', array( __CLASS__, 'course_columns' ) );
		add_action( 'manage_wemisc_course_posts_custom_column', array( __CLASS__, 'course_cell' ), 10, 2 );
		add_filter( 'manage_edit-wemisc_course_sortable_columns', array( __CLASS__, 'course_sortable' ) );
		add_filter( 'manage_wemisc_lesson_posts_columns', array( __CLASS__, 'lesson_columns' ) );
		add_action( 'manage_wemisc_lesson_posts_custom_column', array( __CLASS__, 'lesson_cell' ), 10, 2 );
		add_filter( 'manage_edit-wemisc_lesson_sortable_columns', array( __CLASS__, 'title_sortable' ) );
		add_filter( 'list_table_primary_column', array( __CLASS__, 'primary' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_query' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'wemisc_category_row_actions', array( __CLASS__, 'term_row_actions' ) );
		add_filter( 'wemisc_level_row_actions', array( __CLASS__, 'term_row_actions' ) );
		add_filter(
			'disable_months_dropdown',
			static function ( $disable, $post_type ) {
				return $disable || 0 === strpos( $post_type, 'wemisc_' );
			},
			10,
			2
		);
	}

	/**
	 * Title cell: icon or thumbnail, linked title, grey sub-line.
	 *
	 * @param int    $id   Post.
	 * @param string $sub  Sub-line text.
	 * @param string $icon Icon key.
	 * @return string
	 */
	private static function title_cell( $id, $sub, $icon ) {
		$tones = array( 'indigo', 'teal', 'amber' );
		$title = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		$title = '' !== $title ? $title : __( '(no title)', 'wemisc-lms' );
		$link  = current_user_can( 'edit_post', $id ) && 'trash' !== get_post_status( $id ) ? get_edit_post_link( $id ) : '';
		if ( 'course' === $icon ) {
			// 64x42 tile: featured image, or a tinted tile with a course icon (as in the design).
			$img   = has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, array( 128, 84 ), array( 'alt' => '' ) ) : '';
			$thumb = '<span class="wl-tile wl-tile-' . ( $id % 4 ) . '" aria-hidden="true">' . ( $img ? $img : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>' ) . '</span>';
		} else {
			// Lessons keep a small type icon.
			$thumb = '<span class="wl-thumb wl-tone-' . esc_attr( $tones[ $id % 3 ] ) . '">' . self::icon( $icon ) . '</span>';
		}
		return '<div class="wl-title-cell">' . $thumb . '<div><strong>'
			. ( $link ? '<a class="row-title" href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) )
			. '</strong>' . ( $sub ? '<span class="wl-sub">' . esc_html( html_entity_decode( $sub, ENT_QUOTES, 'UTF-8' ) ) . '</span>' : '' ) . '</div></div>';
	}

	/**
	 * Small SVG icons (outlined, like the design).
	 *
	 * @param string $name Icon.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'course' => '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
			'video'  => '<path d="M7 4l13 8-13 8z"/>',
			'text'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M16 13H8M16 17H8"/>',
		);
		$path  = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['text'];
		return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
	}

	/**
	 * Pill badge.
	 *
	 * @param string $text Text.
	 * @param string $tone green|amber|blue|gray.
	 * @return string
	 */
	public static function pill( $text, $tone ) {
		return '<span class="wl-pill wl-pill-' . esc_attr( $tone ) . '">' . esc_html( $text ) . '</span>';
	}

	/**
	 * Progress bar with percent.
	 *
	 * @param int    $pct  Percent.
	 * @param string $tone CSS modifier.
	 * @return string
	 */
	private static function bar( $pct, $tone = '' ) {
		$pct = max( 0, min( 100, (int) $pct ) );
		return '<div class="wl-progress ' . esc_attr( $tone ) . '"><div role="progressbar" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100"><i style="width:' . $pct . '%"></i></div><span>' . $pct . '%</span></div>';
	}

	/**
	 * Our own title columns are the primary ones (so row actions show there).
	 *
	 * @param string $default Default.
	 * @param string $screen  Screen ID.
	 * @return string
	 */
	public static function primary( $default, $screen ) {
		$map = array(
			'edit-wemisc_course' => 'wemisc_course',
			'edit-wemisc_lesson' => 'wemisc_lesson',
		);
		return isset( $map[ $screen ] ) ? $map[ $screen ] : $default;
	}

	/* ---------- Courses ---------- */

	/**
	 * Course columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function course_columns( $cols ) {
		return array(
			'cb'              => $cols['cb'],
			'wemisc_course'     => __( 'Course', 'wemisc-lms' ),
			'wemisc_instructor' => __( 'Instructor', 'wemisc-lms' ),
			'wemisc_lessons'    => __( 'Lessons', 'wemisc-lms' ),
			'wemisc_students'   => __( 'Students', 'wemisc-lms' ),
			'wemisc_price'      => __( 'Price', 'wemisc-lms' ),
			'wemisc_status'     => __( 'Status', 'wemisc-lms' ),
			'wemisc_updated'    => __( 'Updated', 'wemisc-lms' ),
			'wemisc_actions'    => '<span class="screen-reader-text">' . esc_html__( 'Actions', 'wemisc-lms' ) . '</span>',
		);
	}

	/**
	 * Sortable course columns.
	 *
	 * @return array
	 */
	public static function course_sortable() {
		return array(
			'wemisc_course'  => 'title',
			'wemisc_updated' => array( 'modified', true ),
		);
	}

	/**
	 * Lesson title sorting.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function title_sortable( $cols ) {
		$cols['wemisc_lesson'] = 'title';
		return $cols;
	}

	/**
	 * Course cell.
	 *
	 * @param string $col Column.
	 * @param int    $id  Post.
	 */
	public static function course_cell( $col, $id ) {
		switch ( $col ) {
			case 'wemisc_course':
				$terms = array();
				foreach ( array( 'wemisc_category', 'wemisc_level' ) as $tax ) {
					$t = get_the_terms( $id, $tax );
					if ( $t && ! is_wp_error( $t ) ) {
						$terms[] = $t[0]->name;
					}
				}
				echo self::title_cell( $id, implode( ' · ', $terms ), 'course' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in title_cell().
				// Hidden data WordPress's Bulk edit reads titles and terms from (normally printed by the Title column).
				get_inline_data( get_post( $id ) );
				break;
			case 'wemisc_instructor':
				echo esc_html( get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $id ) ) );
				break;
			case 'wemisc_actions':
				echo self::row_icons( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row_icons().
				break;
			case 'wemisc_lessons':
				echo (int) Curriculum::get( $id )['count'];
				break;
			case 'wemisc_students':
				if ( ! isset( self::$agg['students'] ) ) {
					global $wp_query;
					self::$agg['students'] = Enrolment::counts( wp_list_pluck( $wp_query->posts, 'ID' ) );
				}
				$n = isset( self::$agg['students'][ $id ] ) ? (int) self::$agg['students'][ $id ] : 0;
				printf( '<a class="wl-plain" href="%s">%d</a>', esc_url( admin_url( 'admin.php?page=wemisc-students&course=' . $id ) ), (int) $n );
				break;
			case 'wemisc_price':
				echo Course::price_html( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in price_html().
				break;
			case 'wemisc_status':
				$status = get_post_status( $id );
				$obj    = get_post_status_object( $status );
				$tones  = array(
					'publish' => 'green',
					'draft'   => 'amber',
					'pending' => 'blue',
					'future'  => 'blue',
				);
				echo self::pill( $obj ? $obj->label : $status, isset( $tones[ $status ] ) ? $tones[ $status ] : 'gray' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill().
				break;
			case 'wemisc_updated':
				$t = get_post_modified_time( 'U', true, $id );
				echo esc_html( $t > time() - DAY_IN_SECONDS ? __( 'Today', 'wemisc-lms' ) : get_the_modified_date( 'j M Y', $id ) );
				break;
		}
	}

	/* ---------- Lessons ---------- */

	/**
	 * Lesson columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function lesson_columns( $cols ) {
		return array(
			'cb'             => $cols['cb'],
			'wemisc_lesson'  => __( 'Lesson', 'wemisc-lms' ),
			'wemisc_section' => __( 'Chapter', 'wemisc-lms' ),
			'wemisc_type'    => __( 'Type', 'wemisc-lms' ),
			'wemisc_length'  => __( 'Length', 'wemisc-lms' ),
			'wemisc_preview' => __( 'Preview', 'wemisc-lms' ),
			'wemisc_actions' => '<span class="screen-reader-text">' . esc_html__( 'Actions', 'wemisc-lms' ) . '</span>',
		);
	}

	/**
	 * A lesson's section title and curriculum data (from the course cache).
	 *
	 * @param int $id Lesson.
	 * @return array{0: string, 1: array|null}
	 */
	private static function lesson_info( $id ) {
		foreach ( Curriculum::get( wp_get_post_parent_id( $id ) )['sections'] as $s ) {
			foreach ( $s['lessons'] as $l ) {
				if ( (int) $l['id'] === (int) $id ) {
					return array( $s['title'], $l );
				}
			}
		}
		return array( '', null );
	}

	/**
	 * Lesson cell.
	 *
	 * @param string $col Column.
	 * @param int    $id  Post.
	 */
	public static function lesson_cell( $col, $id ) {
		$dash = '<span class="wl-muted">—</span>';
		list( $section, $info ) = self::lesson_info( $id );
		$type = (string) get_post_meta( $id, '_wemisc_type', true );
		switch ( $col ) {
			case 'wemisc_lesson':
				$course = wp_get_post_parent_id( $id );
				echo self::title_cell( $id, $course ? get_the_title( $course ) : '', 'video' === $type ? 'video' : 'text' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in title_cell().
				get_inline_data( get_post( $id ) );
				break;
			case 'wemisc_section':
				echo $section ? esc_html( $section ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'wemisc_type':
				$types = PostTypes::lesson_types();
				echo '<span class="wl-pill wl-pill-' . ( 'video' === $type ? 'blue' : 'gray' ) . '">' . self::icon( 'video' === $type ? 'video' : 'text' ) . esc_html( isset( $types[ $type ] ) ? $types[ $type ] : $type ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon is static markup.
				break;
			case 'wemisc_length':
				$len = (string) get_post_meta( $id, '_wemisc_duration', true );
				echo '' !== $len ? esc_html( $len ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'wemisc_preview':
				echo get_post_meta( $id, '_wemisc_preview', true ) ? self::pill( __( 'Free preview', 'wemisc-lms' ), 'green' ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'wemisc_actions':
				echo self::row_icons( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row_icons().
				break;
		}
	}

	/* ---------- Filters ---------- */

	/**
	 * Category filter on Courses; course and type filters on Lessons.
	 *
	 * @param string $post_type Post type.
	 */
	public static function filters( $post_type ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( 'wemisc_course' === $post_type ) {
			wp_dropdown_categories(
				array(
					'taxonomy'        => 'wemisc_category',
					'name'            => 'wemisc_category',
					'value_field'     => 'slug',
					'show_option_all' => __( 'All categories', 'wemisc-lms' ),
					'hierarchical'    => true,
					'hide_empty'      => false,
					'hide_if_empty'   => true,
					'selected'        => isset( $_GET['wemisc_category'] ) ? sanitize_title( wp_unslash( $_GET['wemisc_category'] ) ) : '',
				)
			);
			return;
		}
		if ( 'wemisc_lesson' !== $post_type ) {
			return;
		}
		$course = isset( $_GET['wemisc_course'] ) ? absint( $_GET['wemisc_course'] ) : 0;
		$type   = isset( $_GET['wemisc_type'] ) ? sanitize_key( $_GET['wemisc_type'] ) : '';
		// phpcs:enable
		echo '<select name="wemisc_course"><option value="">' . esc_html__( 'All courses', 'wemisc-lms' ) . '</option>';
		foreach ( Admin::course_options() as $c ) {
			printf( '<option value="%d"%s>%s</option>', (int) $c['id'], selected( $course, $c['id'], false ), esc_html( $c['title'] ) );
		}
		echo '</select><select name="wemisc_type"><option value="">' . esc_html__( 'All types', 'wemisc-lms' ) . '</option>';
		foreach ( PostTypes::lesson_types() as $k => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $type, $k, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	/**
	 * Apply the Lessons list filters.
	 *
	 * @param \WP_Query $q Query.
	 */
	public static function filter_query( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'wemisc_lesson' !== $q->get( 'post_type' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['wemisc_course'] ) ) {
			$q->set( 'post_parent', absint( $_GET['wemisc_course'] ) );
		}
		if ( ! empty( $_GET['wemisc_type'] ) ) {
			$q->set( 'meta_key', '_wemisc_type' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$q->set( 'meta_value', sanitize_key( $_GET['wemisc_type'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		}
		// phpcs:enable
	}

	/**
	 * Row actions: no Quick Edit (fields live in the builder / editors).
	 *
	 * @param array    $actions Actions.
	 * @param \WP_Post $post    Post.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {
		// On desktop, courses use the icon column; CSS hides these links there but
		// keeps them (and the row toggle) on phones.
		if ( in_array( $post->post_type, array( 'wemisc_course', 'wemisc_lesson' ), true ) ) {
			unset( $actions['inline hide-if-no-js'] );
		}
		return $actions;
	}

	/**
	 * Category and level rows: no Quick Edit (the edit screen holds the image field).
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function term_row_actions( $actions ) {
		unset( $actions['inline hide-if-no-js'] );
		return $actions;
	}

	/**
	 * Edit / view / trash icon links for a course or lesson row.
	 *
	 * @param int $id Course or lesson.
	 * @return string
	 */
	private static function row_icons( $id ) {
		$post = get_post( $id );
		if ( ! $post || 'trash' === $post->post_status ) {
			return '';
		}
		$title = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		$svg   = static function ( $path ) {
			return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $path . '"/></svg>';
		};
		$links = array();
		if ( current_user_can( 'edit_post', $id ) ) {
			/* translators: %s: course or lesson title */
			$links[] = '<a href="' . esc_url( get_edit_post_link( $id ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Edit “%s”', 'wemisc-lms' ), $title ) ) . '" title="' . esc_attr__( 'Edit', 'wemisc-lms' ) . '">' . $svg( 'M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z' ) . '</a>';
		}
		$view = 'publish' === $post->post_status ? get_permalink( $id ) : get_preview_post_link( $id );
		if ( $view && is_post_type_viewable( $post->post_type ) ) {
			/* translators: %s: course or lesson title */
			$links[] = '<a href="' . esc_url( $view ) . '" aria-label="' . esc_attr( sprintf( 'publish' === $post->post_status ? __( 'View “%s”', 'wemisc-lms' ) : __( 'Preview “%s”', 'wemisc-lms' ), $title ) ) . '" title="' . esc_attr( 'publish' === $post->post_status ? __( 'View', 'wemisc-lms' ) : __( 'Preview', 'wemisc-lms' ) ) . '">' . $svg( 'M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z' ) . '</a>';
		}
		if ( current_user_can( 'delete_post', $id ) ) {
			/* translators: %s: course or lesson title */
			$links[] = '<a class="is-danger submitdelete" href="' . esc_url( get_delete_post_link( $id ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Move “%s” to the Trash', 'wemisc-lms' ), $title ) ) . '" title="' . esc_attr__( 'Trash', 'wemisc-lms' ) . '">' . $svg( 'M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2M10 11v6M14 11v6' ) . '</a>';
		}
		return '<span class="wl-row-icons">' . implode( '', $links ) . '</span>';
	}
}
