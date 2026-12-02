<?php
/**
 * Vista del widget Galería en carrusel.
 *
 * @var \Consis\Core\Elementor\Widgets\Photo_Carousel\Photo_Carousel $widget
 * @var array<string, mixed>                                          $settings
 * @var array<int, array<string, mixed>>                              $photos
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

if ( ! $photos ) {
	return;
}
?>
<div <?php echo $widget->root_attributes( [ 'c-pcar', 'yes' === ( $settings['bleed'] ?? 'yes' ) ? 'c-pcar--bleed' : '' ], $settings, [ 'data-consis-pcar' => '1' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<div class="c-pcar__viewport swiper" role="region" aria-roledescription="carrusel" aria-label="<?php echo esc_attr( wp_strip_all_tags( (string) ( $settings['title_text'] ?? '' ) ) ?: __( 'Galería de fotos', 'consis-core' ) ); ?>">
		<ul class="c-pcar__track swiper-wrapper" role="list">
			<?php foreach ( $photos as $consis_i => $consis_p ) : ?>
				<li class="c-pcar__slide swiper-slide elementor-repeater-item-<?php echo esc_attr( (string) $consis_p['_id'] ); ?>" aria-label="<?php echo esc_attr( ( $consis_i + 1 ) . ' / ' . count( $photos ) ); ?>">
					<?php
					$consis_attrs = [
						'class'    => 'c-pcar__img',
						'loading'  => 'lazy',
						'decoding' => 'async',
						'sizes'    => '(max-width: 767px) 48vw, 400px',
					];
					if ( '' !== $consis_p['alt'] ) {
						$consis_attrs['alt'] = $consis_p['alt'];
					}
					echo wp_get_attachment_image( (int) $consis_p['id'], 'large', false, $consis_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
