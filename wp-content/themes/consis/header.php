<?php
/**
 * Cabecera: documento, wp_head y header de Elementor (consis_layout).
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

use Consis\Theme\Core\Layout;

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Saltar al contenido', 'consis' ); ?></a>
<?php Layout::render( 'header' ); ?>
<main id="content" class="site-main">
