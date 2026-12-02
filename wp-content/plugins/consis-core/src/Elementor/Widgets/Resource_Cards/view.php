<?php
/**
 * Vista del widget Tarjetas de recursos.
 *
 * @var \Consis\Core\Elementor\Widgets\Resource_Cards\Resource_Cards $widget
 * @var array<string, mixed>                                          $settings
 * @var array<int, array<string, mixed>>                              $items
 * @var string                                                        $layout
 * @var int                                                           $cycle
 * @var int                                                           $start
 * @var string                                                        $label
 * @var string                                                        $empty
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_arrow = '<svg width="22" height="10" viewBox="0 0 22 10" aria-hidden="true"><path d="M0 5h20M16 1l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>';
?>
<?php
$consis_extra = $cycle ? [ 'data-res-cycle' => (string) $cycle ] : [];
$consis_n     = count( $items );
$consis_start = 0;
$consis_loop  = false;
if ( 'stack3d' === $layout ) {
	$consis_start = $consis_n ? min( $start, $consis_n ) - 1 : 0;
	$consis_loop  = $consis_n >= 3;
	$consis_extra = [
		'data-res-stack'       => (string) $consis_start,
		'role'                 => 'region',
		'aria-roledescription' => 'carousel',
		'aria-label'           => $label,
	];
}
?>
<div <?php echo $widget->root_attributes( [ 'c-res', 'c-res--' . $layout, $cycle ? 'c-res--cycle' : '', 'tiles' === $layout && 'yes' === ( $settings['tiles_flat'] ?? '' ) ? 'c-res--flat' : '' ], $settings, $consis_extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $items ) : ?>
		<?php if ( 'feature' === $layout ) : ?>
			<?php foreach ( $items as $consis_i ) : ?>
				<article class="c-res__item c-res__feature elementor-repeater-item-<?php echo esc_attr( $consis_i['_id'] ); ?>">
					<div class="c-res__media">
						<?php
						if ( $consis_i['image'] ) {
							echo wp_get_attachment_image( (int) $consis_i['image'], 'consis-hero', false, [ 'class' => 'c-res__img', 'decoding' => 'async', 'alt' => '', 'sizes' => '(max-width: 767px) 92vw, 1000px' ] );
						}
						?>
						<?php if ( '' !== $consis_i['link_text'] && '' !== $consis_i['url'] ) : ?>
							<a class="c-res__overlay-btn c-btn c-btn--fill" href="<?php echo esc_url( $consis_i['url'] ); ?>"><?php echo esc_html( $consis_i['link_text'] ); ?></a>
						<?php endif; ?>
					</div>
					<div class="c-res__body">
						<?php if ( '' !== $consis_i['eyebrow'] ) : ?>
							<p class="c-res__eyebrow"><?php echo esc_html( $consis_i['eyebrow'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $consis_i['title'] ) : ?>
							<h3 class="c-res__title"><?php echo esc_html( $consis_i['title'] ); ?></h3>
						<?php endif; ?>
						<?php if ( '' !== $consis_i['text'] ) : ?>
							<p class="c-res__text"><?php echo esc_html( $consis_i['text'] ); ?></p>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		<?php elseif ( 'stack3d' === $layout ) : ?>
			<div class="c-res__stage" tabindex="0" role="group" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: nombre del carrusel */ __( '%s: usa las flechas izquierda y derecha para cambiar de tarjeta', 'consis-core' ), $label ) ); ?>">
				<div class="c-res__stack">
					<?php
					foreach ( $items as $consis_k => $consis_i ) :
						$consis_pos = $consis_k - $consis_start;
						if ( $consis_loop ) {
							$consis_pos = ( ( $consis_pos % $consis_n ) + $consis_n ) % $consis_n;
							if ( $consis_pos > $consis_n / 2 ) {
								$consis_pos -= $consis_n;
							}
						}
						?>
						<div class="c-res__item elementor-repeater-item-<?php echo esc_attr( $consis_i['_id'] ); ?>" data-pos="<?php echo esc_attr( (string) $consis_pos ); ?>" role="group" aria-roledescription="<?php esc_attr_e( 'diapositiva', 'consis-core' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: posición, 2: total */ __( '%1$d de %2$d', 'consis-core' ), $consis_k + 1, $consis_n ) ); ?>"<?php echo 0 !== $consis_pos ? ' aria-hidden="true"' : ''; ?>>
							<article class="c-res__card c-card">
								<?php
								// El año entre paréntesis del título pasa a su propia línea (como en el diseño).
								$consis_year = '';
								$consis_name = (string) $consis_i['title'];
								if ( preg_match( '/^(.*\S)\s*(\(\d{4}\))$/u', $consis_name, $consis_m ) ) {
									$consis_name = $consis_m[1];
									$consis_year = $consis_m[2];
								}
								?>
								<h3 class="c-res__title"><?php echo esc_html( $consis_name ); ?><?php if ( '' !== $consis_year ) : ?> <span class="c-res__year"><?php echo esc_html( $consis_year ); ?></span><?php endif; ?></h3>
								<?php if ( '' !== $consis_i['text'] ) : ?>
									<p class="c-res__text"><?php echo esc_html( $consis_i['text'] ); ?></p>
								<?php endif; ?>
								<?php if ( '' !== $consis_i['link_text'] && '' !== $consis_i['url'] ) : ?>
									<a class="c-res__link" href="<?php echo esc_url( $consis_i['url'] ); ?>" draggable="false"<?php echo 0 !== $consis_pos ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( $consis_i['link_text'] ); ?> <?php echo $consis_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
								<?php endif; ?>
							</article>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
			<?php if ( $consis_n > 1 ) : ?>
				<div class="c-res__nav">
					<button type="button" class="c-res__arrow" data-res-dir="-1" aria-label="<?php esc_attr_e( 'Reporte anterior', 'consis-core' ); ?>">
						<svg width="22" height="10" viewBox="0 0 22 10" aria-hidden="true"><path d="M22 5H2M6 1L2 5l4 4" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
					</button>
					<button type="button" class="c-res__arrow" data-res-dir="1" aria-label="<?php esc_attr_e( 'Reporte siguiente', 'consis-core' ); ?>">
						<svg width="22" height="10" viewBox="0 0 22 10" aria-hidden="true"><path d="M0 5h20M16 1l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
					</button>
				</div>
				<p class="c-res__sr" aria-live="polite" aria-atomic="true"></p>
			<?php endif; ?>
		<?php else : ?>
			<ul class="c-res__grid" role="list">
				<?php
				foreach ( $items as $consis_i ) :
					$consis_style = '';
					if ( 'tiles' === $layout && $consis_i['c1'] ) {
						$consis_style = sprintf( '--res-1:%s;--res-2:%s;', $consis_i['c1'], $consis_i['c2'] ?: $consis_i['c1'] );
					} elseif ( 'folder' === $layout && $consis_i['c1'] ) {
						$consis_style = sprintf( '--res-tab:%s;', $consis_i['c1'] );
					}
					?>
					<li class="c-res__item elementor-repeater-item-<?php echo esc_attr( $consis_i['_id'] ); ?>">
						<article class="c-res__card c-card"<?php echo '' !== $consis_style ? ' style="' . esc_attr( $consis_style ) . '"' : ''; ?>>
							<?php
							if ( $consis_i['image'] && 'cards' === $layout ) {
								echo wp_get_attachment_image( (int) $consis_i['image'], 'consis-card', false, [ 'class' => 'c-res__thumb', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ] );
							}
							?>
							<?php if ( '' !== $consis_i['eyebrow'] ) : ?>
								<p class="c-res__eyebrow"><?php echo esc_html( $consis_i['eyebrow'] ); ?></p>
							<?php endif; ?>
							<h3 class="c-res__title"><?php echo esc_html( $consis_i['title'] ); ?></h3>
							<?php if ( '' !== $consis_i['text'] ) : ?>
								<p class="c-res__text"><?php echo esc_html( $consis_i['text'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $consis_i['link_text'] && '' !== $consis_i['url'] ) : ?>
								<a class="c-res__link" href="<?php echo esc_url( $consis_i['url'] ); ?>"><?php echo esc_html( $consis_i['link_text'] ); ?> <?php echo $consis_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
							<?php endif; ?>
						</article>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	<?php elseif ( '' !== $empty ) : ?>
		<p class="c-res__empty"><?php echo esc_html( $empty ); ?></p>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
