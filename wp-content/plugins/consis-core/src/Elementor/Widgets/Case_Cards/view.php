<?php
/**
 * Vista del widget Casos destacados.
 *
 * @var \Consis\Core\Elementor\Widgets\Case_Cards\Case_Cards $widget
 * @var array<string, mixed>                                  $settings
 * @var array<int, array<string, string>>                     $cards
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo $widget->root_attributes( [ 'c-cases' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $cards ) : ?>
		<ul class="c-cases__grid" role="list">
			<?php
			foreach ( $cards as $consis_card ) :
				$consis_tag = '' !== $consis_card['url'] ? 'a' : 'div';
				$consis_bg  = sprintf( '--case-c1:%s;--case-c2:%s;', sanitize_hex_color( $consis_card['c1'] ) ?: '#1f7436', sanitize_hex_color( $consis_card['c2'] ) ?: '#3fb456' );
				?>
				<li class="elementor-repeater-item-<?php echo esc_attr( $consis_card['_id'] ); ?>">
					<<?php echo tag_escape( $consis_tag ); ?> class="c-cases__card c-card" style="<?php echo esc_attr( $consis_bg ); ?>"<?php echo 'a' === $consis_tag ? ' href="' . esc_url( $consis_card['url'] ) . '"' : ''; ?>>
						<span class="c-cases__eyebrow"><?php echo esc_html( $consis_card['eyebrow'] ); ?></span>
						<?php if ( '' !== $consis_card['title'] ) : ?>
							<span class="c-cases__title"><?php echo esc_html( $consis_card['title'] ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $consis_card['text'] ) : ?>
							<span class="c-cases__text"><?php echo esc_html( $consis_card['text'] ); ?></span>
						<?php endif; ?>
					</<?php echo tag_escape( $consis_tag ); ?>>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
