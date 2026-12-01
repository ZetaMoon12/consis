<?php
/**
 * Vista del widget Cadena de valor.
 *
 * @var \Consis\Core\Elementor\Widgets\Value_Chain\Value_Chain $widget
 * @var array<string, mixed>                                    $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_nodes = is_array( $settings['nodes'] ?? null ) ? array_values( $settings['nodes'] ) : [];
$consis_intro = array_filter( array_map( 'trim', explode( "\n", (string) ( $settings['intro'] ?? '' ) ) ) );
$consis_count = max( 1, count( $consis_nodes ) );
?>
<div <?php echo $widget->root_attributes( [ 'c-chain' ], $settings, [ 'data-consis-chain' => '1' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-chain__title', $settings ); ?>
	<?php if ( $consis_intro ) : ?>
		<ul class="c-chain__intro">
			<?php foreach ( $consis_intro as $consis_line ) : ?>
				<li><?php echo esc_html( $consis_line ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( $consis_nodes ) : ?>
		<div class="c-chain__diagram">
			<span class="c-chain__ring" aria-hidden="true"></span>
			<?php if ( ! empty( $settings['center_image']['id'] ) || '' !== trim( (string) ( $settings['center_text'] ?? '' ) ) ) : ?>
				<div class="c-chain__center">
					<?php
					if ( ! empty( $settings['center_image']['id'] ) ) {
						echo wp_get_attachment_image( (int) $settings['center_image']['id'], 'medium', false, [ 'loading' => 'lazy', 'decoding' => 'async' ] );
					} else {
						echo esc_html( (string) $settings['center_text'] );
					}
					?>
				</div>
			<?php endif; ?>
			<ol class="c-chain__nodes">
				<?php
				foreach ( $consis_nodes as $consis_i => $consis_node ) :
					$consis_angle = deg2rad( -90 + 360 * $consis_i / $consis_count );
					$consis_pos   = sprintf( '--x:%.2f%%;--y:%.2f%%;', 50 + 38 * cos( $consis_angle ), 50 + 41 * sin( $consis_angle ) );
					?>
					<li class="c-chain__node elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_node['_id'] ?? '' ) ); ?>" style="<?php echo esc_attr( $consis_pos ); ?>">
						<span class="c-chain__node-title"><?php echo esc_html( (string) ( $consis_node['title'] ?? '' ) ); ?></span>
						<?php if ( '' !== trim( (string) ( $consis_node['subtitle'] ?? '' ) ) ) : ?>
							<span class="c-chain__node-sub"><?php echo esc_html( $consis_node['subtitle'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	<?php endif; ?>
</div>
