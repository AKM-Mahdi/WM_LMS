<?php
/**
 * Full-screen course player. Rendered on the server; the small
 * Interactivity API module (assets/js/player.js) adds the live parts.
 *
 * @package Wemisc\LMS
 */

use Wemisc\LMS\Access;
use Wemisc\LMS\Curriculum;
use Wemisc\LMS\Enrolment;
use Wemisc\LMS\Progress;
use Wemisc\LMS\Settings;
use Wemisc\LMS\Video;
use Wemisc\LMS\Rest\Routes;
use Wemisc\LMS\Frontend\App;

defined( 'ABSPATH' ) || exit;

the_post();
$wemisc_lesson    = get_post();
$wemisc_course_id = (int) $wemisc_lesson->post_parent;
$wemisc_user      = get_current_user_id();
$wemisc_reason    = Access::check( $wemisc_lesson->ID );

/**
 * Fires before a lesson is shown. $reason is '' when access is allowed.
 */
do_action( 'wemisc_before_lesson_access', $wemisc_lesson->ID, $wemisc_reason );

$wemisc_curr     = Curriculum::get( $wemisc_course_id );
$wemisc_settings = Settings::all();
$wemisc_admin    = current_user_can( 'wemisc_manage_courses' );
$wemisc_enrolled = $wemisc_user && Enrolment::is_enrolled( $wemisc_user, $wemisc_course_id );
$wemisc_rows     = $wemisc_enrolled ? Progress::for_course( $wemisc_user, $wemisc_course_id ) : array();
$wemisc_summary  = Progress::summary( $wemisc_user, $wemisc_course_id );
$wemisc_info     = Curriculum::lesson( $wemisc_lesson->ID );
$wemisc_row      = isset( $wemisc_rows[ $wemisc_lesson->ID ] ) ? $wemisc_rows[ $wemisc_lesson->ID ] : null;
$wemisc_done     = $wemisc_row && 'completed' === $wemisc_row->status;
$wemisc_resume   = $wemisc_settings['resume'] && $wemisc_row && ! $wemisc_done ? (int) $wemisc_row->position : 0;
$wemisc_ok       = '' === $wemisc_reason;
$wemisc_tracks   = $wemisc_ok && $wemisc_enrolled;
$wemisc_dash     = (int) $wemisc_settings['dashboard_page'];
$wemisc_back     = $wemisc_dash ? get_permalink( $wemisc_dash ) : get_permalink( $wemisc_course_id );
$wemisc_clock    = static function ( $s ) {
	return sprintf( '%02d:%02d', floor( $s / 60 ), $s % 60 );
};

// Previous / next lesson, and "Section 2 · Lesson 2 · 8 min".
$wemisc_ids   = $wemisc_curr['lesson_ids'];
$wemisc_pos   = array_search( $wemisc_lesson->ID, $wemisc_ids, true );
$wemisc_prev  = false !== $wemisc_pos && $wemisc_pos > 0 ? $wemisc_ids[ $wemisc_pos - 1 ] : 0;
$wemisc_next  = false !== $wemisc_pos && isset( $wemisc_ids[ $wemisc_pos + 1 ] ) ? $wemisc_ids[ $wemisc_pos + 1 ] : 0;
$wemisc_where = '';
foreach ( $wemisc_curr['sections'] as $wemisc_si => $wemisc_s ) {
	foreach ( $wemisc_s['lessons'] as $wemisc_li => $wemisc_l ) {
		if ( $wemisc_l['id'] === $wemisc_lesson->ID ) {
			$wemisc_mins = (int) round( Curriculum::seconds( $wemisc_l['duration'] ) / 60 );
			/* translators: 1: section number, 2: lesson number */
			$wemisc_where = sprintf( __( 'Chapter %1$d · Lesson %2$d', 'wemisc-lms' ), $wemisc_si + 1, $wemisc_li + 1 );
			/* translators: %d: minutes */
			$wemisc_where .= $wemisc_mins ? ' · ' . sprintf( __( '%d min', 'wemisc-lms' ), $wemisc_mins ) : '';
		}
	}
}

