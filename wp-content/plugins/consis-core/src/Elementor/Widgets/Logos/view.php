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
?>
<div <?php echo $widget->root_attributes( [ 'c-logos', 'c-logos--' . $consis_layout, $consis_mono ? 'c-logos--mono' : '' ], $settings, 'row' === $consis_layout ? [ 'data-consis-logos' => '' ] : [] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-logos__title', $settings ); ?>

	<div class="c-logos__frame">
		<?php if ( 'row' === $consis_layout ) : ?>
			<button type="button" class="c-logos__arrow c-logos__arrow--prev" aria-label="<?php esc_attr_e( 'Logos anteriores', 'consis-core' ); ?>"><svg width="10" height="16" viewBox="0 0 10 16" aria-hidden="true"><path d="M9 1L2 8l7 7" fill="currentColor"/></svg></button>
		<?php endif; ?>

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

		<?php if ( 'row' === $consis_layout ) : ?>
			<button type="button" class="c-logos__arrow c-logos__arrow--next" aria-label="<?php esc_attr_e( 'Logos siguientes', 'consis-core' ); ?>"><svg width="10" height="16" viewBox="0 0 10 16" aria-hidden="true"><path d="M1 1l7 7-7 7" fill="currentColor"/></svg></button>
		<?php endif; ?>
	</div>
</div>
