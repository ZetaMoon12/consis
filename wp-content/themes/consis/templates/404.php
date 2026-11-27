<?php
/**
 * Error 404.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="section bg-dark-glow error-404">
	<div class="container">
		<p class="eyebrow">404</p>
		<h1><?php esc_html_e( 'No encontramos esta página', 'consis' ); ?></h1>
		<p><?php esc_html_e( 'Puede que el enlace haya cambiado. Vuelve al inicio para seguir navegando.', 'consis' ); ?></p>
		<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ir al inicio', 'consis' ); ?></a>
	</div>
</section>
<?php
get_footer();
