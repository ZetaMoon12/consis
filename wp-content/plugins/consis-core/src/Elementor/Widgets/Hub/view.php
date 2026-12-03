<?php
/**
 * Vista del widget Integraciones (hub).
 *
 * @var \Consis\Core\Elementor\Widgets\Hub\Hub $widget
 * @var array<string, mixed>                    $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

use Elementor\Icons_Manager;

defined( 'ABSPATH' ) || exit;

$consis_nodes = is_array( $settings['nodes'] ?? null ) ? array_values( $settings['nodes'] ) : [];
$consis_has   = $consis_nodes || ! empty( $settings['center_image']['id'] );
$consis_count = max( 1, count( $consis_nodes ) );
// Con 2 nodos y logo central, el centro hace de tercer nodo (mismo tamaño) y forman un triángulo.
$consis_trio = 2 === count( $consis_nodes ) && ! empty( $settings['center_image']['id'] );

// Posición (% x, % y) de cada nodo.
$consis_pts = [];
foreach ( $consis_nodes as $consis_i => $consis_node ) {
	if ( $consis_trio ) {
		// Triángulo de círculos iguales: nodo 1 arriba, nodo 2 abajo a la derecha (el centro va abajo a la izquierda).
		$consis_pts[ $consis_i ] = 0 === $consis_i ? [ 50.0, 21.0 ] : [ 79.0, 67.0 ];
		continue;
	}
	// Con 3 nodos, triángulo con el vértice arriba (diseño de Plataforma); con otros, diagonal desde arriba a la izquierda.
	$consis_angle            = deg2rad( ( 3 === $consis_count ? -90 : -135 ) + 360 * $consis_i / $consis_count );
	$consis_pts[ $consis_i ] = [ 50 + 36 * cos( $consis_angle ), 50 + 36 * sin( $consis_angle ) ];
}

// Líneas finas entre nodos (solo se muestran en Plataforma y en el trío; el resto de hubs usa el aro).
$consis_poly = $consis_pts;
if ( $consis_trio ) {
	$consis_poly[] = [ 21.0, 67.0 ];
}
$consis_poly_str = '';
foreach ( $consis_poly as $consis_pt ) {
	$consis_poly_str .= sprintf( '%.2f,%.2f ', $consis_pt[0], $consis_pt[1] );
}
?>
<div <?php echo $widget->root_attributes( [ 'c-hub', $consis_has ? 'c-hub--diagram c-hub--' . ( 'right' === ( $settings['position'] ?? 'left' ) ? 'right' : 'left' ) : 'c-hub--text', $consis_trio ? 'c-hub--trio' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $consis_has ) : ?>
		<div class="c-hub__diagram">
			<?php if ( count( $consis_poly ) >= 3 ) : ?>
				<svg class="c-hub__lines" viewBox="0 0 100 100" aria-hidden="true" focusable="false"><polygon points="<?php echo esc_attr( trim( $consis_poly_str ) ); ?>"/></svg>
			<?php endif; ?>
			<div class="c-hub__center">
				<?php
				if ( ! empty( $settings['center_image']['id'] ) ) {
					echo wp_get_attachment_image( (int) $settings['center_image']['id'], 'medium', false, [ 'loading' => 'lazy', 'decoding' => 'async' ] );
				} else {
					echo '<span>' . esc_html( (string) ( $settings['center_text'] ?? '' ) ) . '</span>';
				}
				?>
			</div>
			<?php
			foreach ( $consis_nodes as $consis_i => $consis_node ) :
				$consis_pos   = sprintf( '--x:%.2f%%;--y:%.2f%%;', $consis_pts[ $consis_i ][0], $consis_pts[ $consis_i ][1] );
				$consis_label = trim( (string) ( $consis_node['label'] ?? '' ) );
				$consis_name  = trim( (string) ( $consis_node['name'] ?? '' ) ) ?: $consis_label;
				?>
				<span class="c-hub__node" style="<?php echo esc_attr( $consis_pos ); ?>"<?php echo '' !== $consis_name ? ' role="img" aria-label="' . esc_attr( $consis_name ) . '"' : ' aria-hidden="true"'; ?>>
					<?php
					if ( '' !== $consis_label ) {
						echo '<span class="c-hub__node-label" aria-hidden="true">' . esc_html( $consis_label ) . '</span>';
					} elseif ( ! empty( $consis_node['image']['id'] ) ) {
						echo wp_get_attachment_image( (int) $consis_node['image']['id'], 'thumbnail', false, [ 'alt' => '', 'loading' => 'lazy' ] );
					} elseif ( ! empty( $consis_node['icon']['value'] ) ) {
						Icons_Manager::render_icon( $consis_node['icon'], [ 'aria-hidden' => 'true' ] );
					}
					?>
				</span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="c-hub__body">
		<?php
		$widget->render_heading( 'title', 'c-hub__title', $settings );
		$widget->render_heading( 'text', 'c-hub__text', $settings );
		?>
	</div>
</div>
