<?php
/**
 * Vista del widget Pasos en ciclo.
 *
 * @var \Consis\Core\Elementor\Widgets\Cycle_Steps\Cycle_Steps $widget
 * @var array<string, mixed>                                    $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

use Consis\Core\Elementor\Widgets\Cycle_Steps\Cycle_Steps;

defined( 'ABSPATH' ) || exit;

$consis_steps = is_array( $settings['steps'] ?? null ) ? array_values( $settings['steps'] ) : [];
$consis_n     = count( $consis_steps );
if ( $consis_n < 2 ) {
	return;
}

$consis_w  = (float) Cycle_Steps::W;
$consis_h  = (float) Cycle_Steps::H;
$consis_cx = 600.0;
$consis_ring = 'ring' === ( $settings['design'] ?? '' ) && 5 === $consis_n;
$consis_cy   = $consis_ring ? 372.0 : 348.0;
$consis_rr = 118.0; // Radio del anillo interior.
$consis_ra = 345.0; // Radio de los arcos exteriores.
$consis_nr = 29.0;  // Radio de los nodos.
$consis_pt = static function ( float $r, float $deg ) use ( $consis_cx, $consis_cy ): array {
	$rad = deg2rad( $deg );
	return [ $consis_cx + $r * sin( $rad ), $consis_cy - $r * cos( $rad ) ];
};
$consis_f  = static fn( float $v ): string => rtrim( rtrim( number_format( $v, 2, '.', '' ), '0' ), '.' );

// Ángulo (grados, horario desde arriba) de cada paso.
$consis_angle = static fn( int $i ): float => $i * 360 / $consis_n;

// Arcos: con 4 pasos, los del diseño (uno por cuadrante, simétricos respecto a los ejes);
// con otro número, centrados entre cada par de pasos.
$consis_arcs = [];
if ( 4 === $consis_n ) {
	$consis_arcs = [ [ 38, 77 ], [ 103, 142 ], [ 218, 257 ], [ 283, 322 ] ];
} else {
	$consis_span = min( 39.0, 0.4 * 360 / $consis_n );
	for ( $consis_i = 0; $consis_i < $consis_n; $consis_i++ ) {
		$consis_mid    = $consis_angle( $consis_i ) + 180 / $consis_n;
		$consis_arcs[] = [ $consis_mid - $consis_span / 2, $consis_mid + $consis_span / 2 ];
	}
}

// Posición de cada texto (unidades de diseño): [centro x, y, ancho, ¿y es el borde superior?].
$consis_blocks = [];
if ( 4 === $consis_n ) {
	$consis_blocks = [ [ 600, 5, 410, true ], [ 978, 281, 430, true ], [ 600, 600, 440, true ], [ 222, 281, 425, true ] ];
} else {
	for ( $consis_i = 0; $consis_i < $consis_n; $consis_i++ ) {
		$consis_rad      = deg2rad( $consis_angle( $consis_i ) );
		$consis_blocks[] = [ 600 + 378 * sin( $consis_rad ), 348 - 300 * cos( $consis_rad ), 420, false ];
	}
}

// Diseño "ring" (Cumplimiento, 5 pasos): sin nodos, anillo central grande y arcos amplios; textos por posición del render.
if ( $consis_ring ) {
	$consis_rr     = 140.0;
	$consis_ra     = 315.0;
	$consis_arcs   = [];
	for ( $consis_i = 0; $consis_i < 5; $consis_i++ ) {
		$consis_mid    = $consis_i * 72 + 36;
		$consis_arcs[] = [ $consis_mid - 22, $consis_mid + 22 ];
	}
	$consis_blocks = [ [ 600, 3, 420, true ], [ 955, 275, 400, true ], [ 880, 555, 440, true ], [ 315, 555, 440, true ], [ 262, 275, 400, true ] ];
}

$consis_uid     = 'cyc-' . $widget->get_id();
$consis_animate = 'yes' === ( $settings['animate'] ?? 'yes' );
?>
<div <?php echo $widget->root_attributes( [ 'c-cycle', $consis_ring ? 'c-cycle--ring' : '' ], $settings, [ 'data-cycle' => $consis_animate ? 'anim' : 'static' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-cycle__title', $settings ); ?>

	<div class="c-cycle__stage">
		<svg class="c-cycle__art" viewBox="0 0 <?php echo (int) $consis_w; ?> <?php echo (int) $consis_h; ?>" aria-hidden="true" focusable="false">
			<defs>
				<?php foreach ( $consis_arcs as $consis_i => [ $consis_a, $consis_b ] ) : ?>
					<?php
					[ $consis_x1, $consis_y1 ] = $consis_pt( $consis_ra, (float) $consis_a );
					[ $consis_x2, $consis_y2 ] = $consis_pt( $consis_ra, (float) $consis_b );
					?>
					<linearGradient id="<?php echo esc_attr( "{$consis_uid}-g{$consis_i}" ); ?>" gradientUnits="userSpaceOnUse" x1="<?php echo esc_attr( $consis_f( $consis_x1 ) ); ?>" y1="<?php echo esc_attr( $consis_f( $consis_y1 ) ); ?>" x2="<?php echo esc_attr( $consis_f( $consis_x2 ) ); ?>" y2="<?php echo esc_attr( $consis_f( $consis_y2 ) ); ?>">
						<stop offset="0" style="stop-color:var(--cycle-arc);stop-opacity:.35"/>
						<stop offset="1" style="stop-color:var(--cycle-arc);stop-opacity:1"/>
					</linearGradient>
				<?php endforeach; ?>
			</defs>

			<circle class="c-cycle__ring" cx="<?php echo esc_attr( $consis_f( $consis_cx ) ); ?>" cy="<?php echo esc_attr( $consis_f( $consis_cy ) ); ?>" r="<?php echo esc_attr( $consis_f( $consis_rr ) ); ?>" pathLength="1"/>

			<?php foreach ( $consis_arcs as $consis_i => [ $consis_a, $consis_b ] ) : ?>
				<?php
				[ $consis_x1, $consis_y1 ] = $consis_pt( $consis_ra, (float) $consis_a );
				[ $consis_x2, $consis_y2 ] = $consis_pt( $consis_ra, (float) $consis_b );
				?>
				<path class="c-cycle__arc" style="--i:<?php echo (int) $consis_i; ?>;stroke:url(#<?php echo esc_attr( "{$consis_uid}-g{$consis_i}" ); ?>)" pathLength="1" d="M<?php echo esc_attr( $consis_f( $consis_x1 ) . ',' . $consis_f( $consis_y1 ) ); ?>A<?php echo esc_attr( $consis_f( $consis_ra ) . ',' . $consis_f( $consis_ra ) ); ?> 0 0 1 <?php echo esc_attr( $consis_f( $consis_x2 ) . ',' . $consis_f( $consis_y2 ) ); ?>"/>
			<?php endforeach; ?>

			<?php for ( $consis_i = 0; $consis_i < $consis_n; $consis_i++ ) : ?>
				<?php [ $consis_x, $consis_y ] = $consis_pt( $consis_rr, $consis_angle( $consis_i ) ); ?>
				<circle class="c-cycle__node" style="--i:<?php echo (int) $consis_i; ?>" cx="<?php echo esc_attr( $consis_f( $consis_x ) ); ?>" cy="<?php echo esc_attr( $consis_f( $consis_y ) ); ?>" r="<?php echo esc_attr( $consis_f( $consis_nr ) ); ?>"/>
			<?php endfor; ?>
		</svg>

		<ol class="c-cycle__list">
			<?php foreach ( $consis_steps as $consis_i => $consis_step ) : ?>
				<?php
				[ $consis_bx, $consis_by, $consis_bw, $consis_top ] = $consis_blocks[ $consis_i ];
				$consis_style = sprintf(
					'--i:%1$d;left:%2$s%%;top:%3$s%%;width:%4$s%%;',
					$consis_i,
					$consis_f( $consis_bx / $consis_w * 100 ),
					$consis_f( $consis_by / $consis_h * 100 ),
					$consis_f( $consis_bw / $consis_w * 100 )
				);
				?>
				<li class="c-cycle__step<?php echo $consis_top ? ' is-top-anchored' : ''; ?>" style="<?php echo esc_attr( $consis_style ); ?>">
					<h3 class="c-cycle__step-title"><?php echo esc_html( (string) ( $consis_step['title'] ?? '' ) ); ?></h3>
					<?php if ( '' !== trim( (string) ( $consis_step['text'] ?? '' ) ) ) : ?>
						<p class="c-cycle__step-text"><?php echo esc_html( (string) $consis_step['text'] ); ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</div>
