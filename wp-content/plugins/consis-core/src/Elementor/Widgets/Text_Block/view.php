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
?>
<div <?php echo $widget->root_attributes( [ 'c-text-block' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-text-block__title', $settings ); ?>
	<div class="c-text-block__text"><?php echo wp_kses_post( (string) ( $settings['text'] ?? '' ) ); ?></div>
</div>
