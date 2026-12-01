<?php
/**
 * Vista del widget Flujo con conectores.
 *
 * @var \Consis\Core\Elementor\Widgets\Flow\Flow $widget
 * @var array<string, mixed>                      $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_nodes = is_array( $settings['nodes'] ?? null ) ? array_values( $settings['nodes'] ) : [];
if ( ! $consis_nodes ) {
	return;
}
$consis_dir  = 'column' === ( $settings['direction'] ?? 'row' ) ? 'column' : 'row';
$consis_anim = in_array( $settings['flow_anim'] ?? 'none', [ 'trace', 'balls' ], true ) ? $settings['flow_anim'] : 'none';
$consis_snake = 'snake' === ( $settings['layout'] ?? 'default' ) && count( $consis_nodes ) >= 3;
$consis_extra = [];
if ( $consis_snake ) {
	$consis_extra = [
		'data-consis-flow'  => $consis_anim,
		'data-flow-layout'  => 'snake',
		'data-flow-count'   => (string) max( 1, min( 12, (int) ( $settings['snake_ball_count'] ?? 8 ) ) ),
		'data-flow-spawn'   => (string) max( 0.3, min( 4.0, (float) ( $settings['snake_spawn'] ?? 1.27 ) ) ),
		'data-flow-travel'  => (string) max( 1.0, min( 12.0, (float) ( $settings['snake_travel'] ?? 3.5 ) ) ),
	];
} elseif ( 'none' !== $consis_anim ) {
	$consis_extra = [ 'data-consis-flow' => $consis_anim ];
}
?>
<div <?php echo $widget->root_attributes( [ 'c-flow-wrap', $consis_snake ? 'c-flow-wrap--snake' : '' ], $settings, $consis_extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-flow__heading', $settings ); ?>
	<div class="c-flow__stage">
	<ol class="c-flow c-flow--<?php echo esc_attr( $consis_snake ? 'snake' : $consis_dir ); ?>"<?php echo $consis_snake ? ' style="--i-last:' . (int) count( $consis_nodes ) . '"' : ''; ?>>
		<?php
		foreach ( $consis_nodes as $consis_i => $consis_node ) :
			$consis_style = in_array( $consis_node['style'] ?? 'outline', [ 'solid', 'outline', 'note' ], true ) ? $consis_node['style'] : 'outline';
			?>
			<?php if ( $consis_i > 0 && ! $consis_snake ) : ?>
				<li class="c-flow__arrow" aria-hidden="true"><svg viewBox="0 0 40 12"><path d="M0 6h36M30 1l6 5-6 5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></li>
			<?php endif; ?>
			<li class="c-flow__node c-flow__node--<?php echo esc_attr( $consis_style ); ?><?php echo $consis_snake ? ' c-flow__node--' . ( 0 === $consis_i % 2 ? 'left' : 'right' ) : ''; ?> elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_node['_id'] ?? '' ) ); ?>"<?php echo $consis_snake ? ' style="--row:' . (int) ( $consis_i + 1 ) . '"' : ''; ?>>
				<span class="c-flow__title"><?php echo esc_html( (string) ( $consis_node['title'] ?? '' ) ); ?></span>
				<?php if ( '' !== trim( (string) ( $consis_node['text'] ?? '' ) ) ) : ?>
					<span class="c-flow__text"><?php echo esc_html( $consis_node['text'] ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
	</div>
</div>
