<?php
/**
 * Vista del widget Camino de pasos.
 *
 * @var \Consis\Core\Elementor\Widgets\Path_Steps\Path_Steps $widget
 * @var array<string, mixed>                                  $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_steps = array_values( array_filter( (array) ( $settings['steps'] ?? [] ), 'is_array' ) );

// Posiciones de los nodos (% de cada tramo), sanitizadas.
$consis_nodes = [];
foreach ( explode( ',', (string) ( $settings['node_positions'] ?? '' ) ) as $consis_p ) {
	if ( '' !== trim( $consis_p ) && is_numeric( trim( $consis_p ) ) ) {
		$consis_nodes[] = max( 0, min( 100, (float) trim( $consis_p ) ) );
	}
}

$consis_extra = [
	'data-pps-nodes' => implode( ',', $consis_nodes ),
	'data-pps-draw'  => 'yes' === ( $settings['draw'] ?? 'yes' ) ? '1' : '0',
	'data-pps-pop'   => 'yes' === ( $settings['nodes_pop'] ?? 'yes' ) ? '1' : '0',
	'data-pps-dur'   => (string) max( 0.4, min( 12.0, (float) ( $settings['duration'] ?? 2.4 ) ) ),
];
?>
<div <?php echo $widget->root_attributes( [ 'c-pps', 'yes' === ( $settings['ends_big'] ?? '' ) ? 'c-pps--ends-big' : '' ], $settings, $consis_extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $consis_steps ) : ?>
		<div class="c-pps__stage">
			<ol class="c-pps__list">
				<?php foreach ( $consis_steps as $consis_i => $consis_step ) : ?>
					<li class="c-pps__item elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_step['_id'] ?? '' ) ); ?>" data-side="<?php echo 0 === ( $consis_i % 2 ) ? 'left' : 'right'; ?>">
						<h3 class="c-pps__title"><?php echo esc_html( (string) ( $consis_step['title'] ?? '' ) ); ?></h3>
						<?php if ( '' !== trim( (string) ( $consis_step['text'] ?? '' ) ) ) : ?>
							<p class="c-pps__text"><?php echo esc_html( (string) $consis_step['text'] ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<span class="c-pps__probe" aria-hidden="true"></span>
		</div>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
