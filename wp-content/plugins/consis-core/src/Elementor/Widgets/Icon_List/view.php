<?php
/**
 * Vista del widget Lista con iconos.
 *
 * @var \Consis\Core\Elementor\Widgets\Icon_List\Icon_List $widget
 * @var array<string, mixed>                                $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

use Elementor\Icons_Manager;

defined( 'ABSPATH' ) || exit;

$consis_items   = is_array( $settings['items'] ?? null ) ? $settings['items'] : [];
$consis_variant = in_array( $settings['variant'] ?? 'light', [ 'dark', 'card' ], true ) ? $settings['variant'] : 'light';
$consis_media   = 'none' !== ( $settings['media_type'] ?? 'none' );

if ( ! $consis_items ) {
	return;
}
?>
<div <?php echo $widget->root_attributes( [ 'c-icon-list', 'c-icon-list--' . $consis_variant, 'card' === $consis_variant ? 'c-icon-list--dark' : '', 'yes' === ( $settings['dividers'] ?? '' ) ? 'c-icon-list--dividers' : '', $consis_media ? 'c-icon-list--has-media' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-icon-list__title', $settings ); ?>
	<div class="c-icon-list__layout">
	<?php if ( $consis_media ) : ?>
		<?php $widget->render_media( 'media', 'c-icon-list__media', $settings ); ?>
	<?php endif; ?>
	<ul class="c-icon-list__items" role="list">
		<?php foreach ( $consis_items as $consis_item ) : ?>
			<li class="c-icon-list__item elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_item['_id'] ?? '' ) ); ?>">
				<span class="c-icon-list__icon" aria-hidden="true">
					<?php
					if ( 'image' === ( $consis_item['icon_type'] ?? 'icon' ) ) {
						$consis_image_id = (int) ( $consis_item['image']['id'] ?? 0 );
						if ( $consis_image_id ) {
							echo wp_get_attachment_image( $consis_image_id, 'thumbnail', false, [ 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ] );
						} elseif ( ! empty( $consis_item['image']['url'] ) ) {
							printf( '<img src="%s" alt="" loading="lazy" decoding="async">', esc_url( $consis_item['image']['url'] ) );
						}
					} elseif ( ! empty( $consis_item['icon']['value'] ) ) {
						Icons_Manager::render_icon( $consis_item['icon'], [ 'aria-hidden' => 'true' ] );
					}
					?>
				</span>
				<div class="c-icon-list__text"><?php echo wp_kses_post( (string) ( $consis_item['text'] ?? '' ) ); ?></div>
			</li>
		<?php endforeach; ?>
	</ul>
	</div>
</div>
