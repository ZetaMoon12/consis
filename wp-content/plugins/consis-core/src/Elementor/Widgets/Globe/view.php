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
?>
<div <?php echo $widget->root_attributes( [ 'c-globe' ], $settings, [ 'data-consis-globe' => (string) max( 100, (int) ( $settings['interval'] ?? 1400 ) ) ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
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
					<?php foreach ( $consis_countries as $consis_c ) : ?>
						<li class="c-globe__pin c-globe__pin--<?php echo 'left' === ( $consis_c['side'] ?? 'right' ) ? 'left' : 'right'; ?>" style="<?php echo esc_attr( sprintf( '--x:%s%%;--y:%s%%;', (float) ( $consis_c['x'] ?? 50 ), (float) ( $consis_c['y'] ?? 50 ) ) ); ?>">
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
						<span class="c-globe__metric-number"><span data-counter data-to="<?php echo esc_attr( (string) (float) ( $consis_m['number'] ?? 0 ) ); ?>"><?php echo esc_html( number_format_i18n( (float) ( $consis_m['number'] ?? 0 ) ) ); ?></span><?php echo esc_html( (string) ( $consis_m['suffix'] ?? '' ) ); ?></span>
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
