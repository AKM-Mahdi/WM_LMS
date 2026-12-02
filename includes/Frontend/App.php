<?php
/**
 * Shared pieces for the full-page student screens (course player, dashboard):
 * brand, icons, theme toggle and the tiny dark-mode script.
 *
 * @package Wemisc\LMS
 */

namespace Wemisc\LMS\Frontend;

use Wemisc\LMS\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * App chrome.
 */
final class App {

	/**
	 * Outlined icon paths (24px grid, 2px stroke).
	 */
	const ICONS = array(
		'home'     => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
		'book'     => 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5v14zM20 17v4H6.5A2.5 2.5 0 0 1 4 18.5',
		'check'    => 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11',
		'note'     => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h5',
		'cart'     => 'M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0',
		'user'     => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
		'logout'   => 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9',
		'play'     => 'M7 4l13 8-13 8z',
		'text'     => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M16 13H8M16 17H8',
		'lock'     => 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4',
		'chevron'  => 'M6 9l6 6 6-6',
		'left'     => 'M15 18l-6-6 6-6',
		'right'    => 'M9 18l6-6-6-6',
		'tick'     => 'M20 6 9 17l-5-5',
		'x'        => 'M18 6 6 18M6 6l12 12',
		'search'   => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-4.4-4.4',
		'panel'    => 'M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zM15 3v18',
		'download' => 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3',
		'link'     => 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7',
		'external' => 'M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3',
		'trash'    => 'M3 6h18M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6',
		'pip'      => 'M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zM12 11h7v6h-7z',
		'pause'    => 'M6 5h4v14H6zM14 5h4v14h-4z',
		'expand'   => 'M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7',
		'gear'     => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.8 1.2V21a2 2 0 0 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0-1.2-2.9H3a2 2 0 0 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.9-1.2V3a2 2 0 0 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9H21a2 2 0 0 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z',
		'moon'     =>'M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z',
		'sun'      => 'M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4',
	);

	/**
	 * SVG icon markup (static, safe).
	 *
	 * @param string $name Icon.
	 * @param int    $size Pixels.
	 * @return string
	 */
	public static function icon( $name, $size = 16 ) {
		return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . esc_attr( self::ICONS[ $name ] ) . '"/></svg>';
	}

	/**
	 * Site brand: site icon (or first letter) + site name, linked home.
	 *
	 * @return string
	 */
	public static function brand() {
		$name = get_bloginfo( 'name' );
		$icon = get_site_icon_url( 64 );
		$mark = $icon
			? '<img src="' . esc_url( $icon ) . '" width="32" height="32" alt="">'
			: '<span class="wl-mark">' . esc_html( mb_strtoupper( mb_substr( $name ? $name : 'W', 0, 1 ) ) ) . '</span>';
		return '<a class="wl-brand" href="' . esc_url( home_url( '/' ) ) . '">' . $mark . '<span>' . esc_html( $name ) . '</span></a>';
	}

	/**
	 * Light / dark toggle button (handled by the head script).
	 *
	 * @return string
	 */
	public static function theme_toggle() {
		if ( ! Settings::get( 'dark_mode' ) ) {
			return '';
		}
		return '<button type="button" class="wl-icon-btn wl-theme" data-wemisc-theme aria-label="' . esc_attr__( 'Switch light or dark mode', 'wemisc-lms' ) . '" title="' . esc_attr__( 'Switch light or dark mode', 'wemisc-lms' ) . '"><span class="wl-when-light">' . self::icon( 'moon', 18 ) . '</span><span class="wl-when-dark">' . self::icon( 'sun', 18 ) . '</span></button>';
	}

	/**
	 * Print the dark-mode script in <head> so the page never flashes light.
	 * The choice is shared by the player and the dashboard.
	 */
	public static function theme_script() {
		if ( ! Settings::get( 'dark_mode' ) ) {
			return;
		}
		wp_print_inline_script_tag(
			"(function(d){var k='wemiscDark',h=d.documentElement;try{if(localStorage.getItem(k)==='1')h.classList.add('wl-dark')}catch(e){}" .
			"d.addEventListener('click',function(e){if(!e.target.closest('[data-wemisc-theme]'))return;var on=h.classList.toggle('wl-dark');try{localStorage.setItem(k,on?'1':'0')}catch(e){}})})(document);"
		);
	}

	/**
	 * Initials for an avatar circle.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function initials( $name ) {
		$out = '';
		foreach ( array_slice( preg_split( '/\s+/', trim( (string) $name ) ), 0, 2 ) as $w ) {
			$out .= mb_strtoupper( mb_substr( $w, 0, 1 ) );
		}
		return '' !== $out ? $out : '?';
	}

	/**
	 * "8 min" / "1 h 5 min" from a lesson length string.
	 *
	 * @param string $len  Length ("12:30", "6").
	 * @param string $type Lesson type.
	 * @return string e.g. "Video · 11 min", "Text · 6 min read".
	 */
	public static function lesson_meta( $len, $type ) {
		$types = \Wemisc\LMS\PostTypes::lesson_types();
		$label = isset( $types[ $type ] ) ? $types[ $type ] : $type;
		$mins  = (int) round( \Wemisc\LMS\Curriculum::seconds( $len ) / 60 );
		if ( ! $mins ) {
			return $label;
		}
		/* translators: %d: minutes */
		return $label . ' · ' . sprintf( 'text' === $type ? __( '%d min read', 'wemisc-lms' ) : __( '%d min', 'wemisc-lms' ), $mins );
	}
}
