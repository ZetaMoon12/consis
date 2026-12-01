<?php
/**
 * Vista del widget Capas apiladas.
 *
 * @var \Consis\Core\Elementor\Widgets\Stacked_Layers\Stacked_Layers $widget
 * @var array<string, mixed>                                          $settings
 * @var array<int, array<string, mixed>>                              $layers
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_n     = count( $layers );
$consis_front = 'bottom' === ( $settings['order'] ?? 'top' ) ? 'bottom' : 'top';
?>
<?php $consis_cycle = max( 2.6, 1.3 * max( 1, $consis_n - 1 ) ); // Ciclo del bucle: ~1,3 s entre capas (5 capas = 5,2 s). ?>
<div <?php echo $widget->root_attributes( [ 'c-layers', 'yes' === ( $settings['animate'] ?? '' ) ? 'is-animated' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> style="--layers-cycle:<?php echo esc_attr( (string) round( $consis_cycle, 2 ) ); ?>s">
	<ul class="c-layers__stack" role="list">
		<?php
		foreach ( $layers as $consis_i => $consis_l ) :
			$consis_z   = 'top' === $consis_front ? $consis_n - $consis_i : $consis_i + 1;
			$consis_tag = '' !== $consis_l['url'] ? 'a' : 'span';
			?>
			<li class="c-layers__item elementor-repeater-item-<?php echo esc_attr( $consis_l['_id'] ); ?>" style="<?php echo esc_attr( "--i:{$consis_i};z-index:{$consis_z};" ); ?>">
				<<?php echo tag_escape( $consis_tag ); ?> class="c-layers__layer"<?php echo 'a' === $consis_tag ? ' href="' . esc_url( $consis_l['url'] ) . '"' : ''; ?>>
					<?php
					if ( $consis_l['image'] ) {
						echo wp_get_attachment_image( (int) $consis_l['image'], 'full', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => $consis_l['label'], 'class' => 'c-layers__img' ] );
					} else {
						echo '<span class="c-layers__placeholder">' . esc_html( $consis_l['label'] ) . '</span>';
					}
					?>
				</<?php echo tag_escape( $consis_tag ); ?>>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