// Tabs. Each: label + callable that echoes the panel. Pro adds Quiz and AI summary via the filter.
$wemisc_tabs = array();
if ( $wemisc_ok ) {
	$wemisc_resources = get_post_meta( $wemisc_lesson->ID, '_wemisc_resources', true );
	$wemisc_resources = is_array( $wemisc_resources ) ? array_filter(
		$wemisc_resources,
		static function ( $r ) {
			return ! empty( $r['url'] );
		}
	) : array();
	$wemisc_tabs['overview'] = array(
		'label'  => __( 'Overview', 'wemisc-lms' ),
		'render' => static function () use ( $wemisc_resources ) {
			echo '<div class="wl-overview"><div class="wl-content">';
			the_content();
			echo '</div>';
			if ( $wemisc_resources ) {
				$uploads = wp_get_upload_dir()['baseurl'];
				echo '<div class="wl-card wl-resources"><h2>' . esc_html__( 'Resources', 'wemisc-lms' ) . '</h2><ul>';
				foreach ( $wemisc_resources as $r ) {
					$url   = $r['url'];
					$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
					$file  = 0 === strpos( $url, $uploads ) || preg_match( '~\.(pdf|zip|docx?|xlsx?|pptx?|csv|txt|png|jpe?g|mp3)$~i', $path );
					$ext   = strtoupper( pathinfo( $path, PATHINFO_EXTENSION ) );
					$title = ! empty( $r['title'] ) ? $r['title'] : basename( $path );
					/* translators: %s: file extension, e.g. PDF */
					$meta = $file ? ( $ext ? sprintf( __( '%s file', 'wemisc-lms' ), $ext ) : __( 'File', 'wemisc-lms' ) ) : preg_replace( '~^www\.~', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
					printf(
						'<li><a href="%1$s"%2$s><span class="wl-res-icon">%3$s</span><span class="wl-res-text"><strong>%4$s</strong><small>%5$s</small></span>%6$s</a></li>',
						esc_url( $url ),
						$file ? ' download' : ' target="_blank" rel="noopener"',
						App::icon( $file ? 'download' : 'link' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
						esc_html( $title ),
						esc_html( $meta ),
						$file ? '' : '<span class="wl-res-ext">' . App::icon( 'external', 14 ) . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
					);
				}
				echo '</ul></div>';
			}
			echo '</div>';
		},
	);
	if ( $wemisc_settings['notes'] && $wemisc_tracks ) {
		$wemisc_tabs['notes'] = array(
			'label'  => __( 'Notes', 'wemisc-lms' ),
			'count'  => true,
			'render' => static function () {
				?>
				<div class="wl-notes">
					<form class="wl-card wl-note-box" data-wp-on--submit="actions.addNote">
						<div class="wl-note-box-head">
							<label for="wl-note-text"><?php esc_html_e( 'Add a note', 'wemisc-lms' ); ?></label>
							<span class="wl-chip wl-chip-accent" data-wp-text="state.atTime"></span>
						</div>
						<textarea id="wl-note-text" rows="4" placeholder="<?php esc_attr_e( 'Write a note for this lesson…', 'wemisc-lms' ); ?>" data-wp-bind--value="state.note" data-wp-on--input="actions.typeNote"></textarea>
						<div class="wl-note-box-foot">
							<span><?php esc_html_e( 'Plain text only · only you can see your notes', 'wemisc-lms' ); ?></span>
							<button type="button" class="wl-btn" data-wp-on--click="actions.clearNote"><?php esc_html_e( 'Cancel', 'wemisc-lms' ); ?></button>
							<button type="submit" class="wl-btn wl-btn-primary"><?php esc_html_e( 'Save note', 'wemisc-lms' ); ?></button>
						</div>
					</form>
					<div class="wl-note-list" hidden data-wp-bind--hidden="!state.hasNotes">
						<div class="wl-note-list-title"><?php esc_html_e( 'My notes for this lesson', 'wemisc-lms' ); ?></div>
						<template data-wp-each--item="state.notes" data-wp-each-key="context.item.id">
							<div class="wl-card wl-note">
								<button type="button" class="wl-chip wl-chip-accent" data-wp-on--click="actions.seekNote" data-wp-text="context.item.label" title="<?php esc_attr_e( 'Jump to this moment', 'wemisc-lms' ); ?>"></button>
								<div class="wl-note-body"><p data-wp-text="context.item.text"></p><small data-wp-text="context.item.date"></small></div>
								<button type="button" class="wl-icon-btn" data-wp-on--click="actions.deleteNote" aria-label="<?php esc_attr_e( 'Delete note', 'wemisc-lms' ); ?>"><?php echo App::icon( 'trash' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
							</div>
						</template>
					</div>
					<div class="wl-empty" data-wp-bind--hidden="state.hasNotes"><?php esc_html_e( 'No notes yet. Your notes for this lesson will show here.', 'wemisc-lms' ); ?></div>
				</div>
				<?php
			},
		);
	}
}
$wemisc_tabs  = apply_filters( 'wemisc_player_tabs', $wemisc_tabs, $wemisc_lesson->ID, $wemisc_reason );
$wemisc_tab   = $wemisc_tabs ? array_key_first( $wemisc_tabs ) : '';
$wemisc_notes = isset( $wemisc_tabs['notes'] ) ? Routes::user_notes( $wemisc_user, $wemisc_lesson->ID ) : array();

/* translators: 1: lessons done, 2: total lessons, 3: percent */
$wemisc_progress_label = __( '%1$d of %2$d complete · %3$d%%', 'wemisc-lms' );
$wemisc_titles         = array();
foreach ( $wemisc_curr['sections'] as $wemisc_s ) {
	foreach ( $wemisc_s['lessons'] as $wemisc_l ) {
		if ( 'publish' === $wemisc_l['status'] || $wemisc_admin ) {
			$wemisc_titles[] = mb_strtolower( $wemisc_l['title'] );
		}
	}
}

wp_interactivity_state(
	'wemisc/player',
	array(
		'api'       => esc_url_raw( rest_url( Routes::NS . '/' ) ),
		'nonce'     => wp_create_nonce( 'wp_rest' ),
		'lesson'    => $wemisc_lesson->ID,
		'tracks'    => $wemisc_tracks,
		'done'      => $wemisc_done,
		'doneCount' => $wemisc_summary['done'],
		'total'     => $wemisc_summary['total'],
		'percent'   => $wemisc_summary['percent'],
		'resume'    => $wemisc_resume,
		'askResume' => $wemisc_resume > 5,
		'sideOpen'  => true,
		'search'    => '',
		'titles'    => $wemisc_titles,
		'tab'       => $wemisc_tab,
		'note'      => '',
		'notes'     => $wemisc_notes,
		'time'      => $wemisc_resume,
		'busy'      => false,
		'message'   => '',
		'custom'    => false,
		'playing'   => false,
		'inPip'     => false,
		'menuOpen'  => false,
		'rate'      => 1,
		'duration'  => 0,
		'i18n'      => array(
			'play'       => __( 'Play', 'wemisc-lms' ),
			'pause'      => __( 'Pause', 'wemisc-lms' ),
			'progress'   => $wemisc_progress_label,
			/* translators: %s: video time, e.g. 02:14 */
			'at'         => __( 'at %s', 'wemisc-lms' ),
			/* translators: %d: number of lessons */
			'found'      => __( '%d lessons found', 'wemisc-lms' ),
			'foundOne'   => __( '1 lesson found', 'wemisc-lms' ),
			'courseDone' => __( 'You finished the course. Well done!', 'wemisc-lms' ),
			'error'      => __( 'Something went wrong. Please try again.', 'wemisc-lms' ),
		),
	)
);
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php App::theme_script(); ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'wl-app-page' ); ?>>
<?php wp_body_open(); ?>
<div class="wl-app wl-player" data-wp-interactive="wemisc/player" data-wp-init="callbacks.init">
	<header class="wl-top">
		<?php echo App::brand(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in brand(). ?>
		<span class="wl-top-divider" aria-hidden="true"></span>
		<div class="wl-top-course">
			<a href="<?php echo esc_url( get_permalink( $wemisc_course_id ) ); ?>"><?php echo esc_html( get_the_title( $wemisc_course_id ) ); ?></a>
			<?php if ( $wemisc_enrolled ) : ?>
				<div class="wl-top-progress">
					<div class="wl-bar" role="progressbar" aria-label="<?php esc_attr_e( 'Course progress', 'wemisc-lms' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $wemisc_summary['percent']; ?>" data-wp-bind--aria-valuenow="state.percent"><i style="width:<?php echo (int) $wemisc_summary['percent']; ?>%" data-wp-style--width="state.percentWidth"></i></div>
					<span data-wp-text="state.progressText"><?php echo esc_html( sprintf( $wemisc_progress_label, $wemisc_summary['done'], $wemisc_summary['total'], $wemisc_summary['percent'] ) ); ?></span>
				</div>
			<?php else : ?>
				<?php /* translators: %d: lesson count */ ?>
				<span class="wl-muted"><?php echo esc_html( sprintf( _n( '%d lesson', '%d lessons', $wemisc_curr['count'], 'wemisc-lms' ), $wemisc_curr['count'] ) ); ?></span>
			<?php endif; ?>
		</div>
		<div class="wl-top-actions">
			<button type="button" class="wl-btn" hidden data-wp-bind--hidden="state.sideOpen" data-wp-on--click="actions.toggleSide" aria-controls="wl-content" aria-expanded="false"><?php echo App::icon( 'panel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Show course content', 'wemisc-lms' ); ?></button>
			<a class="wl-btn" href="<?php echo esc_url( $wemisc_back ); ?>"><?php echo App::icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $wemisc_dash ? esc_html__( 'My courses', 'wemisc-lms' ) : esc_html__( 'Course page', 'wemisc-lms' ); ?></a>
			<?php echo App::theme_toggle(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in theme_toggle(). ?>
		</div>
	</header>

	<div class="wl-layout">
		<main class="wl-main">
			<?php if ( ! $wemisc_ok ) : ?>
				<div class="wl-card wl-locked">
					<span class="wl-locked-icon"><?php echo App::icon( 'lock', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h1><?php the_title(); ?></h1>
					<p><?php echo esc_html( Access::message( $wemisc_reason ) ); ?></p>
					<?php if ( 'login' === $wemisc_reason ) : ?>
						<a class="wl-btn wl-btn-primary" href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>"><?php esc_html_e( 'Log in', 'wemisc-lms' ); ?></a>
					<?php elseif ( 'enrol' === $wemisc_reason ) : ?>
						<a class="wl-btn wl-btn-primary" href="<?php echo esc_url( get_permalink( $wemisc_course_id ) ); ?>"><?php esc_html_e( 'View course', 'wemisc-lms' ); ?></a>
					<?php elseif ( 'order' === $wemisc_reason && $wemisc_prev ) : ?>
						<a class="wl-btn wl-btn-primary" href="<?php echo esc_url( get_permalink( $wemisc_prev ) ); ?>"><?php esc_html_e( 'Go to previous lesson', 'wemisc-lms' ); ?></a>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<?php
				$wemisc_type  = $wemisc_info ? $wemisc_info['type'] : 'text';
				$wemisc_embed = 'video' === $wemisc_type && $wemisc_info ? Video::embed( $wemisc_info['source'], $wemisc_info['video'], $wemisc_resume ) : '';
				$wemisc_html5 = false !== strpos( $wemisc_embed, '<video' );
				if ( $wemisc_embed ) :
					?>
					<div class="wl-stage" data-wp-init="callbacks.video" data-wp-class--is-playing="state.playing">
						<?php echo $wemisc_embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Video::embed(). ?>
						<?php if ( $wemisc_html5 ) : ?>
							<button type="button" class="wl-big-play" hidden data-wp-bind--hidden="!state.showBigPlay" data-wp-on--click="actions.playPause" aria-label="<?php esc_attr_e( 'Play video', 'wemisc-lms' ); ?>"><?php echo App::icon( 'play', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
							<div class="wl-pip-note" hidden data-wp-bind--hidden="!state.inPip">
								<?php echo App::icon( 'pip', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Playing in picture-in-picture', 'wemisc-lms' ); ?></span>
								<button type="button" class="wl-btn wl-btn-ghost-dark" data-wp-on--click="actions.pip"><?php esc_html_e( 'Bring video back', 'wemisc-lms' ); ?></button>
							</div>
							<div class="wl-controls" hidden data-wp-bind--hidden="!state.custom">
								<input type="range" class="wl-seek" min="0" step="1" value="0" aria-label="<?php esc_attr_e( 'Seek', 'wemisc-lms' ); ?>" data-wp-bind--max="state.duration" data-wp-bind--value="state.time" data-wp-bind--aria-valuetext="state.timeLabel" data-wp-style----wl-p="state.seekPercent" data-wp-on--input="actions.seek">
								<div class="wl-ctrl-row">
									<button type="button" class="wl-ctrl wl-ctrl-play" data-wp-on--click="actions.playPause" data-wp-bind--aria-label="state.playLabel" aria-label="<?php esc_attr_e( 'Play', 'wemisc-lms' ); ?>">
										<span data-wp-bind--hidden="state.playing"><?php echo App::icon( 'play', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
										<span hidden data-wp-bind--hidden="!state.playing"><?php echo App::icon( 'pause', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									</button>
									<span class="wl-time" data-wp-text="state.timeLabel"></span>
									<button type="button" class="wl-ctrl wl-ctrl-menu" aria-haspopup="true" aria-controls="wl-speed-menu" aria-expanded="false" data-wp-bind--aria-expanded="state.menuOpen" data-wp-on--click="actions.toggleMenu" aria-label="<?php esc_attr_e( 'Playback speed', 'wemisc-lms' ); ?>"><?php echo App::icon( 'gear', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-wp-text="state.rateLabel">1x</span></button>
									<?php if ( $wemisc_settings['pip'] ) : ?>
										<button type="button" class="wl-ctrl" data-wp-on--click="actions.pip" aria-label="<?php esc_attr_e( 'Picture in picture', 'wemisc-lms' ); ?>" title="<?php esc_attr_e( 'Picture in picture', 'wemisc-lms' ); ?>"><?php echo App::icon( 'pip', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
									<?php endif; ?>
									<button type="button" class="wl-ctrl" data-wp-on--click="actions.fullscreen" aria-label="<?php esc_attr_e( 'Full screen', 'wemisc-lms' ); ?>" title="<?php esc_attr_e( 'Full screen', 'wemisc-lms' ); ?>"><?php echo App::icon( 'expand', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
								</div>
							</div>
							<div class="wl-menu" id="wl-speed-menu" role="menu" aria-label="<?php esc_attr_e( 'Playback speed', 'wemisc-lms' ); ?>" hidden data-wp-bind--hidden="!state.menuOpen" data-wp-on--keydown="actions.menuKey">
								<div class="wl-menu-title"><?php esc_html_e( 'Playback speed', 'wemisc-lms' ); ?></div>
								<div class="wl-speeds">
									<?php foreach ( array( 0.75, 1, 1.25, 1.5, 1.75, 2 ) as $wemisc_rate ) : ?>
										<button type="button" role="menuitemradio" data-wp-context='<?php echo esc_attr( wp_json_encode( array( 'rate' => $wemisc_rate ) ) ); ?>' aria-checked="<?php echo 1 === $wemisc_rate ? 'true' : 'false'; ?>" data-wp-bind--aria-checked="state.rateActive" data-wp-on--click="actions.setRate"><?php echo esc_html( $wemisc_rate ); ?>x</button>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>
						<?php if ( $wemisc_resume > 5 ) : ?>
							<div class="wl-resume" role="status" data-wp-bind--hidden="!state.askResume">
								<div>
									<strong><?php esc_html_e( 'Welcome back', 'wemisc-lms' ); ?></strong>
									<?php /* translators: %s: time, e.g. 02:14 */ ?>
									<span><?php echo esc_html( sprintf( __( 'You stopped at %s', 'wemisc-lms' ), $wemisc_clock( $wemisc_resume ) ) ); ?></span>
								</div>
								<button type="button" class="wl-btn wl-btn-ghost-dark" data-wp-on--click="actions.startOver"><?php esc_html_e( 'Start over', 'wemisc-lms' ); ?></button>
								<?php /* translators: %s: time, e.g. 02:14 */ ?>
								<button type="button" class="wl-btn wl-btn-primary" data-wp-on--click="actions.resumeVideo"><?php echo esc_html( sprintf( __( 'Resume %s', 'wemisc-lms' ), $wemisc_clock( $wemisc_resume ) ) ); ?></button>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="wl-lesson-head">
					<div class="wl-lesson-title">
						<div class="wl-muted"><?php echo esc_html( $wemisc_where ); ?></div>
						<h1><?php the_title(); ?></h1>
					</div>
					<div class="wl-lesson-actions">
						<?php if ( $wemisc_prev ) : ?>
							<a class="wl-btn" href="<?php echo esc_url( get_permalink( $wemisc_prev ) ); ?>"><?php esc_html_e( 'Previous', 'wemisc-lms' ); ?></a>
						<?php endif; ?>
						<?php if ( $wemisc_tracks ) : ?>
							<button type="button" class="wl-btn wl-complete" data-wp-on--click="actions.complete" data-wp-bind--disabled="state.done" data-wp-class--is-done="state.done" <?php disabled( $wemisc_done ); ?>>
								<?php echo App::icon( 'tick' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span class="wl-when-todo"><?php esc_html_e( 'Mark as complete', 'wemisc-lms' ); ?></span>
								<span class="wl-when-done"><?php esc_html_e( 'Completed', 'wemisc-lms' ); ?></span>
							</button>
						<?php endif; ?>
						<?php if ( $wemisc_next ) : ?>
							<a class="wl-btn wl-btn-primary" href="<?php echo esc_url( get_permalink( $wemisc_next ) ); ?>"><?php esc_html_e( 'Next lesson', 'wemisc-lms' ); ?><?php echo App::icon( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
						<?php else : ?>
							<a class="wl-btn wl-btn-primary" href="<?php echo esc_url( get_permalink( $wemisc_course_id ) ); ?>"><?php esc_html_e( 'Back to course', 'wemisc-lms' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
				<p class="wl-flash" hidden data-wp-bind--hidden="!state.message" data-wp-text="state.message"></p>

				<?php if ( $wemisc_tabs ) : ?>
					<div class="wl-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Lesson tabs', 'wemisc-lms' ); ?>">
						<?php foreach ( $wemisc_tabs as $wemisc_key => $wemisc_t ) : ?>
							<button type="button" role="tab" data-wp-context='<?php echo esc_attr( wp_json_encode( array( 'tab' => $wemisc_key ) ) ); ?>' data-wp-on--click="actions.tab" data-wp-bind--aria-selected="state.tabActive" aria-selected="<?php echo $wemisc_key === $wemisc_tab ? 'true' : 'false'; ?>">
								<?php echo esc_html( $wemisc_t['label'] ); ?>
								<?php if ( ! empty( $wemisc_t['count'] ) ) : ?>
									<span class="wl-chip" data-wp-text="state.noteCount"><?php echo (int) count( $wemisc_notes ); ?></span>
								<?php endif; ?>
							</button>
						<?php endforeach; ?>
					</div>
					<?php foreach ( $wemisc_tabs as $wemisc_key => $wemisc_t ) : ?>
						<section class="wl-panel" role="tabpanel" data-wp-context='<?php echo esc_attr( wp_json_encode( array( 'tab' => $wemisc_key ) ) ); ?>' data-wp-bind--hidden="!state.tabActive" <?php echo $wemisc_key === $wemisc_tab ? '' : 'hidden'; ?>>
							<?php call_user_func( $wemisc_t['render'] ); ?>
						</section>
					<?php endforeach; ?>
				<?php endif; ?>
			<?php endif; ?>
		</main>

		<aside class="wl-side" id="wl-content" aria-label="<?php esc_attr_e( 'Course content', 'wemisc-lms' ); ?>" data-wp-bind--hidden="!state.sideOpen">
			<div class="wl-side-head">
				<h2><?php esc_html_e( 'Course content', 'wemisc-lms' ); ?></h2>
				<button type="button" class="wl-icon-btn" data-wp-on--click="actions.toggleSide" aria-label="<?php esc_attr_e( 'Hide course content', 'wemisc-lms' ); ?>" aria-controls="wl-content" aria-expanded="true"><?php echo App::icon( 'x', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
			<div class="wl-side-search" role="search">
				<label for="wl-lesson-search" class="wl-sr"><?php esc_html_e( 'Search lessons', 'wemisc-lms' ); ?></label>
				<div class="wl-search">
					<?php echo App::icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input id="wl-lesson-search" type="text" placeholder="<?php esc_attr_e( 'Search lessons', 'wemisc-lms' ); ?>" data-wp-bind--value="state.search" data-wp-on--input="actions.search">
					<button type="button" class="wl-search-clear" hidden data-wp-bind--hidden="!state.search" data-wp-on--click="actions.clearSearch" aria-label="<?php esc_attr_e( 'Clear search', 'wemisc-lms' ); ?>"><?php echo App::icon( 'x', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				</div>
				<div class="wl-search-count" hidden data-wp-bind--hidden="!state.search" data-wp-text="state.foundText"></div>
			</div>
			<p class="wl-no-results" hidden data-wp-bind--hidden="!state.noResults"><?php esc_html_e( 'No lessons match your search.', 'wemisc-lms' ); ?></p>
			<?php
			$wemisc_prev_done = true;
			foreach ( $wemisc_curr['sections'] as $wemisc_s ) :
				$wemisc_visible = array_filter(
					$wemisc_s['lessons'],
					static function ( $l ) use ( $wemisc_admin ) {
						return 'publish' === $l['status'] || $wemisc_admin;
					}
				);
				if ( ! $wemisc_visible ) {
					continue;
				}
				$wemisc_has_current = in_array( $wemisc_lesson->ID, wp_list_pluck( $wemisc_visible, 'id' ), true );
				$wemisc_sec_done    = 0;
				$wemisc_sec_secs    = 0;
				foreach ( $wemisc_visible as $wemisc_l ) {
					$wemisc_sec_done += isset( $wemisc_rows[ $wemisc_l['id'] ] ) && 'completed' === $wemisc_rows[ $wemisc_l['id'] ]->status ? 1 : 0;
					$wemisc_sec_secs += Curriculum::seconds( $wemisc_l['duration'] );
				}
				$wemisc_sec_meta = $wemisc_enrolled
					/* translators: 1: done, 2: total */
					? sprintf( __( '%1$d / %2$d complete', 'wemisc-lms' ), $wemisc_sec_done, count( $wemisc_visible ) )
					/* translators: %d: lesson count */
					: sprintf( _n( '%d lesson', '%d lessons', count( $wemisc_visible ), 'wemisc-lms' ), count( $wemisc_visible ) );
				if ( $wemisc_sec_secs ) {
					/* translators: %d: minutes */
					$wemisc_sec_meta .= ' · ' . sprintf( __( '%d min', 'wemisc-lms' ), (int) round( $wemisc_sec_secs / 60 ) );
				}
				?>
				<details class="wl-sec" <?php echo $wemisc_has_current ? 'open' : ''; ?> data-wp-context='<?php echo esc_attr( wp_json_encode( array( 'ts' => array_map( 'mb_strtolower', wp_list_pluck( $wemisc_visible, 'title' ) ) ) ) ); ?>' data-wp-bind--hidden="state.secHidden">
					<summary>
						<span class="wl-sec-text"><strong><?php echo esc_html( $wemisc_s['title'] ); ?></strong><small><?php echo esc_html( $wemisc_sec_meta ); ?></small></span>
						<span class="wl-sec-chevron"><?php echo App::icon( 'chevron', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					</summary>
					<?php
					foreach ( $wemisc_visible as $wemisc_l ) :
						$wemisc_l_done    = isset( $wemisc_rows[ $wemisc_l['id'] ] ) && 'completed' === $wemisc_rows[ $wemisc_l['id'] ]->status;
						$wemisc_locked    = ! $wemisc_admin && ! $wemisc_l['preview'] && ( ! $wemisc_enrolled || ( $wemisc_settings['lessons_in_order'] && ! $wemisc_prev_done ) );
						$wemisc_locked    = (bool) apply_filters( 'wemisc_sidebar_locked', $wemisc_locked, $wemisc_l['id'], $wemisc_user );
						$wemisc_cur       = $wemisc_l['id'] === $wemisc_lesson->ID;
						$wemisc_state     = $wemisc_cur ? 'current' : ( $wemisc_l_done ? 'done' : ( $wemisc_locked ? 'locked' : 'open' ) );
						$wemisc_prev_done = $wemisc_l_done;
						?>
						<a class="wl-les is-<?php echo esc_attr( $wemisc_state ); ?>" href="<?php echo esc_url( $wemisc_l['url'] ); ?>" <?php echo $wemisc_cur ? 'aria-current="page"' : ''; ?> data-wp-context='<?php echo esc_attr( wp_json_encode( array( 't' => mb_strtolower( $wemisc_l['title'] ) ) ) ); ?>' data-wp-bind--hidden="state.lesHidden">
							<span class="wl-les-icon">
								<?php
								if ( 'current' === $wemisc_state ) {
									echo App::icon( 'play', 11 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								} elseif ( 'done' === $wemisc_state ) {
									echo App::icon( 'tick', 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								} elseif ( 'locked' === $wemisc_state ) {
									echo App::icon( 'lock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
								?>
							</span>
							<span class="wl-les-text"><span><?php echo esc_html( $wemisc_l['title'] ); ?></span><small><?php echo esc_html( App::lesson_meta( $wemisc_l['duration'], $wemisc_l['type'] ) ); ?><?php echo $wemisc_l['preview'] && ! $wemisc_enrolled ? ' · ' . esc_html__( 'Free preview', 'wemisc-lms' ) : ''; ?></small></span>
						</a>
					<?php endforeach; ?>
				</details>
			<?php endforeach; ?>
		</aside>
	</div>
</div>
<?php wp_footer(); ?>
</body>
</html>
