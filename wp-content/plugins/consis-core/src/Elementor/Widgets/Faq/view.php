<?php
/**
 * Vista del widget FAQ.
 *
 * @var \Consis\Core\Elementor\Widgets\Faq\Faq $widget
 * @var array<string, mixed>                    $settings
 * @var string                                  $schema   JSON-LD (ya codificado).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_items = is_array( $settings['items'] ?? null ) ? $settings['items'] : [];
if ( ! $consis_items ) {
	return;
}

$consis_uid     = 'faq-' . $widget->get_id();
$consis_first   = 'yes' === ( $settings['first_open'] ?? '' );
$consis_variant = 'light' === ( $settings['variant'] ?? 'dark' ) ? 'light' : 'dark';
?>
<div <?php echo $widget->root_attributes( [ 'c-faq', 'c-faq--' . $consis_variant ], $settings, [ 'data-single' => 'yes' === ( $settings['single'] ?? '' ) ? 'true' : 'false' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-faq__title', $settings ); ?>
	<div class="c-faq__list">
		<?php
		foreach ( $consis_items as $consis_i => $consis_item ) :
			$consis_open = ( $consis_first && 0 === $consis_i ) || 'yes' === ( $settings['open_all'] ?? '' );
			$consis_q    = $consis_uid . '-q' . $consis_i;
			$consis_a    = $consis_uid . '-a' . $consis_i;
			?>
			<div class="c-faq__item elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_item['_id'] ?? '' ) ); ?><?php echo $consis_open ? ' is-open' : ''; ?>">
				<h3 class="c-faq__heading">
					<button type="button" class="c-faq__question" id="<?php echo esc_attr( $consis_q ); ?>" aria-expanded="<?php echo $consis_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $consis_a ); ?>">
						<span><?php echo esc_html( (string) ( $consis_item['question'] ?? '' ) ); ?></span>
						<span class="c-faq__icon" aria-hidden="true"></span>
					</button>
				</h3>
				<div class="c-faq__panel" id="<?php echo esc_attr( $consis_a ); ?>" role="region" aria-labelledby="<?php echo esc_attr( $consis_q ); ?>">
					<div class="c-faq__answer"><?php echo wp_kses_post( (string) ( $consis_item['answer'] ?? '' ) ); ?></div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php if ( '' !== $schema ) : ?>
		<script type="application/ld+json"><?php echo $schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode con JSON_HEX_TAG. ?></script>
	<?php endif; ?>
</div>
