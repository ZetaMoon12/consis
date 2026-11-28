<?php
/**
 * Vista del widget Listado del blog.
 *
 * @var \Consis\Core\Elementor\Widgets\Blog_Grid\Blog_Grid $widget
 * @var array<string, mixed>                                $settings
 * @var array<int, array<string, mixed>>                    $posts
 * @var string                                              $links
 * @var bool                                                $featured
 * @var bool                                                $preview
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_card = static function ( array $post, bool $big, array $settings ): void {
	$classes = 'c-blog__card' . ( $big ? ' c-blog__card--feat' : '' ) . ( $post['image'] ? '' : ' is-noimage' );
	?>
	<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( $post['url'] ); ?>">
		<?php
		if ( $post['image'] ) {
			echo wp_get_attachment_image(
				(int) $post['image'],
				$big ? 'consis-hero' : 'consis-card',
				false,
				[
					'class'    => 'c-blog__img',
					'loading'  => $big ? 'eager' : 'lazy',
					'decoding' => 'async',
					'alt'      => '',
					'sizes'    => $big ? '(max-width: 767px) 92vw, 1200px' : '(max-width: 767px) 92vw, 400px',
				]
			);
		}
		?>
		<span class="c-blog__body">
			<?php if ( 'yes' === ( $settings['show_meta'] ?? '' ) && ( $post['cat'] || $post['date'] ) ) : ?>
				<span class="c-blog__meta">
					<?php if ( $post['draft'] ) : ?><span class="c-blog__draft"><?php esc_html_e( 'Borrador', 'consis-core' ); ?></span><?php endif; ?>
					<?php echo esc_html( implode( ' · ', array_filter( [ $post['cat'], $post['date'] ] ) ) ); ?>
				</span>
			<?php endif; ?>
			<span class="c-blog__title"><?php echo esc_html( $post['title'] ); ?></span>
			<?php if ( 'yes' === ( $settings['show_excerpt'] ?? '' ) && '' !== $post['excerpt'] ) : ?>
				<span class="c-blog__excerpt"><?php echo esc_html( wp_trim_words( $post['excerpt'], $big ? 32 : 20 ) ); ?></span>
			<?php endif; ?>
		</span>
	</a>
	<?php
};

$consis_first = $featured && $posts ? array_shift( $posts ) : null;
?>
<div <?php echo $widget->root_attributes( [ 'c-blog' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $preview ) : ?>
		<p class="c-blog__notice"><?php esc_html_e( 'Vista previa con borradores (solo visible para editores).', 'consis-core' ); ?></p>
	<?php endif; ?>

	<?php if ( $consis_first ) : ?>
		<div class="c-blog__item c-blog__feat"><?php $consis_card( $consis_first, true, $settings ); ?></div>
	<?php endif; ?>

	<?php if ( $posts ) : ?>
		<ul class="c-blog__grid" role="list">
			<?php foreach ( $posts as $consis_post ) : ?>
				<li class="c-blog__item"><?php $consis_card( $consis_post, false, $settings ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( ! $consis_first && ! $posts ) : ?>
		<p class="c-blog__empty"><?php echo esc_html( (string) ( $settings['empty_text'] ?? '' ) ); ?></p>
	<?php endif; ?>

	<?php if ( '' !== $links ) : ?>
		<nav class="c-blog__pages" aria-label="<?php esc_attr_e( 'Páginas del blog', 'consis-core' ); ?>"><?php echo wp_kses_post( $links ); ?></nav>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>
</div>
