<?php
/**
 * Single course page. Added through the_content so it works in any theme
 * (block or classic) with no template files to override.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS\Frontend;

use Wemisc\LMS\Course;
use Wemisc\LMS\Curriculum;
use Wemisc\LMS\Enrolment;
use Wemisc\LMS\Progress;
use Wemisc\LMS\Video;
use Wemisc\LMS\WooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Course page.
 */
final class CoursePage {

	/**
	 * Guard against nested the_content calls.
	 *
	 * @var bool
	 */
	private static $busy = false;

	/**
	 * the_content filter.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function filter( $content ) {
		if ( self::$busy || ! is_singular( 'wemisc_course' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		self::$busy = true;
		$html       = self::render( get_the_ID(), $content );
		self::$busy = false;
		return $html;
	}

	/**
	 * Call to action for a course.
	 *
	 * @param int $id Course.
	 * @return string HTML.
	 */
	public static function cta( $id ) {
		$user = get_current_user_id();
		$curr = Curriculum::get( $id );

		if ( $user && Enrolment::is_enrolled( $user, $id ) ) {
			$sum  = Progress::summary( $user, $id );
			$next = Progress::next_lesson( $user, $id );
			$html = '<div class="wemisc-progress"><div class="wemisc-bar"><i style="width:' . (int) $sum['percent'] . '%"></i></div><span>' . esc_html(
				/* translators: %d: percent */
				sprintf( __( '%d%% complete', 'wemisc-lms' ), $sum['percent'] )
			) . '</span></div>';
			if ( $next ) {
				$label = $sum['done'] ? __( 'Continue learning', 'wemisc-lms' ) : __( 'Start learning', 'wemisc-lms' );
				$html .= '<a class="wemisc-btn" href="' . esc_url( get_permalink( $next ) ) . '">' . esc_html( $label ) . '</a>';
			}
			return $html;
		}

		if ( ! $curr['count'] ) {
			return '<p class="wemisc-muted">' . esc_html__( 'Lessons are coming soon.', 'wemisc-lms' ) . '</p>';
		}

		if ( Course::is_paid( $id ) ) {
			$url = WooCommerce::buy_url( $id );
			return $url
				? '<a class="wemisc-btn" href="' . esc_url( $url ) . '">' . esc_html__( 'Buy now', 'wemisc-lms' ) . '</a>'
				: '<p class="wemisc-muted">' . esc_html__( 'This course is not on sale right now.', 'wemisc-lms' ) . '</p>';
		}

		if ( ! $user ) {
			return '<a class="wemisc-btn" href="' . esc_url( wp_login_url( get_permalink( $id ) ) ) . '">' . esc_html__( 'Log in to enrol', 'wemisc-lms' ) . '</a>';
		}

		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
			. '<input type="hidden" name="action" value="wemisc_enrol"><input type="hidden" name="course_id" value="' . (int) $id . '">'
			. wp_nonce_field( 'wemisc_enrol_' . $id, '_wpnonce', true, false )
			. '<button class="wemisc-btn" type="submit">' . esc_html__( 'Enrol now — free', 'wemisc-lms' ) . '</button></form>';
	}

