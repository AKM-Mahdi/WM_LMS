<?php
/**
 * Full-page student dashboard (used for the page chosen in Settings > Pages).
 *
 * @package Wemisc\LMS
 */

use Wemisc\LMS\Frontend\App;
use Wemisc\LMS\Frontend\Dashboard;

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php App::theme_script(); ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'wl-app-page' ); ?>>
<?php
wp_body_open();
echo Dashboard::app( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Dashboard::app().
wp_footer();
?>
</body>
</html>
