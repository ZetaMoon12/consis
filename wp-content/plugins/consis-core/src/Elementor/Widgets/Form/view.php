<?php
/**
 * Vista del widget Formulario Consis.
 *
 * @var \Consis\Core\Elementor\Widgets\Form\Form $widget
 * @var array<string, mixed>                      $settings
 * @var string                                    $html
 * @var string                                    $variant
 * @var string                                    $anchor
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_extra = '' !== $anchor ? [ 'id' => $anchor ] : [];
?>
<div <?php echo $widget->root_attributes( [ 'c-form', 'c-form--' . $variant ], $settings, $consis_extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( '' !== trim( (string) ( $settings['title_text'] ?? '' ) . (string) ( $settings['subtitle_text'] ?? '' ) ) ) : ?>
		<div class="c-form__head">
			<?php $widget->render_heading( 'title', 'c-form__title', $settings ); ?>
			<?php $widget->render_heading( 'subtitle', 'c-form__intro', $settings ); ?>
		</div>
	<?php endif; ?>

	<div class="c-form__body">
		<?php
		if ( '' !== $html ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de Fluent Forms.
		} elseif ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<p class="c-form__empty">' . esc_html__( 'Elige un formulario de Fluent Forms en el panel.', 'consis-core' ) . '</p>';
		}
		?>
	</div>

	<?php if ( '' !== trim( (string) ( $settings['note'] ?? '' ) ) ) : ?>
		<p class="c-form__note"><?php echo esc_html( (string) $settings['note'] ); ?></p>
	<?php endif; ?>
</div>
