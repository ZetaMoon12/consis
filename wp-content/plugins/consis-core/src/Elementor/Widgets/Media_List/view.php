<?php
/**
 * Vista del widget Imagen con lista.
 *
 * @var \Consis\Core\Elementor\Widgets\Media_List\Media_List $widget
 * @var array<string, mixed>                                  $settings
 * @var array<int, array<string, mixed>>                      $rows
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_start = 'left' === ( $settings['start'] ?? 'right' ) ? 0 : 1;
?>
<div <?php echo $widget->root_attributes( [ 'c-mlist', 'wide' === ( $settings['layout'] ?? '' ) ? 'c-mlist--wide' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>
	<?php foreach ( $rows as $consis_i => $consis_r ) : ?>
		<div class="c-mlist__row<?php echo ( ( $consis_i + $consis_start ) % 2 ) ? ' is-image-right' : ''; ?> elementor-repeater-item-<?php echo esc_attr( $consis_r['_id'] ); ?>">
			<?php if ( $consis_r['image'] ) : ?>
				<div class="c-mlist__media"><?php echo wp_get_attachment_image( (int) $consis_r['image'], 'consis-card', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '', 'class' => 'c-mlist__img', 'sizes' => '(max-width: 767px) 92vw, 520px' ] ); ?></div>
			<?php endif; ?>
			<div class="c-mlist__body">
				<h3 class="c-mlist__title"><?php echo esc_html( $consis_r['title'] ); ?></h3>
				<?php if ( $consis_r['items'] ) : ?>
					<ul class="c-mlist__items">
						<?php foreach ( $consis_r['items'] as $consis_item ) : ?>
							<li><?php echo esc_html( $consis_item ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
	<?php if ( '' !== trim( (string) ( $settings['note'] ?? '' ) ) ) : ?>
		<p class="c-mlist__note"><?php echo esc_html( (string) $settings['note'] ); ?></p>
	<?php endif; ?>
	<?php $widget->render_section_foot( $settings ); ?>
</div>
