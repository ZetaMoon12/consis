<?php
/**
 * Vista del widget Tarjetas de recursos.
 *
 * @var \Consis\Core\Elementor\Widgets\Resource_Cards\Resource_Cards $widget
 * @var array<string, mixed>                                          $settings
 * @var array<int, array<string, mixed>>                              $items
 * @var string                                                        $layout
 * @var int                                                           $cycle
 * @var string                                                        $empty
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_arrow = '<svg width="22" height="10" viewBox="0 0 22 10" aria-hidden="true"><path d="M0 5h20M16 1l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>';
?>
<div <?php echo $widget->root_attributes( [ 'c-res', 'c-res--' . $layout, $cycle ? 'c-res--cycle' : '' ], $settings, $cycle ? [ 'data-res-cycle' => (string) $cycle ] : [] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $items ) : ?>
		<?php if ( 'feature' === $layout ) : ?>
			<?php foreach ( $items as $consis_i ) : ?>
				<article class="c-res__item c-res__feature elementor-repeater-item-<?php echo esc_attr( $consis_i['_id'] ); ?>">
					<div class="c-res__media">
						<?php
						if ( $consis_i['image'] ) {
							echo wp_get_attachment_image( (int) $consis_i['image'], 'consis-hero', false, [ 'class' => 'c-res__img', 'decoding' => 'async', 'alt' => '', 'sizes' => '(max-width: 767px) 92vw, 1000px' ] );
						}
						?>
						<?php if ( '' !== $consis_i['link_text'] && '' !== $consis_i['url'] ) : ?>
							<a class="c-res__overlay-btn c-btn c-btn--fill" href="<?php echo esc_url( $consis_i['url'] ); ?>"><?php echo esc_html( $consis_i['link_text'] ); ?></a>
						<?php endif; ?>
					</div>
					<div class="c-res__body">
						<?php if ( '' !== $consis_i['eyebrow'] ) : ?>
							<p class="c-res__eyebrow"><?php echo esc_html( $consis_i['eyebrow'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $consis_i['title'] ) : ?>
							<h3 class="c-res__title"><?php echo esc_html( $consis_i['title'] ); ?></h3>
						<?php endif; ?>
						<?php if ( '' !== $consis_i['text'] ) : ?>
							<p class="c-res__text"><?php echo esc_html( $consis_i['text'] ); ?></p>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		<?php else : ?>
			<ul class="c-res__grid" role="list">
				<?php
				foreach ( $items as $consis_i ) :
					$consis_style = '';
					if ( 'tiles' === $layout && $consis_i['c1'] ) {
						$consis_style = sprintf( '--res-1:%s;--res-2:%s;', $consis_i['c1'], $consis_i['c2'] ?: $consis_i['c1'] );
					} elseif ( 'folder' === $layout && $consis_i['c1'] ) {
						$consis_style = sprintf( '--res-tab:%s;', $consis_i['c1'] );
					}
					?>
					<li class="c-res__item elementor-repeater-item-<?php echo esc_attr( $consis_i['_id'] ); ?>">
						<article class="c-res__card c-card"<?php echo '' !== $consis_style ? ' style="' . esc_attr( $consis_style ) . '"' : ''; ?>>
							<?php
							if ( $consis_i['image'] && 'cards' === $layout ) {
								echo wp_get_attachment_image( (int) $consis_i['image'], 'consis-card', false, [ 'class' => 'c-res__thumb', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ] );
							}
							?>
							<?php if ( '' !== $consis_i['eyebrow'] ) : ?>
								<p class="c-res__eyebrow"><?php echo esc_html( $consis_i['eyebrow'] ); ?></p>
							<?php endif; ?>
							<h3 class="c-res__title"><?php echo esc_html( $consis_i['title'] ); ?></h3>
							<?php if ( '' !== $consis_i['text'] ) : ?>
								<p class="c-res__text"><?php echo esc_html( $consis_i['text'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $consis_i['link_text'] && '' !== $consis_i['url'] ) : ?>
								<a class="c-res__link" href="<?php echo esc_url( $consis_i['url'] ); ?>"><?php echo esc_html( $consis_i['link_text'] ); ?> <?php echo $consis_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
							<?php endif; ?>
						</article>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	<?php elseif ( '' !== $empty ) : ?>
		<p class="c-res__empty"><?php echo esc_html( $empty ); ?></p>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
