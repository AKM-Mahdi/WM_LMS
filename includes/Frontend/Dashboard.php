<?php
/**
 * Student dashboard. Server-rendered, no JavaScript (the theme toggle is a
 * few lines in <head>). On the dashboard page it fills the whole screen
 * (templates/dashboard.php); the block and shortcode render the same
 * layout without the app header.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS\Frontend;

use Wemisc\LMS\Curriculum;
use Wemisc\LMS\Enrolment;
use Wemisc\LMS\Install;
use Wemisc\LMS\Progress;
use Wemisc\LMS\WooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard.
 */
final class Dashboard {

	/**
	 * Menu items. Pro adds certificates, quiz results, announcements.
	 *
	 * @param int $courses Number of courses (badge).
	 * @return array key => [ label, icon, count ]
	 */
	public static function menu( $courses ) {
		$menu = array(
			'dashboard' => array( __( 'Dashboard', 'wemisc-lms' ), 'home', 0 ),
			'courses'   => array( __( 'My courses', 'wemisc-lms' ), 'book', $courses ),
			'notes'     => array( __( 'My notes', 'wemisc-lms' ), 'note', 0 ),
		);
		if ( WooCommerce::active() ) {
			$menu['orders'] = array( __( 'Orders', 'wemisc-lms' ), 'cart', 0 );
		}
		return apply_filters( 'wemisc_dashboard_tabs', $menu );
	}

	/**
	 * Block / shortcode output.
	 *
	 * @return string
	 */
	public static function render() {
		wp_enqueue_style( 'wemisc-app' );
		return self::app( false );
	}

