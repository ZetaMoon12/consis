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
$consis_hidden = 'hidden' === ( $settings['label_position'] ?? 'below' );
if ( ! $consis_items ) {
	return;
}
// Modo "moneda en video": cada ítem con video lo reproduce el JS del widget, de uno en uno.
$consis_coin  = 'yes' === ( $settings['coin_mode'] ?? '' );
$consis_extra = [];
if ( $consis_coin ) {
	$consis_extra['data-consis-coins'] = '3.25';
	if ( 'yes' !== ( $settings['coin_mobile'] ?? 'yes' ) ) {
		$consis_extra['data-coin-mobile'] = 'off';
	}
}
?>
<div <?php echo $widget->root_attributes( [ 'c-circles-wrap' ], $settings, $consis_extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-circles__title', $settings ); ?>
	<ul class="c-circles<?php echo $consis_inside ? ' c-circles--inside' : ''; ?><?php echo 'yes' === ( $settings['stagger_rows'] ?? 'yes' ) ? ' c-circles--stagger' : ''; ?><?php echo $consis_coin ? ' c-circles--coins' : ''; ?>" role="list">
		<?php
		foreach ( $consis_items as $consis_item ) :
			$consis_webm    = (string) ( $consis_item['coin_webm']['url'] ?? '' );
			$consis_alpha   = (string) ( $consis_item['coin_alpha_mp4']['url'] ?? '' );
			$consis_poster  = (string) ( $consis_item['coin_poster']['url'] ?? '' );
			$consis_is_coin = $consis_coin && ( '' !== $consis_webm || '' !== $consis_alpha );
			$consis_label   = (string) ( $consis_item['label'] ?? '' );
			?>
			<li class="c-circles__item elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_item['_id'] ?? '' ) ); ?>">
				<?php if ( $consis_is_coin ) : ?>
					<span class="c-circles__circle c-circles__circle--coin c-coin" data-start="<?php echo esc_attr( (string) (float) ( $consis_item['coin_start'] ?? 0 ) ); ?>">
						<video class="c-coin__video" muted playsinline preload="none" aria-hidden="true" tabindex="-1"<?php echo '' !== $consis_poster ? ' poster="' . esc_url( $consis_poster ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo '' !== $consis_alpha ? ' data-alpha-mp4="' . esc_url( $consis_alpha ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
							<?php if ( '' !== $consis_webm ) : ?>
								<source data-src="<?php echo esc_url( $consis_webm ); ?>" type="video/webm">
							<?php endif; ?>
						</video>
					</span>
					<span class="c-circles__label<?php echo $consis_inside || $consis_hidden ? ' c-circles__label--sr' : ''; ?>"><?php echo esc_html( $consis_label ); ?></span>
				<?php else : ?>
					<span class="c-circles__circle<?php echo empty( $consis_item['image']['id'] ) ? ' is-drawn' : ''; ?>">
						<?php
						if ( ! empty( $consis_item['image']['id'] ) ) {
							echo wp_get_attachment_image( (int) $consis_item['image']['id'], 'medium', false, [ 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ] );
						} elseif ( ! empty( $consis_item['icon']['value'] ) ) {
							Icons_Manager::render_icon( $consis_item['icon'], [ 'aria-hidden' => 'true' ] );
						}
						if ( $consis_inside ) {
							echo '<span class="c-circles__label">' . esc_html( $consis_label ) . '</span>';
						}
						?>
					</span>
					<?php if ( ! $consis_inside ) : ?>
						<span class="c-circles__label<?php echo $consis_hidden ? ' c-circles__label--sr' : ''; ?>"><?php echo esc_html( $consis_label ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
