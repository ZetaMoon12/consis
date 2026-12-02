<?php
/**
 * Vista del widget Líneas de negocio.
 *
 * @var \Consis\Core\Elementor\Widgets\Business_Lines\Business_Lines $widget
 * @var array<string, mixed>                                          $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

use Elementor\Icons_Manager;

defined( 'ABSPATH' ) || exit;

$consis_items = is_array( $settings['items'] ?? null ) ? $settings['items'] : [];
$consis_uid   = 'lines-' . $widget->get_id();
$consis_auto  = 'yes' === ( $settings['autoplay'] ?? '' ) && count( $consis_items ) > 1
	? ' data-autoplay="' . esc_attr( (string) max( 1500, (int) ( $settings['autoplay_interval'] ?? 3500 ) ) ) . '"'
	: '';
?>
<div <?php echo $widget->root_attributes( [ 'c-lines-wrap', 'yes' === ( $settings['icons_only_closed'] ?? '' ) ? 'c-lines-wrap--icons' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $consis_items ) : ?>
		<div class="c-lines" data-consis-lines data-trigger="<?php echo 'click' === ( $settings['trigger'] ?? 'hover' ) ? 'click' : 'hover'; ?>"<?php echo $consis_auto; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado arriba. ?>>
			<?php
			foreach ( $consis_items as $consis_i => $consis_item ) :
				$consis_open = 0 === $consis_i;
				$consis_bg   = sprintf( '--line-c1:%s;--line-c2:%s;', sanitize_hex_color( (string) ( $consis_item['color_1'] ?? '' ) ) ?: '#b8541d', sanitize_hex_color( (string) ( $consis_item['color_2'] ?? '' ) ) ?: '#f0b45a' );
				$consis_url  = (string) ( $consis_item['link']['url'] ?? '' );
				?>
				<div class="c-lines__item elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_item['_id'] ?? '' ) ); ?><?php echo $consis_open ? ' is-active' : ''; ?>" style="<?php echo esc_attr( $consis_bg ); ?>">
					<button type="button" class="c-lines__toggle" aria-expanded="<?php echo $consis_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( "{$consis_uid}-{$consis_i}" ); ?>">
						<span class="c-lines__icon" aria-hidden="true">
							<?php
							if ( ! empty( $consis_item['image']['id'] ) ) {
								echo wp_get_attachment_image( (int) $consis_item['image']['id'], 'thumbnail', false, [ 'alt' => '', 'loading' => 'lazy' ] );
							} elseif ( ! empty( $consis_item['icon']['value'] ) ) {
								Icons_Manager::render_icon( $consis_item['icon'], [ 'aria-hidden' => 'true' ] );
							}
							?>
						</span>
						<span class="c-lines__title"><?php echo esc_html( (string) ( $consis_item['title'] ?? '' ) ); ?></span>
					</button>
					<div class="c-lines__content" id="<?php echo esc_attr( "{$consis_uid}-{$consis_i}" ); ?>">
						<div class="c-lines__content-inner">
							<?php if ( '' !== trim( (string) ( $consis_item['text'] ?? '' ) ) ) : ?>
								<p class="c-lines__text"><?php echo esc_html( $consis_item['text'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $consis_url && '' !== trim( (string) ( $consis_item['link_text'] ?? '' ) ) ) : ?>
								<a class="c-lines__link" href="<?php echo esc_url( $consis_url ); ?>"><?php echo esc_html( $consis_item['link_text'] ); ?>
									<svg width="22" height="10" viewBox="0 0 22 10" aria-hidden="true"><path d="M0 5h20M16 1l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
								</a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
