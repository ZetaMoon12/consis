<?php
/**
 * Vista del widget Métricas.
 *
 * @var \Consis\Core\Elementor\Widgets\Stats\Stats $widget
 * @var array<string, mixed>                        $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_items = is_array( $settings['items'] ?? null ) ? $settings['items'] : [];
if ( ! $consis_items ) {
	return;
}
$consis_count = 'yes' === ( $settings['count'] ?? 'yes' );
?>
<ul <?php echo $widget->root_attributes( [ 'c-stats', 'yes' === ( $settings['border_grad'] ?? '' ) ? 'c-stats--grad' : '' ], $settings, [ 'role' => 'list' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php
	foreach ( $consis_items as $consis_item ) :
		$consis_num      = (float) ( $consis_item['number'] ?? 0 );
		$consis_decimals = str_contains( (string) ( $consis_item['number'] ?? '' ), '.' ) ? strlen( substr( strrchr( (string) $consis_item['number'], '.' ), 1 ) ) : 0;
		$consis_display  = number_format_i18n( $consis_num, $consis_decimals );
		?>
		<li class="c-stats__item c-card elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_item['_id'] ?? '' ) ); ?>">
			<p class="c-stats__number">
				<span aria-hidden="true"><?php echo esc_html( (string) ( $consis_item['prefix'] ?? '' ) ); ?><span
				<?php if ( $consis_count ) : ?>
					data-counter data-ease="quad" data-to="<?php echo esc_attr( (string) $consis_num ); ?>" data-decimals="<?php echo (int) $consis_decimals; ?>" data-duration="<?php echo (int) ( $settings['duration'] ?? 670 ); ?>"
				<?php endif; ?>
				><?php echo esc_html( $consis_display ); ?></span><?php echo esc_html( (string) ( $consis_item['suffix'] ?? '' ) ); ?></span>
				<span class="screen-reader-text"><?php echo esc_html( (string) ( $consis_item['prefix'] ?? '' ) . $consis_display . (string) ( $consis_item['suffix'] ?? '' ) ); ?></span>
			</p>
			<p class="c-stats__label"><?php echo nl2br( esc_html( (string) ( $consis_item['label'] ?? '' ) ) ); ?></p>
		</li>
	<?php endforeach; ?>
</ul>
