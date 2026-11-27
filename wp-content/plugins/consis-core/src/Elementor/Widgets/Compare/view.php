<?php
/**
 * Vista del widget Comparativa.
 *
 * @var \Consis\Core\Elementor\Widgets\Compare\Compare $widget
 * @var array<string, mixed>                            $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_rows = is_array( $settings['rows'] ?? null ) ? $settings['rows'] : [];
if ( ! $consis_rows ) {
	return;
}
?>
<div <?php echo $widget->root_attributes( [ 'c-compare' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php foreach ( [ 'left', 'right' ] as $consis_side ) : ?>
		<div class="c-compare__col c-compare__col--<?php echo esc_attr( $consis_side ); ?>">
			<p class="c-compare__head"><?php echo esc_html( (string) ( $settings[ "{$consis_side}_title" ] ?? '' ) ); ?></p>
			<ul class="c-compare__list">
				<?php foreach ( $consis_rows as $consis_row ) : ?>
					<li class="c-compare__row"><?php echo esc_html( (string) ( $consis_row[ $consis_side ] ?? '' ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endforeach; ?>
</div>
