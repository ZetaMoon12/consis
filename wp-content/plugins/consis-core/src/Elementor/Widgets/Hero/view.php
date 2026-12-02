<?php
/**
 * Vista del widget Hero.
 *
 * @var \Consis\Core\Elementor\Widgets\Hero\Hero $widget
 * @var array<string, mixed>                       $settings
 * @var array<int, array{0: string, 1: ?string}>   $crumbs
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_layout = 'centered' === ( $settings['layout'] ?? 'split' ) ? 'centered' : 'split';
$consis_bg     = in_array( $settings['background'] ?? 'dark', [ 'dark', 'deep', 'light', 'none' ], true ) ? $settings['background'] : 'dark';
$consis_label  = trim( (string) ( $settings['page_label'] ?? '' ) );
$consis_media  = 'none' !== ( $settings['media_type'] ?? 'none' );
$consis_over   = $consis_media && 'yes' === ( $settings['media_overlap'] ?? '' );
$consis_btn_on = $consis_over && 'yes' === ( $settings['buttons_on_media'] ?? '' );
$consis_btns   = '' !== trim( (string) ( $settings['btn1_text'] ?? '' ) . (string) ( $settings['btn2_text'] ?? '' ) );
$consis_render_buttons = static function () use ( $widget, $settings ): void {
	echo '<div class="c-hero__buttons c-btns">';
	$widget->render_button( 'btn1', 'c-hero__btn c-hero__btn--1', $settings );
	$widget->render_button( 'btn2', 'c-hero__btn c-hero__btn--2', $settings );
	echo '</div>';
};
?>
<section <?php echo $widget->root_attributes( [ 'c-hero', 'c-hero--' . $consis_layout, 'c-bg--' . $consis_bg, 'yes' === ( $settings['reverse'] ?? '' ) ? 'c-hero--reverse' : '', $consis_media ? 'c-hero--has-media' : '', $consis_over ? 'c-hero--overlap' : '', $consis_btn_on && $consis_btns ? 'c-hero--btn-over' : '', 'yes' === ( $settings['mobile_btn_on_media'] ?? '' ) && ! $consis_over ? 'c-hero--m-btn-over' : '', 'yes' === ( $settings['mobile_label'] ?? '' ) ? 'c-hero--m-label' : '', 'yes' === ( $settings['mobile_btn_first'] ?? '' ) ? 'c-hero--m-btn-first' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="c-hero__inner">
		<?php if ( $crumbs || '' !== $consis_label ) : ?>
			<div class="c-hero__top">
				<?php if ( $crumbs ) : ?>
					<nav class="c-hero__breadcrumb" aria-label="<?php esc_attr_e( 'Ruta de navegación', 'consis-core' ); ?>">
						<ol>
							<?php foreach ( $crumbs as [ $consis_text, $consis_url ] ) : ?>
								<li>
									<?php if ( $consis_url ) : ?>
										<a href="<?php echo esc_url( $consis_url ); ?>"><?php echo esc_html( $consis_text ); ?></a>
									<?php else : ?>
										<span aria-current="page"><?php echo esc_html( $consis_text ); ?></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ol>
					</nav>
				<?php endif; ?>
				<?php if ( '' !== $consis_label ) : ?>
					<p class="c-hero__label"><?php echo esc_html( $consis_label ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="c-hero__grid">
			<div class="c-hero__content">
				<?php if ( '' !== trim( (string) ( $settings['eyebrow'] ?? '' ) ) ) : ?>
					<p class="c-hero__eyebrow"><?php echo esc_html( $settings['eyebrow'] ); ?></p>
				<?php endif; ?>

				<?php $widget->render_heading( 'title', 'c-hero__title', $settings ); ?>
				<?php $widget->render_heading( 'subtitle', 'c-hero__subtitle', $settings ); ?>

				<?php if ( $consis_btns && ! $consis_btn_on ) : ?>
					<?php $consis_render_buttons(); ?>
				<?php endif; ?>
			</div>

			<?php
			if ( $consis_over ) {
				// Medio más ancho que la columna por defecto: que el navegador elija una imagen acorde.
				$consis_sizes = static function ( $attr ) {
					if ( is_array( $attr ) ) {
						$attr['sizes'] = '(max-width: 1248px) 100vw, 1200px';
					}
					return $attr;
				};
				add_filter( 'wp_get_attachment_image_attributes', $consis_sizes, 100 );
				$widget->render_media( 'media', 'c-hero__media', $settings );
				remove_filter( 'wp_get_attachment_image_attributes', $consis_sizes, 100 );
			} else {
				$widget->render_media( 'media', 'c-hero__media', $settings );
			}
			?>
			<?php if ( $consis_btns && $consis_btn_on ) : ?>
				<?php $consis_render_buttons(); ?>
			<?php endif; ?>
		</div>
	</div>
</section>