	/**
	 * The dashboard app.
	 *
	 * @param bool $full Full page (with the app header).
	 * @return string
	 */
	public static function app( $full ) {
		$user = wp_get_current_user();
		$html = '<div class="wl-app wl-dash' . ( $full ? ' is-full' : '' ) . '">';
		if ( $full ) {
			$html .= self::header( $user );
		}
		if ( ! $user->exists() ) {
			return $html . '<div class="wl-card wl-login"><h1>' . esc_html__( 'Log in to see your courses', 'wemisc-lms' ) . '</h1>' . wp_login_form( array( 'echo' => false ) ) . '</div></div>';
		}

		$rows = Enrolment::for_user( $user->ID );
		$rows = array_values(
			array_filter(
				$rows,
				static function ( $r ) {
					return 'publish' === get_post_status( $r->course_id );
				}
			)
		);
		$menu = self::menu( count( $rows ) );
		$view = isset( $_GET['view'] ) ? sanitize_key( $_GET['view'] ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view = isset( $menu[ $view ] ) ? $view : 'dashboard';
		$base = remove_query_arg( array( 'view', 'filter' ) );

		$html .= '<div class="wl-dash-layout"><nav class="wl-dash-nav" aria-label="' . esc_attr__( 'Dashboard menu', 'wemisc-lms' ) . '">';
		foreach ( $menu as $key => $m ) {
			$url   = 'dashboard' === $key ? $base : add_query_arg( 'view', $key, $base );
			$html .= '<a href="' . esc_url( $url ) . '"' . ( $key === $view ? ' class="is-active" aria-current="page"' : '' ) . '>' . App::icon( $m[1], 18 ) . '<span>' . esc_html( $m[0] ) . '</span>' . ( $m[2] ? '<span class="wl-chip">' . (int) $m[2] . '</span>' : '' ) . '</a>';
		}
		$html .= '<a href="' . esc_url( self::account_url() ) . '">' . App::icon( 'gear', 18 ) . '<span>' . esc_html__( 'Settings', 'wemisc-lms' ) . '</span></a>';
		$html .= '<hr><a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . App::icon( 'logout', 18 ) . '<span>' . esc_html__( 'Log out', 'wemisc-lms' ) . '</span></a></nav>';

		$html .= '<main class="wl-dash-main"><div class="wl-dash-inner">';
		switch ( $view ) {
			case 'dashboard':
				$html .= self::home( $user, $rows, $base );
				break;
			case 'courses':
				$html .= '<h1>' . esc_html__( 'My courses', 'wemisc-lms' ) . '</h1>' . self::courses( $user->ID, $rows, add_query_arg( 'view', 'courses', $base ), 'all' );
				break;
			case 'notes':
				$html .= '<h1>' . esc_html__( 'My notes', 'wemisc-lms' ) . '</h1>' . self::notes( $user->ID );
				break;
			case 'orders':
				$html .= '<h1>' . esc_html__( 'Orders', 'wemisc-lms' ) . '</h1>' . self::orders( $user->ID );
				break;
			default:
				/**
				 * Render a custom dashboard view (Pro: certificates, quiz results).
				 */
				$html .= (string) apply_filters( 'wemisc_dashboard_tab_' . $view, '', $user->ID );
		}
		return $html . '</div></main></div></div>';
	}

	/**
	 * App header: brand, main link, theme toggle, user.
	 *
	 * @param \WP_User $user User.
	 * @return string
	 */
	private static function header( $user ) {
		$blog = (int) get_option( 'page_for_posts' );
		$html = '<header class="wl-top">' . App::brand() . '<nav class="wl-top-nav" aria-label="' . esc_attr__( 'Main', 'wemisc-lms' ) . '"><a href="' . esc_url( get_post_type_archive_link( 'wemisc_course' ) ) . '">' . esc_html__( 'All courses', 'wemisc-lms' ) . '</a>'
			. ( $blog ? '<a href="' . esc_url( get_permalink( $blog ) ) . '">' . esc_html( get_the_title( $blog ) ) . '</a>' : '' ) . '</nav>';
		$html .= '<div class="wl-top-actions">' . App::theme_toggle();
		if ( $user->exists() ) {
			$html .= '<div class="wl-user"><span class="wl-avatar">' . esc_html( App::initials( $user->display_name ) ) . '</span><span class="wl-user-text"><strong>' . esc_html( $user->display_name ) . '</strong><small>' . esc_html__( 'Student', 'wemisc-lms' ) . '</small></span></div>';
		}
		return $html . '</div></header>';
	}

	/**
	 * Where "Account" goes: WooCommerce account details, or the WP profile.
	 *
	 * @return string
	 */
	private static function account_url() {
		if ( WooCommerce::active() && function_exists( 'wc_get_account_endpoint_url' ) ) {
			return wc_get_account_endpoint_url( 'edit-account' );
		}
		return get_edit_profile_url();
	}

	/**
	 * Progress for each enrolment (one query per course, memoised).
	 *
	 * @param int      $user_id User.
	 * @param object[] $rows    Enrolments.
	 * @return array course_id => summary + status
	 */
	private static function progress( $user_id, $rows ) {
		$out = array();
		foreach ( $rows as $r ) {
			$sum    = Progress::summary( $user_id, (int) $r->course_id );
			$status = 'completed' === $r->status || ( $sum['total'] && $sum['done'] >= $sum['total'] ) ? 'done' : 'progress';

			$out[ (int) $r->course_id ] = $sum + array( 'status' => $status );
		}
		return $out;
	}

	/**
	 * Dashboard home: welcome, stats, courses, up next.
	 *
	 * @param \WP_User $user User.
	 * @param object[] $rows Enrolments.
	 * @param string   $base Base URL.
	 * @return string
	 */
	private static function home( $user, $rows, $base ) {
		$prog    = self::progress( $user->ID, $rows );
		$done    = count( array_filter( wp_list_pluck( $prog, 'status' ), static function ( $s ) {
			return 'done' === $s;
		} ) );
		$lessons = array_sum( wp_list_pluck( $prog, 'done' ) );
		$first   = $user->first_name ? $user->first_name : $user->display_name;

		// Closest course to finishing, for the welcome line.
		$closest = null;
		foreach ( $prog as $cid => $p ) {
			if ( 'progress' === $p['status'] && $p['total'] && ( ! $closest || $p['total'] - $p['done'] < $closest[1] ) ) {
				$closest = array( $cid, $p['total'] - $p['done'] );
			}
		}
		if ( $closest ) {
			/* translators: 1: lessons left, 2: course title */
			$sub = sprintf( _n( 'Pick up where you left off — you\'re %1$d lesson away from finishing %2$s.', 'Pick up where you left off — you\'re %1$d lessons away from finishing %2$s.', $closest[1], 'wemisc-lms' ), $closest[1], get_the_title( $closest[0] ) );
		} elseif ( $rows ) {
			$sub = __( 'You have finished all your courses. Time for something new?', 'wemisc-lms' );
		} else {
			$sub = __( 'Find a course and start learning today.', 'wemisc-lms' );
		}

		/* translators: %s: first name */
		$html  = '<div class="wl-welcome"><h1>' . esc_html( sprintf( __( 'Welcome back, %s', 'wemisc-lms' ), $first ) ) . '</h1><p>' . esc_html( $sub ) . '</p></div>';
		$html .= '<section class="wl-stats" aria-label="' . esc_attr__( 'Your stats', 'wemisc-lms' ) . '">'
			. self::stat( 'book', 'accent', count( $rows ), __( 'Enrolled courses', 'wemisc-lms' ) )
			. self::stat( 'check', 'green', $done, __( 'Completed', 'wemisc-lms' ) )
			. self::stat( 'note', 'amber', $lessons, __( 'Lessons completed', 'wemisc-lms' ) )
			. '</section>';

		$filter = isset( $_GET['filter'] ) ? sanitize_key( $_GET['filter'] ) : 'progress'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$html  .= '<div class="wl-dash-grid"><section class="wl-dash-courses" aria-labelledby="wl-my-courses"><div class="wl-section-head"><h2 id="wl-my-courses">' . esc_html__( 'My courses', 'wemisc-lms' ) . '</h2>' . self::filters( $base, $filter ) . '</div>'
			. self::cards( $user->ID, $rows, $prog, $filter ) . '</section>';

		$html .= '<aside class="wl-dash-aside">' . self::up_next( $user->ID, $prog ) . '</aside></div>';
		return $html;
	}

	/**
	 * Stat card.
	 *
	 * @param string $icon  Icon.
	 * @param string $tone  Tone.
	 * @param int    $value Number.
	 * @param string $label Label.
	 * @return string
	 */
	private static function stat( $icon, $tone, $value, $label ) {
		return '<div class="wl-card wl-stat"><span class="wl-stat-icon wl-tone-' . esc_attr( $tone ) . '">' . App::icon( $icon, 20 ) . '</span><div><strong>' . esc_html( number_format_i18n( $value ) ) . '</strong><span>' . esc_html( $label ) . '</span></div></div>';
	}

	/**
	 * In progress / Completed / All switch (links, no JavaScript).
	 *
	 * @param string $base   Base URL.
	 * @param string $filter Current.
	 * @return string
	 */
	private static function filters( $base, $filter ) {
		$html = '<div class="wl-seg" role="tablist" aria-label="' . esc_attr__( 'Filter courses', 'wemisc-lms' ) . '">';
		foreach ( array(
			'progress' => __( 'In progress', 'wemisc-lms' ),
			'done'     => __( 'Completed', 'wemisc-lms' ),
			'all'      => __( 'All', 'wemisc-lms' ),
		) as $key => $label ) {
			$html .= '<a role="tab" href="' . esc_url( add_query_arg( 'filter', $key, $base ) ) . '" aria-selected="' . ( $key === $filter ? 'true' : 'false' ) . '">' . esc_html( $label ) . '</a>';
		}
		return $html . '</div>';
	}

	/**
	 * Course cards.
	 *
	 * @param int      $user_id User.
	 * @param object[] $rows    Enrolments.
	 * @param array    $prog    Progress by course.
	 * @param string   $filter  progress|done|all.
	 * @return string
	 */
	private static function cards( $user_id, $rows, $prog, $filter ) {
		$tones = array( 'accent', 'teal', 'amber' );
		$html  = '';
		foreach ( $rows as $r ) {
			$id = (int) $r->course_id;
			$p  = $prog[ $id ];
			if ( 'all' !== $filter && $p['status'] !== $filter ) {
				continue;
			}
			$done   = 'done' === $p['status'];
			$next   = Progress::next_lesson( $user_id, $id );
			$url    = $done || ! $next ? get_permalink( $id ) : get_permalink( $next );
			$action = $done ? __( 'Review course', 'wemisc-lms' ) : ( $p['done'] ? __( 'Continue', 'wemisc-lms' ) : __( 'Start course', 'wemisc-lms' ) );
			$thumb  = get_the_post_thumbnail( $id, 'medium_large', array( 'loading' => 'lazy' ) );
			$author = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $id ) );
			/* translators: %d: lesson count */
			$meta = sprintf( _n( '%d lesson', '%d lessons', $p['total'], 'wemisc-lms' ), $p['total'] ) . ( $author ? ' · ' . $author : '' );

			$html .= '<article class="wl-card wl-course">'
				. '<a class="wl-course-thumb wl-tone-' . esc_attr( $tones[ $id % 3 ] ) . '" href="' . esc_url( get_permalink( $id ) ) . '" tabindex="-1" aria-hidden="true">' . ( $thumb ? $thumb : App::icon( 'book', 40 ) ) . ( $done ? '<span class="wl-badge-done">' . esc_html__( 'Completed', 'wemisc-lms' ) . '</span>' : '' ) . '</a>'
				. '<div class="wl-course-body"><div class="wl-muted">' . esc_html( $meta ) . '</div><h3><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h3>'
				. '<div class="wl-progress' . ( $done ? ' is-done' : '' ) . '"><div class="wl-bar" role="progressbar" aria-label="' . esc_attr( get_the_title( $id ) ) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int) $p['percent'] . '"><i style="width:' . (int) $p['percent'] . '%"></i></div><span>' . (int) $p['percent'] . '%</span></div>'
				. '<a class="wl-btn wl-btn-block" href="' . esc_url( $url ) . '">' . esc_html( $action ) . '</a></div></article>';
		}
		if ( '' === $html ) {
			$msg = $rows
				? ( 'done' === $filter ? __( 'No completed courses yet. Keep going!', 'wemisc-lms' ) : __( 'Nothing in progress right now.', 'wemisc-lms' ) )
				: __( 'You are not enrolled in any course yet.', 'wemisc-lms' );
			return '<div class="wl-empty">' . esc_html( $msg ) . ' <a href="' . esc_url( get_post_type_archive_link( 'wemisc_course' ) ) . '">' . esc_html__( 'Browse courses', 'wemisc-lms' ) . '</a></div>';
		}
		return '<div class="wl-course-grid">' . $html . '</div>';
	}

	/**
	 * Full "My courses" view.
	 *
	 * @param int      $user_id User.
	 * @param object[] $rows    Enrolments.
	 * @param string   $base    Base URL.
	 * @param string   $default Default filter.
	 * @return string
	 */
	private static function courses( $user_id, $rows, $base, $default ) {
		$filter = isset( $_GET['filter'] ) ? sanitize_key( $_GET['filter'] ) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '<div class="wl-section-head"><span></span>' . self::filters( $base, $filter ) . '</div>' . self::cards( $user_id, $rows, self::progress( $user_id, $rows ), $filter );
	}

	/**
	 * "Up next": the next lesson in each course in progress.
	 *
	 * @param int   $user_id User.
	 * @param array $prog    Progress by course.
	 * @return string
	 */
	private static function up_next( $user_id, $prog ) {
		$items = '';
		$n     = 0;
		foreach ( $prog as $cid => $p ) {
			if ( 'progress' !== $p['status'] || $n >= 4 ) {
				continue;
			}
			$next = Progress::next_lesson( $user_id, $cid );
			$l    = $next ? Curriculum::lesson( $next ) : null;
			if ( ! $l ) {
				continue;
			}
			++$n;
			$items .= '<a class="wl-next" href="' . esc_url( $l['url'] ) . '"><span class="wl-next-icon wl-tone-accent">' . App::icon( 'video' === $l['type'] ? 'play' : 'text' ) . '</span><span class="wl-next-text"><strong>' . esc_html( $l['title'] ) . '</strong><small>' . esc_html( get_the_title( $cid ) ) . '</small></span><span class="wl-chip">' . esc_html( $p['done'] ? __( 'Continue', 'wemisc-lms' ) : __( 'Start', 'wemisc-lms' ) ) . '</span></a>';
		}
		if ( '' === $items ) {
			$items = '<p class="wl-muted">' . esc_html__( 'Nothing waiting. Enrol in a course to see your next lessons here.', 'wemisc-lms' ) . '</p>';
		}
		$html = '<div class="wl-card wl-up-next"><h2>' . esc_html__( 'Up next', 'wemisc-lms' ) . '</h2>' . $items . '</div>';

		/**
		 * Filter the dashboard sidebar (Pro adds streaks and deadlines).
		 */
		return (string) apply_filters( 'wemisc_dashboard_aside', $html, $user_id );
	}

	/**
	 * Notes across lessons.
	 *
	 * @param int $user User.
	 * @return string
	 */
	private static function notes( $user ) {
		global $wpdb;
		$table = Install::table( 'notes' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT n.lesson_id, n.video_time, n.text, n.created_at, p.post_title, p.post_parent FROM {$table} n JOIN {$wpdb->posts} p ON p.ID = n.lesson_id WHERE n.user_id = %d ORDER BY n.id DESC LIMIT 100", $user ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $rows ) {
			return '<div class="wl-empty">' . esc_html__( 'Notes you take in lessons show up here.', 'wemisc-lms' ) . '</div>';
		}
		$html = '<div class="wl-note-list">';
		foreach ( $rows as $r ) {
			$t     = (int) $r->video_time;
			$html .= '<div class="wl-card wl-note"><span class="wl-chip wl-chip-accent">' . esc_html( sprintf( '%02d:%02d', floor( $t / 60 ), $t % 60 ) ) . '</span><div class="wl-note-body"><a href="' . esc_url( get_permalink( $r->lesson_id ) ) . '"><strong>' . esc_html( $r->post_title ) . '</strong></a><p>' . esc_html( $r->text ) . '</p><small>' . esc_html( get_the_title( $r->post_parent ) . ' · ' . get_date_from_gmt( $r->created_at, get_option( 'date_format' ) ) ) . '</small></div></div>';
		}
		return $html . '</div>';
	}

	/**
	 * WooCommerce orders.
	 *
	 * @param int $user User.
	 * @return string
	 */
	private static function orders( $user ) {
		$orders = wc_get_orders(
			array(
				'customer' => $user,
				'limit'    => 20,
			)
		);
		if ( ! $orders ) {
			return '<div class="wl-empty">' . esc_html__( 'No orders yet.', 'wemisc-lms' ) . '</div>';
		}
		$html = '<div class="wl-card wl-table-card"><table class="wl-table"><thead><tr><th>' . esc_html__( 'Order', 'wemisc-lms' ) . '</th><th>' . esc_html__( 'Date', 'wemisc-lms' ) . '</th><th>' . esc_html__( 'Status', 'wemisc-lms' ) . '</th><th>' . esc_html__( 'Total', 'wemisc-lms' ) . '</th></tr></thead><tbody>';
		foreach ( $orders as $o ) {
			$html .= '<tr><td><a href="' . esc_url( $o->get_view_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a></td><td>' . esc_html( wc_format_datetime( $o->get_date_created() ) ) . '</td><td><span class="wl-chip">' . esc_html( wc_get_order_status_name( $o->get_status() ) ) . '</span></td><td>' . wp_kses_post( $o->get_formatted_order_total() ) . '</td></tr>';
		}
		return $html . '</tbody></table></div>';
	}
}
