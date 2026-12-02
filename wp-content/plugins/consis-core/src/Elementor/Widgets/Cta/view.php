<?php
/**
 * Vista del widget CTA final.
 *
 * @var \Consis\Core\Elementor\Widgets\Cta\Cta $widget
 * @var array<string, mixed>                    $settings
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_bg    = in_array( $settings['background'] ?? 'dark', [ 'dark', 'deep', 'light', 'none' ], true ) ? $settings['background'] : 'dark';
$consis_boxed = 'yes' === ( $settings['boxed'] ?? '' );
?>
<section <?php echo $widget->root_attributes( [ 'c-cta', $consis_boxed ? 'c-cta--boxed' : 'c-bg--' . $consis_bg ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="c-cta__inner">
		<div class="c-cta__box<?php echo $consis_boxed ? ' c-bg--' . esc_attr( $consis_bg ) : ''; ?>">
			<?php
			$widget->render_heading( 'title', 'c-cta__title', $settings );
			$widget->render_heading( 'text', 'c-cta__text', $settings );
			if ( '' !== trim( (string) ( $settings['btn2_text'] ?? '' ) ) ) {
				echo '<div class="c-cta__btns">';
				$widget->render_button( 'btn', 'c-cta__btn', $settings );
				$widget->render_button( 'btn2', 'c-cta__btn c-cta__btn--2', $settings );
				echo '</div>';
			} else {
				$widget->render_button( 'btn', 'c-cta__btn', $settings );
			}
			?>
		</div>
	</div>
</section>
