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
?>
<div <?php echo $widget->root_attributes( [ 'c-steps', 'yes' === ( $settings['line'] ?? '' ) ? 'c-steps--line' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $consis_steps ) : ?>
		<ol class="c-steps__list">
			<?php foreach ( $consis_steps as $consis_step ) : ?>
				<li class="c-steps__item elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_step['_id'] ?? '' ) ); ?>">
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
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
