<?php
/**
 * Vista del widget Rutas de modernización.
 *
 * @var \Consis\Core\Elementor\Widgets\Routes\Routes $widget
 * @var array<string, mixed>                          $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_routes = is_array( $settings['routes'] ?? null ) ? $settings['routes'] : [];
?>
<?php
$consis_draw = [];
if ( 'yes' === ( $settings['draw'] ?? 'yes' ) ) {
	$consis_draw['data-routes-draw'] = '';
	if ( 'yes' !== ( $settings['draw_mobile'] ?? 'yes' ) ) {
		$consis_draw['data-draw-mobile'] = 'off';
	}
}
?>
<div <?php echo $widget->root_attributes( [ 'c-routes' ], $settings, $consis_draw ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-routes__title', $settings ); ?>
	<div class="c-routes__grid">
		<div class="c-routes__box c-routes__box--origin"><?php echo nl2br( esc_html( (string) ( $settings['origin'] ?? '' ) ) ); ?></div>
		<ol class="c-routes__list">
			<?php foreach ( $consis_routes as $consis_i => $consis_route ) : ?>
				<?php $consis_grad = 'c-routes-grad-' . $widget->get_id() . '-' . $consis_i; ?>
				<li class="c-routes__route elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_route['_id'] ?? '' ) ); ?>">
					<strong class="c-routes__route-title"><?php echo esc_html( (string) ( $consis_route['title'] ?? '' ) ); ?></strong>
					<span class="c-routes__route-text"><?php echo esc_html( (string) ( $consis_route['text'] ?? '' ) ); ?></span>
					<svg class="c-routes__arrow" viewBox="0 0 200 10" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="<?php echo esc_attr( $consis_grad ); ?>" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="196" y2="0"><stop offset="0" style="stop-color:var(--routes-line)"/><stop offset="1" style="stop-color:var(--routes-arrow)"/></linearGradient></defs><path class="c-routes__shaft" d="M0 5H196" fill="none" stroke="url(#<?php echo esc_attr( $consis_grad ); ?>)" stroke-width="1.3" vector-effect="non-scaling-stroke"/><path class="c-routes__head" d="M190 1l6 4-6 4" fill="none" stroke="currentColor" stroke-width="1.3" vector-effect="non-scaling-stroke"/></svg>
				</li>
			<?php endforeach; ?>
		</ol>
		<div class="c-routes__box c-routes__box--target"><?php echo nl2br( esc_html( (string) ( $settings['target'] ?? '' ) ) ); ?></div>
	</div>
</div>
