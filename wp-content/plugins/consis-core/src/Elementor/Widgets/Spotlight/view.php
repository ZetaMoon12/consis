<?php
/**
 * Vista del widget Tarjeta destacada.
 *
 * @var \Consis\Core\Elementor\Widgets\Spotlight\Spotlight $widget
 * @var array<string, mixed>                                $settings
 * @var int                                                 $image
 * @var string                                              $motion
 * @var string                                              $side
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo $widget->root_attributes( [ 'c-spot', 'c-spot--img-' . $side, $image ? '' : 'c-spot--noimg' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $image ) : ?>
		<div class="c-spot__media c-spot__media--<?php echo esc_attr( $motion ); ?>" aria-hidden="true">
			<?php echo wp_get_attachment_image( $image, 'medium_large', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '', 'class' => 'c-spot__img' ] ); ?>
			<span class="c-spot__shadow"></span>
		</div>
	<?php endif; ?>
	<div class="c-spot__body">
		<?php $widget->render_heading( 'title', 'c-spot__title', $settings ); ?>
		<?php if ( '' !== trim( (string) ( $settings['text'] ?? '' ) ) ) : ?>
			<div class="c-spot__text"><?php echo wp_kses_post( (string) $settings['text'] ); ?></div>
		<?php endif; ?>
	</div>
</div>
