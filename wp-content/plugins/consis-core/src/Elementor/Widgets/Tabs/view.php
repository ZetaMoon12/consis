<?php
/**
 * Vista del widget Pestañas numeradas.
 *
 * @var \Consis\Core\Elementor\Widgets\Tabs\Tabs $widget
 * @var array<string, mixed>                      $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_tabs = is_array( $settings['tabs'] ?? null ) ? $settings['tabs'] : [];
$consis_uid  = 'tabs-' . $widget->get_id();
$consis_attrs = [ 'data-consis-tabs' => '' ];
if ( 'yes' === ( $settings['autoplay'] ?? '' ) && count( $consis_tabs ) > 1 ) {
	$consis_attrs['data-autoplay'] = (string) max( 1500, (int) ( $settings['autoplay_interval'] ?? 2800 ) );
}
?>
<div <?php echo $widget->root_attributes( [ 'c-tabs' ], $settings, $consis_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $consis_tabs ) : ?>
		<div class="c-tabs__list" role="tablist"<?php echo count( $consis_tabs ) < 2 ? ' hidden' : ''; ?>>
			<?php foreach ( $consis_tabs as $consis_i => $consis_tab ) : ?>
				<button type="button" class="c-tabs__tab" role="tab" id="<?php echo esc_attr( "{$consis_uid}-t{$consis_i}" ); ?>" aria-controls="<?php echo esc_attr( "{$consis_uid}-p{$consis_i}" ); ?>" aria-selected="<?php echo 0 === $consis_i ? 'true' : 'false'; ?>" tabindex="<?php echo 0 === $consis_i ? '0' : '-1'; ?>">
					<?php echo esc_html( (string) ( $consis_tab['label'] ?? '' ) ); ?>
				</button>
			<?php endforeach; ?>
		</div>

		<?php
		foreach ( $consis_tabs as $consis_i => $consis_tab ) :
			$consis_has_body = '' !== trim( (string) ( $consis_tab['title'] ?? '' ) . wp_strip_all_tags( (string) ( $consis_tab['text'] ?? '' ) ) . (string) ( $consis_tab['highlight'] ?? '' ) );
			?>
			<div class="c-tabs__panel<?php echo $consis_has_body ? '' : ' is-image-only'; ?><?php echo empty( $consis_tab['image']['id'] ) ? ' is-text-only' : ''; ?> elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_tab['_id'] ?? '' ) ); ?>" role="tabpanel" id="<?php echo esc_attr( "{$consis_uid}-p{$consis_i}" ); ?>" aria-labelledby="<?php echo esc_attr( "{$consis_uid}-t{$consis_i}" ); ?>" tabindex="0"<?php echo 0 === $consis_i ? '' : ' hidden'; ?>>
				<?php if ( $consis_has_body ) : ?>
				<div class="c-tabs__body">
					<?php if ( '' !== trim( (string) ( $consis_tab['title'] ?? '' ) ) ) : ?>
						<h3 class="c-tabs__title"><?php echo esc_html( $consis_tab['title'] ); ?></h3>
					<?php endif; ?>
					<div class="c-tabs__text"><?php echo wp_kses_post( (string) ( $consis_tab['text'] ?? '' ) ); ?></div>
					<?php if ( '' !== trim( (string) ( $consis_tab['highlight'] ?? '' ) ) ) : ?>
						<p class="c-tabs__highlight"><?php echo esc_html( $consis_tab['highlight'] ); ?></p>
					<?php endif; ?>
				</div>
				<?php endif; ?>
				<?php if ( ! empty( $consis_tab['image']['id'] ) ) : ?>
					<figure class="c-tabs__image">
						<?php echo wp_get_attachment_image( (int) $consis_tab['image']['id'], 'large', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 767px) 100vw, 520px' ] ); ?>
					</figure>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
