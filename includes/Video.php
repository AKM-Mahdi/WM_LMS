<?php
/**
 * Video embeds without any player library.
 *
 * YouTube (privacy-enhanced domain) and Vimeo (do-not-track) report time
 * through postMessage, so the player needs no external API scripts. Resume
 * uses the providers' own start-time URL parameters.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS;

defined( 'ABSPATH' ) || exit;

/**
 * Video helper.
 */
final class Video {

	/**
	 * Detect the source from a URL.
	 *
	 * @param string $url URL.
	 * @return string youtube|vimeo|url
	 */
	public static function source( $url ) {
		if ( preg_match( '~(youtube\.com|youtu\.be|youtube-nocookie\.com)~i', $url ) ) {
			return 'youtube';
		}
		if ( preg_match( '~vimeo\.com~i', $url ) ) {
			return 'vimeo';
		}
		return 'url';
	}

	/**
	 * Embed markup.
	 *
	 * @param string $source youtube|vimeo|url (empty = detect).
	 * @param string $url    Video URL.
	 * @param int    $start  Start position in seconds.
	 * @return string HTML.
	 */
	public static function embed( $source, $url, $start = 0 ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		$source = $source ? $source : self::source( $url );
		$start  = max( 0, (int) $start );
		$html   = '';

		if ( 'youtube' === $source && preg_match( '~(?:v=|youtu\.be/|embed/|shorts/|live/)([\w-]{11})~', $url, $m ) ) {
			$src  = add_query_arg(
				array(
					'enablejsapi' => 1,
					'rel'         => 0,
					'start'       => $start,
					'origin'      => rawurlencode( home_url() ),
				),
				'https://www.youtube-nocookie.com/embed/' . $m[1]
			);
			$html = '<iframe data-provider="youtube" src="' . esc_url( $src ) . '" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen title="' . esc_attr__( 'Video', 'wemisc-lms' ) . '"></iframe>';
		} elseif ( 'vimeo' === $source && preg_match( '~vimeo\.com/(?:video/)?(\d+)(?:/(\w+))?~', $url, $m ) ) {
			$args = array( 'dnt' => 1 );
			if ( ! empty( $m[2] ) ) {
				$args['h'] = $m[2]; // Unlisted video hash.
			}
			$src  = add_query_arg( $args, 'https://player.vimeo.com/video/' . $m[1] ) . ( $start ? '#t=' . $start . 's' : '' );
			$html = '<iframe data-provider="vimeo" src="' . esc_url( $src ) . '" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen title="' . esc_attr__( 'Video', 'wemisc-lms' ) . '"></iframe>';
		} elseif ( 'url' === $source ) {
			$html = '<video data-provider="html5" src="' . esc_url( $url ) . '" controls playsinline preload="metadata" data-start="' . (int) $start . '"></video>';
		}

		/**
		 * Filter the video embed. Pro adds Bunny Stream and signed URLs here.
		 *
		 * @param string $html   Markup.
		 * @param string $source Source.
		 * @param string $url    URL.
		 * @param int    $start  Start seconds.
		 */
		return apply_filters( 'wemisc_video_embed', $html, $source, $url, $start );
	}
}
