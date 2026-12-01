<?php
/**
 * Vista del widget Grid de funcionalidades.
 *
 * @var \Consis\Core\Elementor\Widgets\Features\Features $widget
 * @var array<string, mixed>                              $settings
 * @var array<string, mixed>                              $config
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_items    = is_array( $settings['items'] ?? null ) ? $settings['items'] : [];
$consis_carousel = 'carousel' === ( $settings['layout'] ?? 'grid' );
$consis_variant  = in_array( $settings['variant'] ?? 'illustration', [ 'illustration', 'photo', 'horizontal', 'text' ], true ) ? $settings['variant'] : 'illustration';
if ( ! $consis_items ) {
	return;
}

$consis_arrows = $consis_carousel ? sprintf(
	'<div class="c-features__arrows"><button type="button" class="c-features__arrow c-features__arrow--prev" aria-label="%1$s"><svg width="30" height="14" viewBox="0 0 34 14" aria-hidden="true"><path d="M33 7H2M8 1L2 7l6 6" fill="none" stroke="currentColor" stroke-width="2"/></svg></button><button type="button" class="c-features__arrow c-features__arrow--next" aria-label="%2$s"><svg width="30" height="14" viewBox="0 0 34 14" aria-hidden="true"><path d="M1 7h31M26 1l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2"/></svg></button></div>',
	esc_attr__( 'Anterior', 'consis-core' ),
	esc_attr__( 'Siguiente', 'consis-core' )
) : '';

$consis_extra = $consis_carousel ? [ 'data-consis-carousel' => (string) wp_json_encode( $config ) ] : [];
?>
<div <?php echo $widget->root_attributes( [ 'c-features', 'c-features--' . $consis_variant, $consis_carousel ? 'c-features--carousel' : '' ], $settings, $consis_extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings, $consis_arrows ); ?>

	<div class="<?php echo $consis_carousel ? 'c-features__viewport swiper' : 'c-features__wrap'; ?>">
		<ul class="c-features__grid<?php echo $consis_carousel ? ' swiper-wrapper' : ''; ?>" role="list">
			<?php
			foreach ( $consis_items as $consis_item ) :
				$consis_url = (string) ( $consis_item['link']['url'] ?? '' );
				$consis_tag = '' !== $consis_url ? 'a' : 'div';
				?>
				<li class="c-features__item<?php echo $consis_carousel ? ' swiper-slide' : ''; ?> elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_item['_id'] ?? '' ) ); ?>">
					<<?php echo tag_escape( $consis_tag ); ?> class="c-features__card c-card"<?php echo 'a' === $consis_tag ? ' href="' . esc_url( $consis_url ) . '"' : ''; ?>>
						<?php
						$consis_anim = \Consis\Core\Support\Inline_Video::from_ids( (int) ( $consis_item['anim_webm']['id'] ?? 0 ), (int) ( $consis_item['anim_alpha_mp4']['id'] ?? 0 ), (int) ( $consis_item['anim_poster']['id'] ?? 0 ) );
						?>
						<?php if ( $consis_anim ) : ?>
							<span class="c-features__media c-features__media--anim" aria-hidden="true">
								<?php \Consis\Core\Support\Inline_Video::render( $consis_anim, 'c-features__anim', sprintf( '--ar:%.4F;', $consis_anim['ratio'] ) ); ?>
							</span>
						<?php elseif ( ! empty( $consis_item['image']['id'] ) ) : ?>
							<span class="c-features__media">
								<?php echo wp_get_attachment_image( (int) $consis_item['image']['id'], 'medium_large', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '', 'sizes' => '(max-width: 767px) 90vw, 400px' ] ); ?>
							</span>
						<?php endif; ?>
						<span class="c-features__body">
						<span class="c-features__title"><?php echo esc_html( (string) ( $consis_item['title'] ?? '' ) ); ?></span>
						<?php if ( '' !== trim( (string) ( $consis_item['text'] ?? '' ) ) ) : ?>
							<span class="c-features__text"><?php echo esc_html( $consis_item['text'] ); ?></span>
						<?php endif; ?>
						</span>
					</<?php echo tag_escape( $consis_tag ); ?>>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
