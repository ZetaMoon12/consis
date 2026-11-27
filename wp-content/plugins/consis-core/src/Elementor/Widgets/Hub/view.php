<?php
/**
 * Vista del widget Integraciones (hub).
 *
 * @var \Consis\Core\Elementor\Widgets\Hub\Hub $widget
 * @var array<string, mixed>                    $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

use Elementor\Icons_Manager;

defined( 'ABSPATH' ) || exit;

$consis_nodes = is_array( $settings['nodes'] ?? null ) ? array_values( $settings['nodes'] ) : [];
$consis_has   = $consis_nodes || ! empty( $settings['center_image']['id'] );
$consis_count = max( 1, count( $consis_nodes ) );
?>
<div <?php echo $widget->root_attributes( [ 'c-hub', $consis_has ? 'c-hub--diagram c-hub--' . ( 'right' === ( $settings['position'] ?? 'left' ) ? 'right' : 'left' ) : 'c-hub--text' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $consis_has ) : ?>
		<div class="c-hub__diagram">
			<div class="c-hub__center">
				<?php
				if ( ! empty( $settings['center_image']['id'] ) ) {
					echo wp_get_attachment_image( (int) $settings['center_image']['id'], 'medium', false, [ 'loading' => 'lazy', 'decoding' => 'async' ] );
				} else {
					echo '<span>' . esc_html( (string) ( $settings['center_text'] ?? '' ) ) . '</span>';
				}
				?>
			</div>
			<?php
			foreach ( $consis_nodes as $consis_i => $consis_node ) :
				$consis_angle = deg2rad( -135 + 360 * $consis_i / $consis_count );
				$consis_pos   = sprintf( '--x:%.2f%%;--y:%.2f%%;', 50 + 36 * cos( $consis_angle ), 50 + 36 * sin( $consis_angle ) );
				$consis_label = trim( (string) ( $consis_node['label'] ?? '' ) );
				$consis_name  = trim( (string) ( $consis_node['name'] ?? '' ) ) ?: $consis_label;
				?>
				<span class="c-hub__node" style="<?php echo esc_attr( $consis_pos ); ?>"<?php echo '' !== $consis_name ? ' role="img" aria-label="' . esc_attr( $consis_name ) . '"' : ' aria-hidden="true"'; ?>>
					<?php
					if ( '' !== $consis_label ) {
						echo '<span class="c-hub__node-label" aria-hidden="true">' . esc_html( $consis_label ) . '</span>';
					} elseif ( ! empty( $consis_node['image']['id'] ) ) {
						echo wp_get_attachment_image( (int) $consis_node['image']['id'], 'thumbnail', false, [ 'alt' => '', 'loading' => 'lazy' ] );
					} elseif ( ! empty( $consis_node['icon']['value'] ) ) {
						Icons_Manager::render_icon( $consis_node['icon'], [ 'aria-hidden' => 'true' ] );
					}
					?>
				</span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="c-hub__body">
		<?php
		$widget->render_heading( 'title', 'c-hub__title', $settings );
		$widget->render_heading( 'text', 'c-hub__text', $settings );
		?>
	</div>
</div>
