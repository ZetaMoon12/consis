<?php
/**
 * Artículo del blog (o cualquier entrada sin plantilla propia).
 *
 * Si la entrada está hecha con Elementor se imprime a ancho completo; si no,
 * usa la plantilla editorial: hero con categoría, título y metadatos, imagen
 * destacada, contenido con tipografía de lectura, relacionados y CTA.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

use Consis\Theme\Core\Entries;

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	if ( \Consis\Theme\is_built_with_elementor( (int) get_the_ID() ) ) :
		the_content();
		continue;
	endif;

	$consis_id    = (int) get_the_ID();
	$consis_cats  = get_the_category();
	$consis_blog  = Entries::page_url( 'recursos/blog', '/blog/' );
	$consis_trail = 'post' === get_post_type() ? [ [ __( 'Recursos', 'consis' ), Entries::page_url( 'recursos', '/recursos/' ) ], [ __( 'Blog', 'consis' ), $consis_blog ] ] : [];
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
		<header class="entry-hero bg-dark-glow">
			<div class="container entry-hero__inner">
				<?php Entries::breadcrumb( $consis_trail, get_the_title() ); ?>
				<?php if ( $consis_cats ) : ?>
					<a class="entry-hero__eyebrow" href="<?php echo esc_url( get_category_link( $consis_cats[0] ) ); ?>"><?php echo esc_html( $consis_cats[0]->name ); ?></a>
				<?php endif; ?>
				<h1 class="entry-hero__title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="entry-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<p class="entry-hero__meta">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					<span aria-hidden="true">·</span>
					<?php
					/* translators: %d: minutos. */
					echo esc_html( sprintf( _n( '%d minuto de lectura', '%d minutos de lectura', Entries::reading_time( $consis_id ), 'consis' ), Entries::reading_time( $consis_id ) ) );
					?>
				</p>
			</div>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="entry-cover container">
				<?php the_post_thumbnail( 'consis-hero', [ 'class' => 'entry-cover__img', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 1200px) 94vw, 1100px' ] ); ?>
			</figure>
		<?php endif; ?>

		<div class="entry-main bg-network bg-network--left">
		<div class="entry-body container">
			<div class="entry-prose">
				<?php the_content(); ?>
			</div>

			<?php
			$consis_tags = get_the_tags();
			if ( $consis_tags ) :
				?>
				<ul class="entry-tags" role="list">
					<?php foreach ( $consis_tags as $consis_tag ) : ?>
						<li><a href="<?php echo esc_url( get_tag_link( $consis_tag ) ); ?>"><?php echo esc_html( $consis_tag->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		</div>

		<?php
		$consis_related = get_posts(
			[
				'post_type'      => 'post',
				'posts_per_page' => 3,
				'post__not_in'   => [ $consis_id ],
				'category__in'   => wp_list_pluck( $consis_cats, 'term_id' ),
				'no_found_rows'  => true,
			]
		);
		if ( $consis_related ) :
			?>
			<section class="entry-related bg-surface" aria-labelledby="entry-related-title">
				<div class="container">
					<h2 id="entry-related-title" class="entry-section-title"><?php esc_html_e( 'Sigue leyendo', 'consis' ); ?></h2>
					<ul class="c-blog__grid" role="list">
						<?php foreach ( $consis_related as $consis_rel ) : ?>
							<li class="c-blog__item">
								<a class="c-blog__card<?php echo has_post_thumbnail( $consis_rel ) ? '' : ' is-noimage'; ?>" href="<?php echo esc_url( get_permalink( $consis_rel ) ); ?>">
									<?php echo get_the_post_thumbnail( $consis_rel, 'consis-card', [ 'class' => 'c-blog__img', 'loading' => 'lazy', 'alt' => '' ] ); ?>
									<span class="c-blog__body">
										<span class="c-blog__meta"><?php echo esc_html( get_the_date( '', $consis_rel ) ); ?></span>
										<span class="c-blog__title"><?php echo esc_html( get_the_title( $consis_rel ) ); ?></span>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<?php get_template_part( 'templates/parts/entry-cta' ); ?>
	</article>
	<?php
endwhile;

get_footer();
