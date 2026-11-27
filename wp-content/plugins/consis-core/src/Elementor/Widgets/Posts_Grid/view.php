<?php
/**
 * Vista del widget Grid de artículos.
 *
 * @var \Consis\Core\Elementor\Widgets\Posts_Grid\Posts_Grid $widget
 * @var array<string, mixed>                                  $settings
 * @var array<int, array<string, string>>                     $cards
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_feat_url = (string) ( $settings['featured_link']['url'] ?? '' );
?>
<div <?php echo $widget->root_attributes( [ 'c-posts' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $cards ) : ?>
		<ul class="c-posts__grid" role="list">
			<?php
			foreach ( $cards as $consis_card ) :
				$consis_tag = '' !== $consis_card['url'] ? 'a' : 'div';
				?>
				<li class="elementor-repeater-item-<?php echo esc_attr( $consis_card['_id'] ); ?>">
					<<?php echo tag_escape( $consis_tag ); ?> class="c-posts__card c-card"<?php echo 'a' === $consis_tag ? ' href="' . esc_url( $consis_card['url'] ) . '"' : ''; ?>>
						<?php if ( '' !== $consis_card['category'] ) : ?>
							<span class="c-posts__cat"><?php echo esc_html( $consis_card['category'] ); ?></span>
						<?php endif; ?>
						<span class="c-posts__title"><?php echo esc_html( $consis_card['title'] ); ?></span>
					</<?php echo tag_escape( $consis_tag ); ?>>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( 'yes' === ( $settings['featured'] ?? '' ) ) : ?>
		<div class="c-posts__card c-posts__featured c-card c-card--hover">
			<span class="c-posts__cat"><?php echo esc_html( (string) ( $settings['featured_title'] ?? '' ) ); ?></span>
			<?php if ( '' !== trim( (string) ( $settings['featured_text'] ?? '' ) ) ) : ?>
				<span class="c-posts__title"><?php echo esc_html( $settings['featured_text'] ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $consis_feat_url ) : ?>
				<a class="c-posts__more" href="<?php echo esc_url( $consis_feat_url ); ?>"><?php echo esc_html( (string) ( $settings['featured_link_text'] ?? '' ) ); ?>
					<svg width="22" height="10" viewBox="0 0 22 10" aria-hidden="true"><path d="M0 5h20M16 1l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
