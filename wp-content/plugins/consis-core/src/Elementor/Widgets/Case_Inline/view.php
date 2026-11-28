<?php
/**
 * Vista del widget Caso de éxito embebido.
 *
 * @var \Consis\Core\Elementor\Widgets\Case_Inline\Case_Inline $widget
 * @var array<string, mixed>                                    $settings
 * @var array<string, mixed>                                    $case
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_variant = 'card' === ( $settings['variant'] ?? 'plain' ) ? 'card' : 'plain';
$consis_tags    = is_array( $case['tags'] ) ? $case['tags'] : [];
?>
<div <?php echo $widget->root_attributes( [ 'c-case-inline', 'c-case-inline--' . $consis_variant ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-case-inline__title', $settings ); ?>
	<div class="c-case-inline__card">
		<?php if ( $case['logo'] || '' !== $case['client'] ) : ?>
			<div class="c-case-inline__client">
				<?php if ( $case['logo'] ) : ?>
					<span class="c-case-inline__logo"><?php echo wp_get_attachment_image( (int) $case['logo'], 'medium', false, [ 'loading' => 'lazy', 'decoding' => 'async' ] ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $case['client'] ) : ?>
					<span class="c-case-inline__name"><?php echo esc_html( $case['client'] ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( $consis_tags ) : ?>
			<ul class="c-case-inline__tags" role="list">
				<?php foreach ( $consis_tags as $consis_tag ) : ?>
					<li><?php echo esc_html( (string) $consis_tag ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( '' !== trim( (string) $case['text'] ) ) : ?>
			<p class="c-case-inline__text"><?php echo esc_html( (string) $case['text'] ); ?></p>
		<?php endif; ?>

		<?php if ( $case['results'] ) : ?>
			<ul class="c-case-inline__results">
				<?php foreach ( $case['results'] as $consis_result ) : ?>
					<li><?php echo esc_html( (string) $consis_result ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( ! empty( $link ) ) : ?>
			<a class="c-case-inline__more c-btn c-btn--text" href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'Ver el caso completo', 'consis-core' ); ?></a>
		<?php endif; ?>

		<?php if ( '' !== trim( (string) ( $settings['btn_text'] ?? '' ) ) ) : ?>
			<div class="c-case-inline__cta"><?php $widget->render_button( 'btn', 'c-case-inline__btn', $settings ); ?></div>
		<?php endif; ?>
	</div>
</div>
