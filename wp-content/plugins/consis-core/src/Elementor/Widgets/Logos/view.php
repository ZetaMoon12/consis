<?php
/**
 * Vista del widget Logos de clientes.
 *
 * @var \Consis\Core\Elementor\Widgets\Logos\Logos $widget
 * @var array<string, mixed>                        $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_logos  = is_array( $settings['logos'] ?? null ) ? $settings['logos'] : [];
$consis_layout = 'grid' === ( $settings['layout'] ?? 'row' ) ? 'grid' : 'row';
$consis_mono   = 'mono' === ( $settings['mode'] ?? 'mono' );
$consis_extra  = [];
if ( 'row' === $consis_layout ) {
	$consis_extra['data-consis-logos'] = '';
	if ( 'yes' === ( $settings['marquee'] ?? 'yes' ) ) {
		$consis_extra['data-marquee'] = (string) max( 20, min( 300, (int) ( $settings['marquee_speed'] ?? 100 ) ) );
		if ( 'yes' === ( $settings['marquee_arrows'] ?? 'yes' ) ) {
			$consis_extra['data-marquee-arrows'] = 'yes';
		}
	}
}
?>
<div <?php echo $widget->root_attributes( [ 'c-logos', 'c-logos--' . $consis_layout, $consis_mono ? 'c-logos--mono' : '' ], $settings, $consis_extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-logos__title', $settings ); ?>

	<div class="c-logos__frame">
		<?php if ( 'row' === $consis_layout ) : ?>
			<button type="button" class="c-logos__arrow c-logos__arrow--prev" aria-label="<?php esc_attr_e( 'Logos anteriores', 'consis-core' ); ?>"><svg width="10" height="16" viewBox="0 0 10 16" aria-hidden="true"><path d="M9 1L2 8l7 7" fill="currentColor"/></svg></button>
		<?php endif; ?>

		<div class="c-logos__viewport">
		<ul class="c-logos__track" role="list">
			<?php
			foreach ( $consis_logos as $consis_logo ) :
				$consis_id   = (int) ( $consis_logo['image']['id'] ?? 0 );
				$consis_src  = $consis_id ? (string) wp_get_attachment_image_url( $consis_id, 'medium_large' ) : (string) ( $consis_logo['image']['url'] ?? '' );
				$consis_name = trim( (string) ( $consis_logo['name'] ?? '' ) ) ?: (string) get_post_meta( $consis_id, '_wp_attachment_image_alt', true );
				$consis_url  = (string) ( $consis_logo['link']['url'] ?? '' );
				if ( '' === $consis_src ) {
					continue;
				}
				?>
				<li class="c-logos__item elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_logo['_id'] ?? '' ) ); ?>">
					<?php if ( '' !== $consis_url ) : ?>
						<a href="<?php echo esc_url( $consis_url ); ?>" class="c-logos__link">
					<?php endif; ?>
					<?php if ( $consis_mono ) : ?>
						<span class="c-logos__mask" role="img" aria-label="<?php echo esc_attr( $consis_name ); ?>" style="<?php echo esc_attr( '--logo:url("' . esc_url( $consis_src ) . '")' ); ?>"></span>
					<?php else : ?>
						<img class="c-logos__img" src="<?php echo esc_url( $consis_src ); ?>" alt="<?php echo esc_attr( $consis_name ); ?>" loading="lazy" decoding="async">
					<?php endif; ?>
					<?php if ( '' !== $consis_url ) : ?>
						</a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		</div>

		<?php if ( 'row' === $consis_layout ) : ?>
			<button type="button" class="c-logos__toggle" hidden aria-pressed="false" aria-label="<?php esc_attr_e( 'Pausar desplazamiento de logos', 'consis-core' ); ?>"><svg class="c-logos__ico-pause" width="12" height="14" viewBox="0 0 12 14" aria-hidden="true"><path d="M1 0h3.5v14H1zM7.5 0H11v14H7.5z" fill="currentColor"/></svg><svg class="c-logos__ico-play" width="12" height="14" viewBox="0 0 12 14" aria-hidden="true"><path d="M1 0l10 7-10 7z" fill="currentColor"/></svg></button>
			<button type="button" class="c-logos__arrow c-logos__arrow--next" aria-label="<?php esc_attr_e( 'Logos siguientes', 'consis-core' ); ?>"><svg width="10" height="16" viewBox="0 0 10 16" aria-hidden="true"><path d="M1 1l7 7-7 7" fill="currentColor"/></svg></button>
		<?php endif; ?>
	</div>
</div>
