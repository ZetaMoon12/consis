<?php
/**
 * Vista del widget Pasos 1-5.
 *
 * @var \Consis\Core\Elementor\Widgets\Steps_H\Steps_H $widget
 * @var array<string, mixed>                            $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_steps = is_array( $settings['steps'] ?? null ) ? array_values( $settings['steps'] ) : [];
if ( ! $consis_steps ) {
	return;
}

$consis_uid    = 'steps-' . $widget->get_id();
$consis_active = 'first' === ( $settings['active'] ?? 'last' ) ? 0 : count( $consis_steps ) - 1;
$consis_hex    = static fn( string $key, string $default ): string => sanitize_hex_color( (string) ( $settings[ $key ] ?? '' ) ) ?: $default;
$consis_vars   = sprintf(
	'--step-a:%s;--step-a2:%s;--step-b:%s;--step-b2:%s;',
	$consis_hex( 'color_a', '#b8541d' ),
	$consis_hex( 'color_a2', '#f0b45a' ),
	$consis_hex( 'color_b', '#1f7436' ),
	$consis_hex( 'color_b2', '#3fb456' )
);
$consis_auto = 'yes' === ( $settings['autoplay'] ?? '' ) ? (string) max( 1000, (int) ( $settings['interval'] ?? 3500 ) ) : '0';
?>
<div <?php echo $widget->root_attributes( [ 'c-steps-h-wrap', 'yes' === ( $settings['mobile_numbers_only'] ?? '' ) ? 'c-steps-h-wrap--m-nums' : '', 'yes' === ( $settings['peek'] ?? '' ) ? 'c-steps-h-wrap--peek' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-steps-h__heading', $settings ); ?>
	<ol class="c-steps-h" style="<?php echo esc_attr( $consis_vars ); ?>" data-consis-steps-h="<?php echo esc_attr( $consis_auto ); ?>">
		<?php foreach ( $consis_steps as $consis_i => $consis_step ) : ?>
			<li class="c-steps-h__item <?php echo 0 === $consis_i % 2 ? 'is-a' : 'is-b'; ?><?php echo $consis_i === $consis_active ? ' is-active' : ''; ?>">
				<button type="button" class="c-steps-h__toggle" aria-expanded="<?php echo $consis_i === $consis_active ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( "{$consis_uid}-{$consis_i}" ); ?>">
					<span class="c-steps-h__num"><?php echo (int) ( $consis_i + 1 ); ?>.</span>
					<span class="c-steps-h__title"><?php echo esc_html( (string) ( $consis_step['title'] ?? '' ) ); ?></span>
				</button>
				<div class="c-steps-h__body" id="<?php echo esc_attr( "{$consis_uid}-{$consis_i}" ); ?>">
					<?php if ( '' !== trim( (string) ( $consis_step['text'] ?? '' ) ) ) : ?>
						<p class="c-steps-h__text"><?php echo esc_html( $consis_step['text'] ); ?></p>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>
</div>
