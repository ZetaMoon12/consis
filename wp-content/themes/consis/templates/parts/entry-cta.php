<?php
/**
 * Llamado a la acción al final de las plantillas de contenido.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_args = wp_parse_args(
	$args ?? [],
	[
		'title' => __( 'Hablemos de cómo modernizar tu core sin poner en riesgo tu operación.', 'consis' ),
		'text'  => '',
		'btn'   => __( 'Agenda una consultoría', 'consis' ),
		'url'   => home_url( '/contacto/#agenda' ),
	]
);
?>
<section class="entry-cta bg-dark-glow bg-dark-glow--top">
	<div class="container entry-cta__inner">
		<h2 class="entry-cta__title"><?php echo esc_html( $consis_args['title'] ); ?></h2>
		<?php if ( '' !== $consis_args['text'] ) : ?>
			<p class="entry-cta__text"><?php echo esc_html( $consis_args['text'] ); ?></p>
		<?php endif; ?>
		<a class="c-btn c-btn--light" href="<?php echo esc_url( $consis_args['url'] ); ?>"><?php echo esc_html( $consis_args['btn'] ); ?></a>
	</div>
</section>
