<?php
/**
 * Vista del widget Problema + tarjeta lateral.
 *
 * Tres variantes:
 * - Normal: columna + tarjeta en rejilla (tarjeta debajo en móvil).
 * - Sticky (antigua, ajuste del widget): tarjeta fija dentro del contenedor.
 * - Flotante (Ajustes de página → Tarjeta flotante de solución): la tarjeta se
 *   fija a la derecha de TODA la página (ver problem.js y _float-card.scss).
 *
 * @var \Consis\Core\Elementor\Widgets\Problem\Problem $widget
 * @var array<string, mixed>                            $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

use Consis\Core\Elementor\PageSettings\FloatCard;

defined( 'ABSPATH' ) || exit;

$consis_blocks = is_array( $settings['blocks'] ?? null ) ? $settings['blocks'] : [];
$consis_side   = $consis_blocks || '' !== trim( (string) ( $settings['btn_text'] ?? '' ) );
$consis_float  = $consis_side && FloatCard::is_active();
$consis_sticky = ! $consis_float && $consis_side && 'yes' === ( $settings['sticky'] ?? 'yes' );
// Variante sticky: en escritorio la raíz pasa a display: contents (ver problem.scss)
// y no tiene caja que animar; el revelado se reparte entre columna y lateral.
$consis_motion = $consis_sticky ? $widget->motion_attributes_html( $settings ) : '';

$consis_card = static function () use ( $consis_blocks, $settings, $widget ): void {
	?>
	<div class="c-problem__card">
		<?php foreach ( $consis_blocks as $consis_block ) : ?>
			<div class="c-problem__block elementor-repeater-item-<?php echo esc_attr( (string) ( $consis_block['_id'] ?? '' ) ); ?>">
				<?php if ( '' !== trim( (string) ( $consis_block['heading'] ?? '' ) ) ) : ?>
					<p class="c-problem__side-heading"><?php echo esc_html( $consis_block['heading'] ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== trim( (string) ( $consis_block['text'] ?? '' ) ) ) : ?>
					<p class="c-problem__side-text"><?php echo esc_html( $consis_block['text'] ); ?></p>
				<?php endif; ?>
				<?php
				$consis_bullets = array_filter( array_map( 'trim', explode( "\n", (string) ( $consis_block['bullets'] ?? '' ) ) ) );
				if ( $consis_bullets ) :
					?>
					<ul class="c-problem__bullets">
						<?php foreach ( $consis_bullets as $consis_bullet ) : ?>
							<li><?php echo esc_html( $consis_bullet ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
		<?php if ( '' !== trim( (string) ( $settings['btn_text'] ?? '' ) ) ) : ?>
			<div class="c-problem__cta"><?php $widget->render_button( 'btn', 'c-problem__btn', $settings ); ?></div>
		<?php endif; ?>
	</div>
	<?php
};
?>
<div <?php echo $widget->root_attributes( [ 'c-problem', $consis_sticky ? 'c-problem--sticky' : '', $consis_float ? 'c-problem--float' : '', $consis_side ? '' : 'c-problem--no-side' ], $consis_sticky ? [ 'consis_motion' => 'none' ] : $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="c-problem__main"<?php echo $consis_motion; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php $widget->render_heading( 'title', 'c-problem__title', $settings ); ?>
		<?php if ( '' !== trim( (string) ( $settings['lead'] ?? '' ) ) ) : ?>
			<p class="c-problem__lead"><?php echo esc_html( $settings['lead'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== trim( wp_strip_all_tags( (string) ( $settings['content'] ?? '' ) ) ) ) : ?>
			<div class="c-problem__content"><?php echo wp_kses_post( (string) $settings['content'] ); ?></div>
		<?php endif; ?>
	</div>

	<?php if ( $consis_float ) : ?>
		<?php // problem.js mueve este bloque junto a la sección (fuera de los contextos de apilamiento de las secciones) y lo fija. Los ajustes de estilo del widget siguen aplicando porque lleva la clase del elemento. ?>
		<div class="elementor-element elementor-element-<?php echo esc_attr( (string) $widget->get_id() ); ?> c-float-host" data-float-card>
			<div class="c-problem c-problem--float-inner">
				<aside class="c-problem__side c-problem__side--float" aria-label="<?php echo esc_attr__( 'Sectores, proof points y contacto', 'consis-core' ); ?>">
					<?php $consis_card(); ?>
				</aside>
			</div>
		</div>
	<?php elseif ( $consis_side ) : ?>
		<aside class="c-problem__side"<?php echo $consis_motion; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php $consis_card(); ?>
		</aside>
	<?php endif; ?>
</div>
