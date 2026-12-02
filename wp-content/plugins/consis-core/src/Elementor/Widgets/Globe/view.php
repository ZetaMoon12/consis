<?php
/**
 * Vista del widget Globo de presencia.
 *
 * @var \Consis\Core\Elementor\Widgets\Globe\Globe $widget
 * @var array<string, mixed>                        $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_metrics   = is_array( $settings['metrics'] ?? null ) ? $settings['metrics'] : [];
$consis_countries = is_array( $settings['countries'] ?? null ) ? $settings['countries'] : [];

// Modo video: la esfera gira (video de 8 s) y los pines se proyectan sobre ella.
// Orientación del fotograma 0 del video (lon. y lat. del centro) y segundos por vuelta.
$consis_video = 'video' === ( $settings['media_type'] ?? '' );
$consis_attrs = [ 'data-consis-globe' => (string) max( 100, (int) ( $settings['interval'] ?? 900 ) ) ];
if ( $consis_video ) {
	$consis_attrs['data-globe-track'] = '-129,33,8';
	// Secuencia de la escena fijada (solo actúa dentro de .is-pin-stage): pose de partida
	// (longitud al frente) y velocidad del tramo lento. Ver globe.js (setupSeq).
	if ( 'yes' === ( $settings['spin_intro'] ?? 'yes' ) ) {
		$consis_attrs['data-globe-seq']   = '1';
		$consis_attrs['data-globe-front'] = '-76';
		$consis_attrs['data-globe-slow']  = (string) round( max( 0.05, min( 1.0, (float) ( $settings['slow_speed'] ?? 0.11 ) ) ), 2 );
	}
	$consis_speed                     = (float) ( $settings['video_speed'] ?? 1 );
	if ( $consis_speed > 0 && abs( $consis_speed - 1 ) > 0.001 ) {
		$consis_attrs['data-globe-speed'] = (string) round( max( 0.1, min( 2.0, $consis_speed ) ), 2 );
	}
}

// Lon./lat. de cada país a partir de su x/y sobre el mapa plano (mapa-mundi.webp con el
// encuadre map_w/map_x/map_y; calibrado con EE. UU., México, Colombia, Ecuador y Brasil).
$consis_map_w = max( 1.0, (float) ( $settings['map_w']['size'] ?? 230 ) );
$consis_map_x = (float) ( $settings['map_x']['size'] ?? -14 );
$consis_map_y = (float) ( $settings['map_y']['size'] ?? 4 );
$consis_lonlat = static function ( float $x, float $y ) use ( $consis_map_w, $consis_map_x, $consis_map_y ): array {
	$lon = ( $x - $consis_map_x ) / $consis_map_w * 360 - 180;
	$lat = 4 + ( 41.9 - ( $y - ( $consis_map_y + 33 ) ) ) / ( 0.73 * $consis_map_w / 248 );
	return [ round( $lon, 2 ), round( max( -85, min( 85, $lat ) ), 2 ) ];
};
?>
<div <?php echo $widget->root_attributes( [ 'c-globe', $consis_video ? 'c-globe--video' : '', 'yes' === ( $settings['crop'] ?? '' ) ? 'c-globe--crop' : '' ], $settings, $consis_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="c-globe__head">
		<?php
		$widget->render_heading( 'title', 'c-globe__title', $settings );
		$widget->render_heading( 'subtitle', 'c-globe__subtitle', $settings );
		?>
	</div>

	<div class="c-globe__stage">
		<div class="c-globe__sphere">
			<?php $widget->render_media( 'media', 'c-globe__media', $settings ); ?>
			<span class="c-globe__shade" aria-hidden="true"></span>

			<?php if ( $consis_countries ) : ?>
				<ul class="c-globe__pins" aria-label="<?php esc_attr_e( 'Países con presencia', 'consis-core' ); ?>">
					<?php
					foreach ( $consis_countries as $consis_c ) :
						$consis_ll = $consis_lonlat( (float) ( $consis_c['x'] ?? 50 ), (float) ( $consis_c['y'] ?? 50 ) );
						?>
						<li class="c-globe__pin c-globe__pin--<?php echo 'left' === ( $consis_c['side'] ?? 'right' ) ? 'left' : 'right'; ?>"<?php echo $consis_video ? ' data-lon="' . esc_attr( (string) $consis_ll[0] ) . '" data-lat="' . esc_attr( (string) $consis_ll[1] ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> style="<?php echo esc_attr( sprintf( '--x:%s%%;--y:%s%%;', (float) ( $consis_c['x'] ?? 50 ), (float) ( $consis_c['y'] ?? 50 ) ) ); ?>">
							<span class="c-globe__dot" aria-hidden="true"></span>
							<span class="c-globe__label"><?php echo esc_html( (string) ( $consis_c['name'] ?? '' ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<?php if ( $consis_metrics ) : ?>
			<ul class="c-globe__metrics" role="list">
				<?php foreach ( $consis_metrics as $consis_m ) : ?>
					<li class="c-globe__metric">
						<span class="c-globe__metric-number">
							<span aria-hidden="true"><span data-counter data-ease="quad" data-duration="670" data-to="<?php echo esc_attr( (string) (float) ( $consis_m['number'] ?? 0 ) ); ?>"><?php echo esc_html( number_format_i18n( (float) ( $consis_m['number'] ?? 0 ) ) ); ?></span><?php echo esc_html( (string) ( $consis_m['suffix'] ?? '' ) ); ?></span>
							<span class="screen-reader-text"><?php echo esc_html( number_format_i18n( (float) ( $consis_m['number'] ?? 0 ) ) . (string) ( $consis_m['suffix'] ?? '' ) ); ?></span>
						</span>
						<span class="c-globe__metric-label"><?php echo nl2br( esc_html( (string) ( $consis_m['label'] ?? '' ) ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( '' !== trim( (string) ( $settings['btn_text'] ?? '' ) ) ) : ?>
			<div class="c-globe__cta"><?php $widget->render_button( 'btn', 'c-globe__btn', $settings ); ?></div>
		<?php endif; ?>
	</div>
</div>
