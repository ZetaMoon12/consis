<?php
/**
 * Vista del widget Listado de casos.
 *
 * @var \Consis\Core\Elementor\Widgets\Case_List\Case_List $widget
 * @var array<string, mixed>                                $settings
 * @var array<int, array<string, mixed>>                    $cases
 * @var array<string, array<string, string>>                $filters
 * @var array<string, mixed>                                $opts
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_labels = [
	'country' => __( 'País', 'consis-core' ),
	'line'    => __( 'Ramo', 'consis-core' ),
];
?>
<div <?php echo $widget->root_attributes( [ 'c-case-list' ], $settings, [ 'data-single' => 'yes' === ( $settings['single_open'] ?? '' ) ? 'true' : 'false' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>
	<?php if ( '' === trim( (string) ( $settings['title_text'] ?? '' ) ) ) : ?>
		<h2 class="screen-reader-text"><?php esc_html_e( 'Casos de éxito', 'consis-core' ); ?></h2>
	<?php endif; ?>

	<?php if ( $filters ) : ?>
		<div class="c-case-list__filters" role="group" aria-label="<?php esc_attr_e( 'Filtrar casos', 'consis-core' ); ?>">
			<?php foreach ( $filters as $consis_key => $consis_terms ) : ?>
				<label class="c-case-list__filter">
					<span><?php echo esc_html( $consis_labels[ $consis_key ] ); ?></span>
					<select data-filter="<?php echo esc_attr( $consis_key ); ?>">
						<option value=""><?php esc_html_e( 'Todos', 'consis-core' ); ?></option>
						<?php foreach ( $consis_terms as $consis_slug => $consis_name ) : ?>
							<option value="<?php echo esc_attr( $consis_slug ); ?>"><?php echo esc_html( $consis_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endforeach; ?>
			<p class="c-case-list__count" aria-live="polite"></p>
		</div>
	<?php endif; ?>

	<?php if ( $cases ) : ?>
		<div class="c-case-list__items">
			<?php
			foreach ( $cases as $consis_i => $consis_case ) {
				$widget->render_case( $consis_case, $opts + [ 'open' => 0 === $consis_i && 'yes' === ( $settings['open_first'] ?? '' ) ] );
			}
			?>
		</div>
	<?php elseif ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) : ?>
		<p class="c-case-list__empty"><?php esc_html_e( 'Aún no hay casos publicados en Casos de éxito.', 'consis-core' ); ?></p>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
