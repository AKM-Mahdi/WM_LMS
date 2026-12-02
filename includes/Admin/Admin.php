<?php
/**
 * Admin menu, screens and list tables.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS\Admin;

use Wemisc\LMS\Course;
use Wemisc\LMS\Curriculum;
use Wemisc\LMS\Enrolment;
use Wemisc\LMS\Install;
use Wemisc\LMS\PostTypes;
use Wemisc\LMS\Progress;
use Wemisc\LMS\WooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
final class Admin {

	const TOP     = 'edit.php?post_type=wemisc_course';
	const PRO_URL = 'https://wemisc.com/';

	/**
	 * React apps, by admin page slug.
	 *
	 * @var array
	 */
	const APPS = array(
		'wemisc-builder'  => 'builder',
		'wemisc-students' => 'students',
		'wemisc-settings' => 'settings',
	);

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_head', array( __CLASS__, 'hide_pages' ) );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'lesson_panel' ) );
		add_action( 'load-post-new.php', array( __CLASS__, 'new_course' ) );
		add_filter( 'get_edit_post_link', array( __CLASS__, 'edit_link' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( WEMISC_LMS_FILE ), array( __CLASS__, 'plugin_links' ) );

		// Front-end enrol form posts here (admin-post.php runs in admin context).
		add_action( 'admin_post_wemisc_enrol', array( __CLASS__, 'enrol_form' ) );
		add_action( 'admin_post_nopriv_wemisc_enrol', array( __CLASS__, 'enrol_form' ) );

		ListTables::hooks();
		Screens::hooks();
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		$c = 'wemisc_manage_courses';
		add_menu_page( __( 'Wemisc LMS', 'wemisc-lms' ), __( 'Wemisc LMS', 'wemisc-lms' ), $c, self::TOP, '', 'dashicons-welcome-learn-more', 26 );

		$items = array(
			array( __( 'Courses', 'wemisc-lms' ), $c, self::TOP, null ),
			array( __( 'Course builder', 'wemisc-lms' ), $c, 'wemisc-builder', 'app' ),
			array( __( 'Categories', 'wemisc-lms' ), $c, 'edit-tags.php?taxonomy=wemisc_category&post_type=wemisc_course', null ),
			array( __( 'Levels', 'wemisc-lms' ), $c, 'edit-tags.php?taxonomy=wemisc_level&post_type=wemisc_course', null ),
			array( __( 'Lessons', 'wemisc-lms' ), $c, 'edit.php?post_type=wemisc_lesson', null ),
			array( __( 'Students', 'wemisc-lms' ), 'wemisc_manage_students', 'wemisc-students', 'app' ),
			array( __( 'Settings', 'wemisc-lms' ), 'wemisc_manage_settings', 'wemisc-settings', 'app' ),
		);
		// Categories and Levels belong to Courses: show them as indented children with a tree connector.
		$children = array( 'edit-tags.php?taxonomy=wemisc_category&post_type=wemisc_course', 'edit-tags.php?taxonomy=wemisc_level&post_type=wemisc_course' );
		foreach ( $items as $i ) {
			$label = in_array( $i[2], $children, true )
				? '<span aria-hidden="true" style="display:inline-block;width:14px;margin-left:2px;opacity:.55">└</span>' . esc_html( $i[0] )
				: esc_html( $i[0] );
			$hook  = add_submenu_page( self::TOP, $i[0], $label, $i[1], $i[2], $i[3] ? array( __CLASS__, $i[3] ) : '' );
			if ( 'wemisc-builder' === $i[2] ) {
				add_action( 'load-' . $hook, array( __CLASS__, 'check_builder' ) );
			}
		}
		add_submenu_page( self::TOP, __( 'Upgrade to Pro', 'wemisc-lms' ), '<span style="color:#00a32a;font-weight:600">' . esc_html__( 'Upgrade to Pro', 'wemisc-lms' ) . '</span>', $c, self::PRO_URL );
	}

	/**
	 * The builder needs a valid course; otherwise start a new one.
	 */
	public static function check_builder() {
		$id = isset( $_GET['course_id'] ) ? absint( $_GET['course_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'wemisc_course' !== get_post_type( $id ) ) {
			wp_safe_redirect( admin_url( 'post-new.php?post_type=wemisc_course' ) );
			exit;
		}
	}

	/**
	 * Hide app pages that are reached from other screens.
	 * Done in admin_head so page titles still resolve.
	 */
	public static function hide_pages() {
		remove_submenu_page( self::TOP, 'wemisc-builder' );
	}

	/**
	 * Keep our menu open on our screens.
	 *
	 * @param string $file Parent file.
	 * @return string
	 */
	public static function parent_file( $file ) {
		$screen = get_current_screen();
		if ( $screen && ( 0 === strpos( (string) $screen->post_type, 'wemisc_' ) || 0 === strpos( (string) $screen->taxonomy, 'wemisc_' ) ) ) {
			return self::TOP;
		}
		return $file;
	}

	/**
	 * Highlight the right submenu.
	 *
	 * @param string|null $file Submenu file.
	 * @return string|null
	 */
	public static function submenu_file( $file ) {
		$screen = get_current_screen();
		$page   = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'wemisc-builder' === $page ) {
			return self::TOP;
		}
		if ( $screen && 0 === strpos( (string) $screen->taxonomy, 'wemisc_' ) ) {
			return 'edit-tags.php?taxonomy=' . $screen->taxonomy . '&post_type=wemisc_course';
		}
		if ( $screen && in_array( $screen->post_type, array( 'wemisc_lesson' ), true ) && ! $screen->taxonomy ) {
			return 'edit.php?post_type=' . $screen->post_type;
		}
		return $file;
	}

	/**
	 * Mount point for a React app.
	 */
	public static function app() {
		echo '<div class="wrap wemisc-wrap"><div id="wemisc-app"><p class="wemisc-loading">' . esc_html__( 'Loading…', 'wemisc-lms' ) . '</p></div></div>';
	}

	/**
	 * Load a built script (and its style) from /build.
	 *
	 * @param string $name  Entry name.
	 * @param array  $extra Extra script deps.
	 */
	private static function enqueue_build( $name, array $extra = array() ) {
		$asset_file = WEMISC_LMS_DIR . 'build/' . $name . '.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;
		wp_enqueue_script( 'wemisc-' . $name, WEMISC_LMS_URL . 'build/' . $name . '.js', array_merge( $asset['dependencies'], $extra ), $asset['version'], true );
		wp_set_script_translations( 'wemisc-' . $name, 'wemisc-lms', WEMISC_LMS_DIR . 'languages' );
	}

	/**
	 * Admin assets: only on our own screens.
	 */
	public static function assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$screen = get_current_screen();
		$ours   = isset( self::APPS[ $page ] ) || ( $screen && 0 === strpos( (string) $screen->post_type, 'wemisc_' ) );
		if ( ! $ours ) {
			return;
		}
		// File time in the version so browsers pick up every edit, not only new releases.
		wp_enqueue_style( 'wemisc-admin', WEMISC_LMS_URL . 'assets/css/admin.css', array( 'wemisc-font' ), WEMISC_LMS_VERSION . '.' . (int) filemtime( WEMISC_LMS_DIR . 'assets/css/admin.css' ) );
		// Lessons list: "Edit" opens the lesson popup in place.
		if ( $screen && 'edit-wemisc_lesson' === $screen->id ) {
			wp_enqueue_style( 'wp-components' ); // Same styles as the builder page, so the popup looks identical.
			self::enqueue_build( 'lessons' );
			wp_add_inline_script( 'wemisc-lessons', 'window.wemiscAdmin = ' . wp_json_encode( array( 'lessonTypes' => PostTypes::lesson_types() ) ) . ';', 'before' );
			return;
		}
		if ( ! isset( self::APPS[ $page ] ) ) {
			return;
		}

		wp_enqueue_style( 'wp-components' );
		$data = array(
			'proUrl'      => self::PRO_URL,
			'coursesUrl'  => admin_url( self::TOP ),
			'builderUrl'  => admin_url( 'admin.php?page=wemisc-builder' ),
			'studentsUrl' => admin_url( 'admin.php?page=wemisc-students' ),
		);

		if ( 'wemisc-builder' === $page ) {
			wp_enqueue_media();
			$id    = isset( $_GET['course_id'] ) ? absint( $_GET['course_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$data += array(
				'course'      => Course::data( $id ),
				'levels'      => self::terms( 'wemisc_level' ),
				'categories'  => self::terms( 'wemisc_category' ),
				'priceTypes'  => Course::price_types(),
				'lessonTypes' => PostTypes::lesson_types(),
				'woo'         => WooCommerce::active(),
				'wooInstall'  => admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ),
				'currency'    => WooCommerce::active() ? html_entity_decode( get_woocommerce_currency_symbol() ) : '',
			);
		} elseif ( 'wemisc-students' === $page ) {
			$data['courses'] = self::course_options();
		}

		/**
		 * Filter data passed to an admin React app.
		 *
		 * @param array  $data Data.
		 * @param string $page Page slug.
		 */
		$data = apply_filters( 'wemisc_admin_app_data', $data, $page );
		self::enqueue_build( self::APPS[ $page ] );
		wp_add_inline_script( 'wemisc-' . self::APPS[ $page ], 'window.wemiscAdmin = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Lesson editor sidebar panel (block editor, lessons only).
	 */
	public static function lesson_panel() {
		$screen = get_current_screen();
		if ( ! $screen || 'wemisc_lesson' !== $screen->post_type ) {
			return;
		}
		global $post;
		$course = $post ? (int) $post->post_parent : 0;
		self::enqueue_build( 'lesson-panel' );
		wp_add_inline_script(
			'wemisc-lesson-panel',
			'window.wemiscLesson = ' . wp_json_encode(
				array(
					'types'      => PostTypes::lesson_types(),
					'builderUrl' => $course ? admin_url( 'admin.php?page=wemisc-builder&course_id=' . $course ) : '',
					'course'     => $course ? get_the_title( $course ) : '',
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Terms as id/name pairs.
	 *
	 * @param string $tax Taxonomy.
	 * @return array
	 */
	private static function terms( $tax ) {
		$out = array();
		foreach ( get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) ) as $t ) {
			$out[] = array(
				'id'     => $t->term_id,
				'name'   => $t->name,
				'parent' => $t->parent,
			);
		}
		return $out;
	}

	/**
	 * All courses as id/title pairs (for filters).
	 *
	 * @return array
	 */
	public static function course_options() {
		$out = array();
		foreach ( get_posts( array( 'post_type' => 'wemisc_course', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false ) ) as $p ) {
			$out[] = array(
				'id'    => $p->ID,
				'title' => $p->post_title,
			);
		}
		return $out;
	}

	/**
	 * "Add new course" opens the builder on a fresh auto-draft.
	 */
	public static function new_course() {
		$type = isset( $_GET['post_type'] ) ? sanitize_key( $_GET['post_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'wemisc_course' !== $type || ! current_user_can( 'wemisc_manage_courses' ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/post.php';
		$post = get_default_post_to_edit( 'wemisc_course', true );
		wp_safe_redirect( admin_url( 'admin.php?page=wemisc-builder&course_id=' . $post->ID ) );
		exit;
	}

	/**
	 * Course "Edit" goes to the builder; lesson "Edit" goes to its course's
	 * builder with the lesson's edit popup open.
	 *
	 * @param string $link    Link.
	 * @param int    $post_id Post.
	 * @return string
	 */
	public static function edit_link( $link, $post_id ) {
		$type = get_post_type( $post_id );
		if ( 'wemisc_course' === $type ) {
			return admin_url( 'admin.php?page=wemisc-builder&course_id=' . $post_id );
		}
		if ( 'wemisc_lesson' === $type ) {
			$course = wp_get_post_parent_id( $post_id );
			if ( $course ) {
				return admin_url( 'admin.php?page=wemisc-builder&course_id=' . $course . '&lesson=' . $post_id );
			}
		}
		return $link;
	}

	/**
	 * Plugins screen links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function plugin_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wemisc-settings' ) ) . '">' . esc_html__( 'Settings', 'wemisc-lms' ) . '</a>' );
		return $links;
	}

	/**
	 * Free course enrol form handler (no JavaScript needed).
	 */
	public static function enrol_form() {
		$course = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( get_permalink( $course ) ) );
			exit;
		}
		check_admin_referer( 'wemisc_enrol_' . $course );
		if ( 'wemisc_course' !== get_post_type( $course ) || 'publish' !== get_post_status( $course ) || Course::is_paid( $course ) ) {
			wp_die( esc_html__( 'This course cannot be joined for free.', 'wemisc-lms' ), '', array( 'response' => 403 ) );
		}
		$user = get_current_user_id();
		Enrolment::enrol( $user, $course, 'free' );
		$next = Progress::next_lesson( $user, $course );
		wp_safe_redirect( $next ? get_permalink( $next ) : get_permalink( $course ) );
		exit;
	}
}
