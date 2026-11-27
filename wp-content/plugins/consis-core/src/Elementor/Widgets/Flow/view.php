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
$consis_dir = 'column' === ( $settings['direction'] ?? 'row' ) ? 'column' : 'row';
?>
<div <?php echo $widget->root_attributes( [ 'c-flow-wrap' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-flow__heading', $settings ); ?>
	<ol class="c-flow c-flow--<?php echo esc_attr( $consis_dir ); ?>">
		<?php
		foreach ( $consis_nodes as $consis_i => $consis_node ) :
			$consis_style = in_array( $consis_node['style'] ?? 'outline', [ 'solid', 'outline', 'note' ], true ) ? $consis_node['style'] : 'outline';
			?>
			<?php if ( $consis_i > 0 ) : ?>
				<li class="c-flow__arrow" aria-hidden="true"><svg viewBox="0 0 40 12"><path d="M0 6h36M30 1l6 5-6 5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></li>
			<?php endif; ?>
			<li class="c-flow__node c-flow__node--<?php echo esc_attr( $consis_style ); ?> elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_node['_id'] ?? '' ) ); ?>">
				<span class="c-flow__title"><?php echo esc_html( (string) ( $consis_node['title'] ?? '' ) ); ?></span>
				<?php if ( '' !== trim( (string) ( $consis_node['text'] ?? '' ) ) ) : ?>
					<span class="c-flow__text"><?php echo esc_html( $consis_node['text'] ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</div>
