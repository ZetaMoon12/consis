<?php
/**
 * Vista del widget Tarjetas con ilustración.
 *
 * @var \Consis\Core\Elementor\Widgets\Illustrated_Cards\Illustrated_Cards $widget
 * @var array<string, mixed>                                                $settings
 * @var array<int, array<string, mixed>>                                    $cards
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo $widget->root_attributes( [ 'c-icards' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $cards ) : ?>
		<ul class="c-icards__grid" role="list">
			<?php foreach ( $cards as $consis_c ) : ?>
				<li class="c-icards__card elementor-repeater-item-<?php echo esc_attr( $consis_c['_id'] ); ?>">
					<?php if ( $consis_c['image'] ) : ?>
						<div class="c-icards__media">
							<?php echo wp_get_attachment_image( (int) $consis_c['image'], 'large', false, [ 'class' => 'c-icards__img', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '', 'sizes' => '(max-width: 767px) 92vw, 420px' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
					<h3 class="c-icards__title"><?php echo esc_html( $consis_c['title'] ); ?></h3>
					<?php if ( '' !== trim( $consis_c['text'] ) ) : ?>
						<p class="c-icards__text"><?php echo esc_html( $consis_c['text'] ); ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
