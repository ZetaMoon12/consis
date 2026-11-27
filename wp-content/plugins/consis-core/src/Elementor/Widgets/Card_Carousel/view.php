<?php
/**
 * Vista del widget Carrusel de tarjetas.
 *
 * @var \Consis\Core\Elementor\Widgets\Card_Carousel\Card_Carousel $widget
 * @var array<string, mixed>                                        $settings
 * @var array<string, mixed>                                        $config
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_cards = is_array( $settings['cards'] ?? null ) ? $settings['cards'] : [];
if ( ! $consis_cards ) {
	return;
}

$consis_arrows = '';
if ( 'yes' === ( $settings['arrows'] ?? 'yes' ) ) {
	$consis_arrows = sprintf(
		'<div class="c-carousel__arrows"><button type="button" class="c-carousel__arrow c-carousel__arrow--prev" aria-label="%1$s"><svg width="34" height="14" viewBox="0 0 34 14" aria-hidden="true"><path d="M33 7H2M8 1L2 7l6 6" fill="none" stroke="currentColor" stroke-width="2"/></svg></button><button type="button" class="c-carousel__arrow c-carousel__arrow--next" aria-label="%2$s"><svg width="34" height="14" viewBox="0 0 34 14" aria-hidden="true"><path d="M1 7h31M26 1l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2"/></svg></button></div>',
		esc_attr__( 'Anterior', 'consis-core' ),
		esc_attr__( 'Siguiente', 'consis-core' )
	);
}
?>
<div <?php echo $widget->root_attributes( [ 'c-carousel', 'yes' === ( $settings['bleed'] ?? 'yes' ) ? 'c-carousel--bleed' : '' ], $settings, [ 'data-consis-carousel' => (string) wp_json_encode( $config ) ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings, $consis_arrows ); ?>

	<div class="c-carousel__viewport swiper" role="region" aria-roledescription="carrusel" aria-label="<?php echo esc_attr( wp_strip_all_tags( (string) ( $settings['title_text'] ?? '' ) ) ?: __( 'Tarjetas', 'consis-core' ) ); ?>">
		<ul class="c-carousel__track swiper-wrapper" role="list">
			<?php
			foreach ( $consis_cards as $consis_i => $consis_card ) :
				$consis_url  = (string) ( $consis_card['link']['url'] ?? '' );
				$consis_tag  = '' !== $consis_url ? 'a' : 'div';
				$consis_bg   = sprintf( '--card-c1:%s;--card-c2:%s;', sanitize_hex_color( (string) ( $consis_card['color_1'] ?? '' ) ) ?: '#203669', sanitize_hex_color( (string) ( $consis_card['color_2'] ?? '' ) ) ?: '#3f70dd' );
				$consis_logo = (int) ( $consis_card['logo']['id'] ?? 0 );
				?>
				<li class="c-carousel__slide swiper-slide elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_card['_id'] ?? '' ) ); ?>" aria-roledescription="diapositiva" aria-label="<?php echo esc_attr( ( $consis_i + 1 ) . ' / ' . count( $consis_cards ) ); ?>">
					<<?php echo tag_escape( $consis_tag ); ?> class="c-carousel__card c-card" style="<?php echo esc_attr( $consis_bg ); ?>"<?php echo 'a' === $consis_tag ? ' href="' . esc_url( $consis_url ) . '"' : ''; ?>>
						<?php if ( $consis_logo ) : ?>
							<?php echo wp_get_attachment_image( $consis_logo, 'medium', false, [ 'class' => 'c-carousel__logo', 'loading' => 'lazy', 'decoding' => 'async' ] ); ?>
						<?php elseif ( '' !== trim( (string) ( $consis_card['title'] ?? '' ) ) ) : ?>
							<span class="c-carousel__title"><?php echo esc_html( $consis_card['title'] ); ?>
								<?php if ( '' !== trim( (string) ( $consis_card['subtitle'] ?? '' ) ) ) : ?>
									<small><?php echo esc_html( $consis_card['subtitle'] ); ?></small>
								<?php endif; ?>
							</span>
						<?php endif; ?>
						<?php if ( '' !== trim( (string) ( $consis_card['text'] ?? '' ) ) ) : ?>
							<span class="c-carousel__text"><?php echo esc_html( $consis_card['text'] ); ?></span>
						<?php endif; ?>
					</<?php echo tag_escape( $consis_tag ); ?>>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
