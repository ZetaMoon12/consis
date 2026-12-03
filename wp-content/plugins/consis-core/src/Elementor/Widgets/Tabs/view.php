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

$consis_tabs  = is_array( $settings['tabs'] ?? null ) ? $settings['tabs'] : [];
$consis_uid   = 'tabs-' . $widget->get_id();
$consis_icons = 'icons' === ( $settings['layout'] ?? 'tabs' );
$consis_acc   = ! $consis_icons && 'yes' === ( $settings['mobile_accordion'] ?? '' );
$consis_side  = ! $consis_icons && 'yes' === ( $settings['image_side'] ?? '' );
$consis_attrs = [ 'data-consis-tabs' => '' ];
if ( 'yes' === ( $settings['autoplay'] ?? '' ) && count( $consis_tabs ) > 1 ) {
	$consis_attrs['data-autoplay'] = (string) max( 1500, (int) ( $settings['autoplay_interval'] ?? 2800 ) );
}

/**
 * Icono de la pestaña (imagen/SVG).
 *
 * @param array<string, mixed> $tab Pestaña.
 */
$consis_icon = static function ( array $tab ): string {
	$id  = (int) ( $tab['icon_image']['id'] ?? 0 );
	$url = (string) ( $tab['icon_image']['url'] ?? '' );
	if ( $id ) {
		$url = (string) wp_get_attachment_url( $id ) ?: $url;
	}
	return '' !== $url ? '<img class="c-tabs__icon" src="' . esc_url( $url ) . '" alt="" decoding="async" loading="lazy">' : '';
};

/**
 * Panel de una pestaña.
 *
 * @param array<string, mixed> $tab Pestaña.
 */
$consis_panel = static function ( array $tab, int $i, string $uid ): void {
	$has_body = '' !== trim( (string) ( $tab['title'] ?? '' ) . wp_strip_all_tags( (string) ( $tab['text'] ?? '' ) ) . (string) ( $tab['highlight'] ?? '' ) );
	$btn_text = trim( (string) ( $tab['btn_text'] ?? '' ) );
	$btn_url  = (string) ( $tab['btn_link']['url'] ?? '' );
	?>
	<div class="c-tabs__panel<?php echo $has_body ? '' : ' is-image-only'; ?><?php echo empty( $tab['image']['id'] ) ? ' is-text-only' : ''; ?> elementor-repeater-item-<?php echo esc_attr( (string) ( $tab['_id'] ?? '' ) ); ?>" role="tabpanel" id="<?php echo esc_attr( "{$uid}-p{$i}" ); ?>" aria-labelledby="<?php echo esc_attr( "{$uid}-t{$i}" ); ?>" tabindex="0"<?php echo 0 === $i ? '' : ' hidden'; ?>>
		<?php if ( $has_body ) : ?>
		<div class="c-tabs__body">
			<?php if ( '' !== trim( (string) ( $tab['title'] ?? '' ) ) ) : ?>
				<h3 class="c-tabs__title"><?php echo esc_html( $tab['title'] ); ?></h3>
			<?php endif; ?>
			<div class="c-tabs__text"><?php echo wp_kses_post( (string) ( $tab['text'] ?? '' ) ); ?></div>
			<?php if ( '' !== trim( (string) ( $tab['highlight'] ?? '' ) ) ) : ?>
				<p class="c-tabs__highlight"><?php echo esc_html( $tab['highlight'] ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $btn_text && '' !== $btn_url ) : ?>
				<p class="c-tabs__btn-wrap"><a class="c-btn c-btn--fill c-tabs__btn" href="<?php echo esc_url( $btn_url ); ?>"<?php echo ! empty( $tab['btn_link']['is_external'] ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $btn_text ); ?></a></p>
			<?php endif; ?>
		</div>
		<?php endif; ?>
		<?php if ( ! empty( $tab['image']['id'] ) ) : ?>
			<figure class="c-tabs__image">
				<?php echo wp_get_attachment_image( (int) $tab['image']['id'], 'large', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 767px) 100vw, 520px' ] ); ?>
			</figure>
		<?php endif; ?>
	</div>
	<?php
};

/**
 * Pestaña (botón).
 *
 * @param array<string, mixed> $tab Pestaña.
 */
$consis_tab = static function ( array $tab, int $i, string $uid, bool $icons, bool $chev = false ) use ( $consis_icon ): void {
	$icon = $icons ? $consis_icon( $tab ) : '';
	?>
	<button type="button" class="c-tabs__tab<?php echo '' !== $icon ? ' has-icon' : ''; ?>" role="tab" id="<?php echo esc_attr( "{$uid}-t{$i}" ); ?>" aria-controls="<?php echo esc_attr( "{$uid}-p{$i}" ); ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" tabindex="<?php echo 0 === $i ? '0' : '-1'; ?>">
		<?php if ( '' !== $icon ) : ?>
			<?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado arriba. ?>
			<span class="screen-reader-text"><?php echo esc_html( '' !== (string) ( $tab['label'] ?? '' ) ? (string) $tab['label'] : (string) ( $tab['title'] ?? '' ) ); ?></span>
			<svg class="c-tabs__chev" width="18" height="10" viewBox="0 0 18 10" aria-hidden="true"><path d="M1 1l8 8 8-8" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
		<?php else : ?>
			<?php echo esc_html( (string) ( $tab['label'] ?? '' ) ); ?>
		<?php endif; ?>
	</button>
	<?php
};
?>
<div <?php echo $widget->root_attributes( [ 'c-tabs', $consis_icons ? 'c-tabs--icons' : '', $consis_acc ? 'c-tabs--accordion' : '', $consis_side ? 'c-tabs--side' : '' ], $settings, $consis_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $consis_tabs && ( $consis_icons || $consis_acc ) ) : ?>
		<div class="c-tabs__list" role="tablist" style="--tabs-n: <?php echo (int) count( $consis_tabs ); ?>">
			<?php foreach ( $consis_tabs as $consis_i => $consis_t ) : ?>
				<div class="c-tabs__item">
					<?php
					$consis_tab( $consis_t, (int) $consis_i, $consis_uid, $consis_icons, $consis_acc );
					$consis_panel( $consis_t, (int) $consis_i, $consis_uid );
					?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php elseif ( $consis_tabs ) : ?>
		<div class="c-tabs__list" role="tablist"<?php echo count( $consis_tabs ) < 2 ? ' hidden' : ''; ?>>
			<?php foreach ( $consis_tabs as $consis_i => $consis_t ) : ?>
				<?php $consis_tab( $consis_t, (int) $consis_i, $consis_uid, false ); ?>
			<?php endforeach; ?>
		</div>

		<?php foreach ( $consis_tabs as $consis_i => $consis_t ) : ?>
			<?php $consis_panel( $consis_t, (int) $consis_i, $consis_uid ); ?>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
