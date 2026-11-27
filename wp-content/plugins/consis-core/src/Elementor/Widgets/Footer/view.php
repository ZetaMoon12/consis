<?php
/**
 * Vista del widget Footer.
 *
 * @var \Consis\Core\Elementor\Widgets\Footer\Footer $widget
 * @var array<string, mixed>                         $settings
 * @var array<int, array<string, mixed>>             $columns
 * @var array<int, array<string, mixed>>             $legal
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_bg   = in_array( $settings['background'] ?? 'dark', [ 'dark', 'deep', 'none' ], true ) ? $settings['background'] : 'dark';
$consis_logo = (array) ( $settings['logo'] ?? [] );
$consis_copy = str_replace( '{year}', wp_date( 'Y' ), (string) ( $settings['copyright'] ?? '' ) );
?>
<div <?php echo $widget->root_attributes( [ 'c-footer', 'c-bg--' . $consis_bg ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="c-footer__inner">
		<div class="c-footer__top">
			<div class="c-footer__brand">
				<a class="c-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<?php
					if ( ! empty( $consis_logo['id'] ) ) {
						echo wp_get_attachment_image( (int) $consis_logo['id'], 'full', false, [ 'alt' => get_bloginfo( 'name' ), 'loading' => 'lazy', 'decoding' => 'async' ] );
					} else {
						echo '<span class="c-footer__logo-text">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
					}
					?>
				</a>
				<?php if ( '' !== trim( (string) ( $settings['tagline'] ?? '' ) ) ) : ?>
					<p class="c-footer__tagline"><?php echo esc_html( $settings['tagline'] ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( $columns ) : ?>
				<nav class="c-footer__cols" aria-label="<?php esc_attr_e( 'Pie de página', 'consis-core' ); ?>">
					<?php foreach ( $columns as $consis_col ) : ?>
						<div class="c-footer__col elementor-repeater-item-<?php echo esc_attr( $consis_col['_id'] ); ?>">
							<?php if ( '' !== $consis_col['title'] ) : ?>
								<p class="c-footer__col-title"><?php echo esc_html( $consis_col['title'] ); ?></p>
							<?php endif; ?>
							<ul class="c-footer__list">
								<?php foreach ( $consis_col['tree'] as $consis_link ) : ?>
									<li><a href="<?php echo esc_url( $consis_link['url'] ); ?>"><?php echo esc_html( $consis_link['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>

		<div class="c-footer__bottom">
			<?php if ( '' !== trim( $consis_copy ) ) : ?>
				<p class="c-footer__copy"><?php echo esc_html( $consis_copy ); ?></p>
			<?php endif; ?>
			<?php if ( $legal ) : ?>
				<ul class="c-footer__legal">
					<?php foreach ( $legal as $consis_link ) : ?>
						<li><a href="<?php echo esc_url( $consis_link['url'] ); ?>"><?php echo esc_html( $consis_link['title'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</div>
