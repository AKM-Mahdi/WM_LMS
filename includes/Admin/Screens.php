<?php
/**
 * Design layer for native admin screens: body class, page header and the
 * category image field. Native list tables stay server-rendered; the look
 * comes from assets/css/admin.css.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Native screens.
 */
final class Screens {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_notices', array( __CLASS__, 'header' ), 1 );
		add_action( 'admin_footer-edit.php', array( __CLASS__, 'list_bar_script' ) );
		add_action( 'wemisc_category_add_form_fields', array( __CLASS__, 'image_field_add' ) );
		add_action( 'wemisc_category_edit_form_fields', array( __CLASS__, 'image_field_edit' ) );
		add_action( 'created_wemisc_category', array( __CLASS__, 'save_image' ) );
		add_action( 'edited_wemisc_category', array( __CLASS__, 'save_image' ) );
	}

	/**
	 * Is the current screen one of ours?
	 *
	 * @return bool
	 */
	public static function ours() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 0 === strpos( $page, 'wemisc-' ) || 0 === strpos( (string) $screen->post_type, 'wemisc_' ) || 0 === strpos( (string) $screen->taxonomy, 'wemisc_' );
	}

	/**
	 * Native list screens we restyle.
	 *
	 * @return array screen id => [ title, description, action label, action url ]
	 */
	private static function list_screens() {
		return array(
			'edit-wemisc_course'   => array( __( 'Courses', 'wemisc-lms' ), __( 'Create, edit and publish your courses.', 'wemisc-lms' ), __( 'Add new course', 'wemisc-lms' ), admin_url( 'post-new.php?post_type=wemisc_course' ) ),
			'edit-wemisc_category' => array( __( 'Course categories', 'wemisc-lms' ), __( 'Group courses by topic. Categories can have sub-categories.', 'wemisc-lms' ), '', '' ),
			'edit-wemisc_level'    => array( __( 'Course levels', 'wemisc-lms' ), __( 'Tell students who each course is for. Levels show on course cards and the course page.', 'wemisc-lms' ), '', '' ),
			'edit-wemisc_lesson'   => array( __( 'Lessons', 'wemisc-lms' ), __( 'Every lesson across your courses. Add lessons from a course\'s Curriculum tab.', 'wemisc-lms' ), '', '' ),
		);
	}

	/**
	 * Add body classes on our screens.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		if ( ! self::ours() ) {
			return $classes;
		}
		$screen   = get_current_screen();
		$classes .= ' wemisc-admin';
		if ( isset( self::list_screens()[ $screen->id ] ) ) {
			$classes .= ' wemisc-list';
		} elseif ( isset( $_GET['page'] ) && 0 === strpos( sanitize_key( $_GET['page'] ), 'wemisc-' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$classes .= ' wemisc-app';
		}
		return $classes;
	}

	/**
	 * Page header (breadcrumb, title, description, main action) on list screens.
	 * Printed before the native .wrap; the native heading is hidden by CSS.
	 */
	public static function header() {
		$screen  = get_current_screen();
		$screens = self::list_screens();
		if ( ! $screen || ! isset( $screens[ $screen->id ] ) ) {
			return;
		}
		list( $title, $desc, $label, $url ) = $screens[ $screen->id ];
		?>
		<div class="wl-page-head">
			<div class="wl-page-head-text">
				<h1><?php echo esc_html( $title ); ?></h1>
				<p><?php echo esc_html( $desc ); ?></p>
			</div>
			<?php if ( $label ) : ?>
				<div class="wl-actions">
					<a class="wl-btn wl-btn-primary" href="<?php echo esc_url( $url ); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0zM20 3v4M22 5h-4M4 17v2M5 18H3"/></svg><?php echo esc_html( $label ); ?></a>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Put the status tabs, search and filters on one row (like the design).
	 * The native list keeps working without it.
	 */
	public static function list_bar_script() {
		$screen = get_current_screen();
		if ( ! $screen || ! isset( self::list_screens()[ $screen->id ] ) ) {
			return;
		}
		wp_print_inline_script_tag(
			"(function(){var f=document.getElementById('posts-filter');if(!f)return;" .
			"var bar=document.createElement('div');bar.className='wl-listbar';" .
			"var tabs=document.querySelector('.wrap > .subsubsub');if(tabs)bar.appendChild(tabs);" .
			"var s=f.querySelector('p.search-box');if(s)bar.appendChild(s);" .
			"var a=f.querySelector('.tablenav.top .actions:not(.bulkactions)');if(a)bar.appendChild(a);" .
			"var sel=a&&a.querySelector('select');if(sel)sel.addEventListener('change',function(){var b=document.getElementById('post-query-submit');if(b)b.click();});" .
			"f.insertBefore(bar,f.firstChild);})();"
		);
	}

	/**
	 * Image picker markup + a few lines of JS (wp.media).
	 *
	 * @param int $image_id Attachment ID.
	 */
	private static function image_picker( $image_id ) {
		wp_enqueue_media();
		$url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
		?>
		<div class="wl-term-image">
			<input type="hidden" name="wemisc_image" value="<?php echo (int) $image_id; ?>">
			<img src="<?php echo esc_url( $url ); ?>" alt="" <?php echo $url ? '' : 'hidden'; ?>>
			<button type="button" class="wl-btn wl-term-image-pick"><?php esc_html_e( 'Upload image', 'wemisc-lms' ); ?></button>
			<button type="button" class="button-link wl-term-image-remove" <?php echo $url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'wemisc-lms' ); ?></button>
		</div>
		<?php wp_nonce_field( 'wemisc_term_image', 'wemisc_term_image_nonce' ); ?>
		<script>
		( function ( $ ) {
			var box = $( '.wl-term-image' );
			function set( id, url ) {
				box.find( 'input' ).val( id || '' );
				box.find( 'img' ).attr( 'src', url || '' ).prop( 'hidden', ! url );
				box.find( '.wl-term-image-remove' ).prop( 'hidden', ! url );
			}
			box.on( 'click', '.wl-term-image-pick', function () {
				var frame = wp.media( { library: { type: 'image' }, multiple: false } );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					set( a.id, ( a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail : a ).url );
				} );
				frame.open();
			} );
			box.on( 'click', '.wl-term-image-remove', function () { set( '', '' ); } );
			// The add form is submitted by Ajax and then cleared; clear the image too.
			$( document ).ajaxSuccess( function ( e, xhr, opts ) {
				if ( opts.data && opts.data.indexOf( 'action=add-tag' ) !== -1 ) { set( '', '' ); }
			} );
		} )( jQuery );
		</script>
		<?php
	}

	/**
	 * Image field on the "Add new category" form.
	 */
	public static function image_field_add() {
		echo '<div class="form-field"><label>' . esc_html__( 'Category image', 'wemisc-lms' ) . '</label>';
		self::image_picker( 0 );
		echo '</div>';
	}

	/**
	 * Image field on the edit category screen.
	 *
	 * @param \WP_Term $term Term.
	 */
	public static function image_field_edit( $term ) {
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Category image', 'wemisc-lms' ) . '</th><td>';
		self::image_picker( (int) get_term_meta( $term->term_id, 'wemisc_image', true ) );
		echo '</td></tr>';
	}

	/**
	 * Save the category image.
	 *
	 * @param int $term_id Term.
	 */
	public static function save_image( $term_id ) {
		if ( ! isset( $_POST['wemisc_image'], $_POST['wemisc_term_image_nonce'] ) || ! current_user_can( 'wemisc_manage_courses' ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['wemisc_term_image_nonce'] ), 'wemisc_term_image' ) ) {
			return;
		}
		$id = absint( $_POST['wemisc_image'] );
		$id ? update_term_meta( $term_id, 'wemisc_image', $id ) : delete_term_meta( $term_id, 'wemisc_image' );
	}
}
