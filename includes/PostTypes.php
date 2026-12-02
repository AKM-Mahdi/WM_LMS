<?php
/**
 * Post types, taxonomies and registered meta.
 *
 * Courses are wemisc_course. A lesson's course is its post_parent and its
 * order is menu_order (both indexed core columns).
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Registration.
 */
final class PostTypes {

	/**
	 * Lesson types. Pro adds more through the filter.
	 *
	 * @return array
	 */
	public static function lesson_types() {
		return apply_filters(
			'wemisc_lesson_types',
			array(
				'video' => __( 'Video', 'wemisc-lms' ),
				'text'  => __( 'Text', 'wemisc-lms' ),
			)
		);
	}

	/**
	 * Register everything.
	 */
	public static function register() {
		$cap  = 'wemisc_manage_courses';
		$caps = array(
			'edit_post'              => $cap,
			'read_post'              => 'read',
			'delete_post'            => $cap,
			'edit_posts'             => $cap,
			'edit_others_posts'      => $cap,
			'edit_published_posts'   => $cap,
			'edit_private_posts'     => $cap,
			'publish_posts'          => $cap,
			'read_private_posts'     => $cap,
			'delete_posts'           => $cap,
			'delete_others_posts'    => $cap,
			'delete_published_posts' => $cap,
			'delete_private_posts'   => $cap,
			'create_posts'           => $cap,
		);
		// Lessons are created from the course builder, not "Add new".
		$child_caps = array_merge( $caps, array( 'create_posts' => 'do_not_allow' ) );

		register_post_type(
			'wemisc_course',
			apply_filters(
				'wemisc_post_type_args',
				array(
					'labels'       => array(
						'name'          => __( 'Courses', 'wemisc-lms' ),
						'singular_name' => __( 'Course', 'wemisc-lms' ),
						'add_new_item'  => __( 'Add new course', 'wemisc-lms' ),
						'edit_item'     => __( 'Edit course', 'wemisc-lms' ),
						'all_items'     => __( 'Courses', 'wemisc-lms' ),
						'search_items'  => __( 'Search courses', 'wemisc-lms' ),
						'not_found'     => __( 'No courses yet.', 'wemisc-lms' ),
					),
					'public'       => true,
					'show_in_menu' => false,
					'show_in_rest' => true,
					'has_archive'  => 'courses',
					'rewrite'      => array(
						'slug'       => Settings::get( 'course_base' ),
						'with_front' => false,
					),
					'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
					'capabilities' => $caps,
					'map_meta_cap' => false,
					'menu_icon'    => 'dashicons-welcome-learn-more',
				),
				'wemisc_course'
			)
		);

		register_post_type(
			'wemisc_lesson',
			apply_filters(
				'wemisc_post_type_args',
				array(
					'labels'              => array(
						'name'          => __( 'Lessons', 'wemisc-lms' ),
						'singular_name' => __( 'Lesson', 'wemisc-lms' ),
						'edit_item'     => __( 'Edit lesson', 'wemisc-lms' ),
						'all_items'     => __( 'Lessons', 'wemisc-lms' ),
						'search_items'  => __( 'Search lessons', 'wemisc-lms' ),
						'not_found'     => __( 'No lessons yet. Add lessons from a course\'s Curriculum tab.', 'wemisc-lms' ),
					),
					'public'              => true,
					'exclude_from_search' => true,
					'show_in_menu'        => false,
					'show_in_rest'        => true,
					'has_archive'         => false,
					'hierarchical'        => false,
					'rewrite'             => array(
						'slug'       => Settings::get( 'lesson_base' ),
						'with_front' => false,
					),
					'supports'            => array( 'title', 'editor', 'custom-fields' ),
					'capabilities'        => $child_caps,
					'map_meta_cap'        => false,
				),
				'wemisc_lesson'
			)
		);

		register_taxonomy(
			'wemisc_category',
			'wemisc_course',
			array(
				'labels'            => array(
					'name' => __( 'Categories', 'wemisc-lms' ),
					'singular_name' => __( 'Category', 'wemisc-lms' ),
					'add_new_item' => __( 'Add new category', 'wemisc-lms' ),
					'edit_item' => __( 'Edit category', 'wemisc-lms' ),
					'search_items' => __( 'Search categories', 'wemisc-lms' ),
					'parent_item' => __( 'Parent category', 'wemisc-lms' ),
					'not_found' => __( 'No categories found.', 'wemisc-lms' ),
					'back_to_items' => __( 'Back to categories', 'wemisc-lms' ),
				),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'show_in_menu'      => false,
				'rewrite'           => array( 'slug' => 'course-category' ),
				'capabilities'      => array(
					'manage_terms' => $cap,
					'edit_terms'   => $cap,
					'delete_terms' => $cap,
					'assign_terms' => $cap,
				),
			)
		);

		register_taxonomy(
			'wemisc_level',
			'wemisc_course',
			array(
				'labels'            => array(
					'name' => __( 'Levels', 'wemisc-lms' ),
					'singular_name' => __( 'Level', 'wemisc-lms' ),
					'add_new_item' => __( 'Add new level', 'wemisc-lms' ),
					'edit_item' => __( 'Edit level', 'wemisc-lms' ),
					'search_items' => __( 'Search levels', 'wemisc-lms' ),
					'not_found' => __( 'No levels found.', 'wemisc-lms' ),
					'back_to_items' => __( 'Back to levels', 'wemisc-lms' ),
				),
				'hierarchical'      => false,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'show_in_menu'      => false,
				'meta_box_cb'       => false,
				'rewrite'           => array( 'slug' => 'course-level' ),
				'capabilities'      => array(
					'manage_terms' => $cap,
					'edit_terms'   => $cap,
					'delete_terms' => $cap,
					'assign_terms' => $cap,
				),
			)
		);

		register_term_meta(
			'wemisc_category',
			'wemisc_image',
			array(
				'type'              => 'integer',
				'single'            => true,
				'sanitize_callback' => 'absint',
				'show_in_rest'      => true,
			)
		);

		$auth = static function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};
		$lesson_meta = array(
			'_wemisc_type'         => array( 'string', 'video' ),
			'_wemisc_video_source' => array( 'string', 'youtube' ),
			'_wemisc_video_url'    => array( 'string', '' ),
			'_wemisc_duration'     => array( 'string', '' ),
			'_wemisc_preview'      => array( 'boolean', false ),
			'_wemisc_section'      => array( 'integer', 0 ),
		);
		foreach ( $lesson_meta as $key => $def ) {
			register_post_meta(
				'wemisc_lesson',
				$key,
				array(
					'type'          => $def[0],
					'default'       => $def[1],
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => $auth,
				)
			);
		}
		register_post_meta(
			'wemisc_lesson',
			'_wemisc_resources',
			array(
				'type'          => 'array',
				'single'        => true,
				'default'       => array(),
				'auth_callback' => $auth,
				'show_in_rest'  => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'title' => array( 'type' => 'string' ),
								'url'   => array(
									'type'   => 'string',
								),
							),
						),
					),
				),
			)
		);
	}
}
