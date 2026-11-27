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
?>
<section <?php echo $widget->root_attributes( [ 'c-hero', 'c-hero--' . $consis_layout, 'c-bg--' . $consis_bg, 'yes' === ( $settings['reverse'] ?? '' ) ? 'c-hero--reverse' : '', $consis_media ? 'c-hero--has-media' : '' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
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

				<?php if ( '' !== trim( (string) ( $settings['btn1_text'] ?? '' ) . (string) ( $settings['btn2_text'] ?? '' ) ) ) : ?>
					<div class="c-hero__buttons c-btns">
						<?php
						$widget->render_button( 'btn1', 'c-hero__btn c-hero__btn--1', $settings );
						$widget->render_button( 'btn2', 'c-hero__btn c-hero__btn--2', $settings );
						?>
					</div>
				<?php endif; ?>
			</div>

			<?php $widget->render_media( 'media', 'c-hero__media', $settings ); ?>
		</div>
	</div>
</section>
