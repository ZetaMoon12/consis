<?php
/**
 * Vista del widget Texto destacado.
 *
 * @var \Consis\Core\Elementor\Widgets\Text_Block\Text_Block $widget
 * @var array<string, mixed>                                  $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_media = 'none' !== ( $settings['media_type'] ?? 'none' );
$consis_cls   = [ 'c-text-block' ];
if ( 'yes' === ( $settings['subheads_style'] ?? '' ) ) {
	$consis_cls[] = 'c-text-block--subheads';
}
if ( $consis_media ) {
	$consis_cls[] = 'c-text-block--media';
	$consis_cls[] = 'start' === ( $settings['media_side'] ?? 'end' ) ? 'c-text-block--media-start' : 'c-text-block--media-end';
}
?>
<div <?php echo $widget->root_attributes( $consis_cls, $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="c-text-block__main">
		<?php $widget->render_heading( 'title', 'c-text-block__title', $settings ); ?>
		<div class="c-text-block__text"><?php echo wp_kses_post( (string) ( $settings['text'] ?? '' ) ); ?></div>
	</div>
	<?php if ( $consis_media ) : ?>
		<?php $widget->render_media( 'media', 'c-text-block__media', $settings ); ?>
	<?php endif; ?>
</div>