	/**
	 * Full course page body.
	 *
	 * @param int    $id      Course.
	 * @param string $content Description HTML.
	 * @return string
	 */
	public static function render( $id, $content ) {
		$curr     = Curriculum::get( $id );
		$user     = get_current_user_id();
		$enrolled = $user && ( Enrolment::is_enrolled( $user, $id ) || current_user_can( 'wemisc_manage_courses' ) );
		$rows     = $enrolled ? Progress::for_course( $user, $id ) : array();
		$levels   = get_the_terms( $id, 'wemisc_level' );
		$learn    = Course::lines( $id, '_wemisc_learn' );
		$reqs     = Course::lines( $id, '_wemisc_requirements' );
		$intro    = (string) get_post_meta( $id, '_wemisc_intro_video', true );

		ob_start();
		?>
		<div class="wemisc-course">
			<div class="wemisc-course-main">
				<?php if ( $intro ) : ?>
					<div class="wemisc-video"><?php echo Video::embed( '', $intro ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Video::embed(). ?></div>
				<?php endif; ?>

				<?php if ( $learn ) : ?>
					<section class="wemisc-box">
						<h2><?php esc_html_e( 'What you\'ll learn', 'wemisc-lms' ); ?></h2>
						<ul class="wemisc-checks">
							<?php foreach ( $learn as $line ) : ?>
								<li><?php echo esc_html( $line ); ?></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<div class="wemisc-description"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already filtered post content. ?></div>

				<?php if ( $reqs ) : ?>
					<section>
						<h2><?php esc_html_e( 'Requirements', 'wemisc-lms' ); ?></h2>
						<ul>
							<?php foreach ( $reqs as $line ) : ?>
								<li><?php echo esc_html( $line ); ?></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<section class="wemisc-curriculum">
					<h2><?php esc_html_e( 'Course content', 'wemisc-lms' ); ?></h2>
					<p class="wemisc-muted">
						<?php
						/* translators: 1: number of lessons, 2: total length */
						echo esc_html( sprintf( _n( '%1$d lesson · %2$s', '%1$d lessons · %2$s', $curr['count'], 'wemisc-lms' ), $curr['count'], Curriculum::human( $curr['duration'] ) ) );
						?>
					</p>
					<?php foreach ( $curr['sections'] as $i => $s ) : ?>
						<details class="wemisc-section" <?php echo 0 === $i ? 'open' : ''; ?>>
							<summary><?php echo esc_html( $s['title'] ); ?> <small><?php echo (int) count( $s['lessons'] ); ?></small></summary>
							<ul>
								<?php
								foreach ( $s['lessons'] as $l ) :
									if ( 'publish' !== $l['status'] ) {
										continue;
									}
									$open = $enrolled || $l['preview'];
									$done = isset( $rows[ $l['id'] ] ) && 'completed' === $rows[ $l['id'] ]->status;
									?>
									<li class="<?php echo $done ? 'is-done' : ''; ?>">
										<span class="wemisc-icon wemisc-icon-<?php echo esc_attr( $done ? 'done' : ( $open ? $l['type'] : 'lock' ) ); ?>" aria-hidden="true"></span>
										<?php if ( $open ) : ?>
											<a href="<?php echo esc_url( $l['url'] ); ?>"><?php echo esc_html( $l['title'] ); ?></a>
										<?php else : ?>
											<span><?php echo esc_html( $l['title'] ); ?></span>
										<?php endif; ?>
										<?php if ( $l['preview'] && ! $enrolled ) : ?>
											<span class="wemisc-tag"><?php esc_html_e( 'Preview', 'wemisc-lms' ); ?></span>
										<?php endif; ?>
										<small><?php echo esc_html( $l['duration'] ); ?></small>
									</li>
								<?php endforeach; ?>
							</ul>
						</details>
					<?php endforeach; ?>
				</section>
			</div>

			<aside class="wemisc-course-card">
				<div class="wemisc-price"><?php echo Course::price_html( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in price_html(). ?></div>
				<?php echo self::cta( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with escaping above. ?>
				<ul class="wemisc-meta">
					<li><span><?php esc_html_e( 'Lessons', 'wemisc-lms' ); ?></span><strong><?php echo (int) $curr['count']; ?></strong></li>
					<li><span><?php esc_html_e( 'Length', 'wemisc-lms' ); ?></span><strong><?php echo esc_html( Curriculum::human( $curr['duration'] ) ); ?></strong></li>
					<?php if ( $levels && ! is_wp_error( $levels ) ) : ?>
						<li><span><?php esc_html_e( 'Level', 'wemisc-lms' ); ?></span><strong><?php echo esc_html( $levels[0]->name ); ?></strong></li>
					<?php endif; ?>
				</ul>
				<?php do_action( 'wemisc_course_card', $id ); ?>
			</aside>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
