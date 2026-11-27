<?php
/**
 * Vista del widget Grid de íconos circulares.
 *
 * @var \Consis\Core\Elementor\Widgets\Icon_Circles\Icon_Circles $widget
 * @var array<string, mixed>                                      $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

use Elementor\Icons_Manager;

defined( 'ABSPATH' ) || exit;

$consis_items  = is_array( $settings['items'] ?? null ) ? $settings['items'] : [];
$consis_inside = 'inside' === ( $settings['label_position'] ?? 'below' );
if ( ! $consis_items ) {
	return;
}
?>
<div <?php echo $widget->root_attributes( [ 'c-circles-wrap' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-circles__title', $settings ); ?>
	<ul class="c-circles<?php echo $consis_inside ? ' c-circles--inside' : ''; ?><?php echo 'yes' === ( $settings['stagger_rows'] ?? 'yes' ) ? ' c-circles--stagger' : ''; ?>" role="list">
		<?php foreach ( $consis_items as $consis_item ) : ?>
			<li class="c-circles__item elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_item['_id'] ?? '' ) ); ?>">
				<span class="c-circles__circle<?php echo empty( $consis_item['image']['id'] ) ? ' is-drawn' : ''; ?>">
					<?php
					if ( ! empty( $consis_item['image']['id'] ) ) {
						echo wp_get_attachment_image( (int) $consis_item['image']['id'], 'medium', false, [ 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ] );
					} elseif ( ! empty( $consis_item['icon']['value'] ) ) {
						Icons_Manager::render_icon( $consis_item['icon'], [ 'aria-hidden' => 'true' ] );
					}
					if ( $consis_inside ) {
						echo '<span class="c-circles__label">' . esc_html( (string) ( $consis_item['label'] ?? '' ) ) . '</span>';
					}
					?>
				</span>
				<?php if ( ! $consis_inside ) : ?>
					<span class="c-circles__label"><?php echo esc_html( (string) ( $consis_item['label'] ?? '' ) ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
