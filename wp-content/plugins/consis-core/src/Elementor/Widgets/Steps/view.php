<?php
/**
 * Vista del widget Proceso / Camino.
 *
 * @var \Consis\Core\Elementor\Widgets\Steps\Steps $widget
 * @var array<string, mixed>                        $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

use Elementor\Icons_Manager;

defined( 'ABSPATH' ) || exit;

$consis_steps = is_array( $settings['steps'] ?? null ) ? $settings['steps'] : [];
// Bolas que recorren la línea: ciclo = recorrido / 0.36 (la animación ocupa el 36 % del ciclo, ver steps.scss).
$consis_balls = 'yes' === ( $settings['line'] ?? '' ) && 'yes' === ( $settings['balls'] ?? '' ) && count( $consis_steps ) > 1
	? max( 1, min( 10, (int) ( $settings['balls_count'] ?? 6 ) ) ) : 0;
$consis_trip  = max( 1.0, min( 12.0, (float) ( $settings['balls_speed'] ?? 3.5 ) ) );
$consis_cycle = round( $consis_trip / 0.36, 3 );

// Disposición con camino (AE): 2x2 / anillo / zigzag. El orden del DOM es siempre el de lectura.
$consis_n      = count( $consis_steps );
$consis_layout = in_array( $settings['path_layout'] ?? 'list', [ 'grid2', 'ring', 'zigzag' ], true ) ? $settings['path_layout'] : 'list';
if ( ( 'ring' === $consis_layout && 4 !== $consis_n ) || ( 'list' !== $consis_layout && $consis_n < 3 ) ) {
	$consis_layout = 'list';
}
$consis_pos = static function ( int $i ) use ( $consis_layout, $consis_n ): string {
	if ( 'ring' === $consis_layout ) {
		return [ 'top', 'right', 'bottom', 'left' ][ $i ] ?? 'top';
	}
	if ( 'zigzag' === $consis_layout ) {
		if ( 0 === $i ) {
			return 'left';
		}
		if ( $i === $consis_n - 1 ) {
			return 0 === ( $i % 2 ) ? 'right' : 'left';
		}
		return 'center';
	}
	return 0 === ( $i % 2 ) ? 'left' : 'right';
};
$consis_extra = [];
if ( $consis_balls ) {
	$consis_extra['data-steps-balls'] = '';
}
if ( 'list' !== $consis_layout ) {
	$consis_spawn                       = (float) ( $settings['balls_spawn'] ?? 0 );
	$consis_extra['data-steps-path']    = $consis_layout;
	$consis_extra['data-steps-count']   = (string) $consis_balls;
	$consis_extra['data-steps-travel']  = (string) $consis_trip;
	$consis_extra['data-steps-spawn']   = (string) ( $consis_spawn > 0 ? max( 0.3, min( 4.0, $consis_spawn ) ) : round( $consis_trip / max( 1, $consis_balls ), 3 ) );
}
?>
<div <?php echo $widget->root_attributes( [ 'c-steps', 'yes' === ( $settings['line'] ?? '' ) ? 'c-steps--line' : '', $consis_balls ? 'c-steps--balls' : '', 'list' !== $consis_layout ? 'c-steps--path c-steps--' . $consis_layout : '' ], $settings, $consis_extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $consis_steps ) : ?>
		<div class="c-steps__stage">
		<ol class="c-steps__list">
			<?php foreach ( array_values( $consis_steps ) as $consis_si => $consis_step ) : ?>
				<li class="c-steps__item elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_step['_id'] ?? '' ) ); ?>"<?php echo 'list' !== $consis_layout ? ' data-pos="' . esc_attr( $consis_pos( $consis_si ) ) . '" style="--row:' . (int) ( 'ring' === $consis_layout ? [ 1, 2, 3, 2 ][ $consis_si ] : $consis_si + 1 ) . '"' : ''; ?>>
					<span class="c-steps__icon" aria-hidden="true">
						<?php
						if ( ! empty( $consis_step['image']['id'] ) ) {
							echo wp_get_attachment_image( (int) $consis_step['image']['id'], 'thumbnail', false, [ 'alt' => '', 'loading' => 'lazy' ] );
						} elseif ( ! empty( $consis_step['icon']['value'] ) ) {
							Icons_Manager::render_icon( $consis_step['icon'], [ 'aria-hidden' => 'true' ] );
						}
						?>
					</span>
					<div class="c-steps__body">
						<p class="c-steps__title"><?php echo esc_html( (string) ( $consis_step['title'] ?? '' ) ); ?></p>
						<?php if ( '' !== trim( (string) ( $consis_step['text'] ?? '' ) ) ) : ?>
							<p class="c-steps__text"><?php echo esc_html( $consis_step['text'] ); ?></p>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php // Decorativos fuera de la lista: bolas CSS (la altura del recorrido la fija steps.js). ?>
		<?php if ( $consis_balls ) : ?>
			<div class="c-steps__balls" aria-hidden="true" style="<?php echo esc_attr( sprintf( '--steps-cycle:%Fs;--steps-n:%d;', $consis_cycle, $consis_balls ) ); ?>">
				<?php for ( $consis_b = 0; $consis_b < $consis_balls; $consis_b++ ) : ?>
					<i style="--i:<?php echo (int) $consis_b; ?>"></i>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
