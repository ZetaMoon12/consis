<?php
/**
 * Vista del widget Intro de contacto.
 *
 * @var \Consis\Core\Elementor\Widgets\Contact_Intro\Contact_Intro $widget
 * @var array<string, mixed>                                         $settings
 * @var array<int, array{0: string, 1: ?string}>                     $crumbs
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_label = trim( (string) ( $settings['label'] ?? '' ) );
$consis_text  = trim( (string) ( $settings['text'] ?? '' ) );
?>
<div <?php echo $widget->root_attributes( [ 'c-contact-intro' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $crumbs ) : ?>
		<nav class="c-contact-intro__breadcrumb" aria-label="<?php esc_attr_e( 'Ruta de navegación', 'consis-core' ); ?>">
			<ol>
				<?php foreach ( $crumbs as [ $consis_crumb, $consis_url ] ) : ?>
					<li>
						<?php if ( $consis_url ) : ?>
							<a href="<?php echo esc_url( $consis_url ); ?>"><?php echo esc_html( $consis_crumb ); ?></a>
						<?php else : ?>
							<span aria-current="page"><?php echo esc_html( $consis_crumb ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
	<?php endif; ?>

	<?php if ( '' !== $consis_label ) : ?>
		<p class="c-contact-intro__label"><?php echo esc_html( $consis_label ); ?></p>
	<?php endif; ?>

	<?php $widget->render_media( 'media', 'c-contact-intro__media', $settings ); ?>

	<?php $widget->render_heading( 'title', 'c-contact-intro__title', $settings ); ?>

	<?php if ( '' !== $consis_text ) : ?>
		<p class="c-contact-intro__text"><?php echo esc_html( $consis_text ); ?></p>
	<?php endif; ?>
</div>
