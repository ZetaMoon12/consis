<?php
/**
 * Vista del widget Validación / Badges.
 *
 * @var \Consis\Core\Elementor\Widgets\Badges\Badges $widget
 * @var array<string, mixed>                          $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_pills = is_array( $settings['pills'] ?? null ) ? $settings['pills'] : [];
?>
<div <?php echo $widget->root_attributes( [ 'c-badges', 'none' === ( $settings['media_type'] ?? 'image' ) ? 'c-badges--no-media' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_media( 'media', 'c-badges__media', $settings ); ?>
	<div class="c-badges__body">
		<?php
		$widget->render_heading( 'title', 'c-badges__title', $settings );
		$widget->render_heading( 'text', 'c-badges__text', $settings );
		?>
		<?php if ( $consis_pills ) : ?>
			<ul class="c-badges__pills" role="list">
				<?php foreach ( $consis_pills as $consis_pill ) : ?>
					<li class="elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_pill['_id'] ?? '' ) ); ?>">
						<?php if ( ! empty( $consis_pill['link']['url'] ) ) : ?>
							<a class="c-badges__pill" href="<?php echo esc_url( $consis_pill['link']['url'] ); ?>"><?php echo esc_html( (string) $consis_pill['text'] ); ?></a>
						<?php else : ?>
							<span class="c-badges__pill"><?php echo esc_html( (string) ( $consis_pill['text'] ?? '' ) ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</div>
