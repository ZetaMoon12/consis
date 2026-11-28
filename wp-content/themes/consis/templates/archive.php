<?php
/**
 * Archivos (categorías, etiquetas, fechas, autor, casos por país o ramo) y
 * resultados de búsqueda. Reutiliza las tarjetas del widget Listado del blog;
 * los casos usan el acordeón del widget Listado de casos.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

use Consis\Core\Content\Case_View;
use Consis\Core\Content\Repository;
use Consis\Theme\Core\Entries;

defined( 'ABSPATH' ) || exit;

$consis_is_case = is_post_type_archive( 'consis_case' ) || is_tax( [ 'consis_country', 'consis_line' ] );
if ( $consis_is_case && class_exists( Case_View::class ) ) {
	add_action( 'wp_enqueue_scripts', [ Case_View::class, 'enqueue' ], 30 );
}

get_header();

$consis_title = is_search()
	/* translators: %s: término buscado. */
	? sprintf( __( 'Resultados para “%s”', 'consis' ), get_search_query() )
	: wp_strip_all_tags( get_the_archive_title() );
$consis_desc  = is_search() ? '' : get_the_archive_description();
?>
<header class="entry-hero bg-dark-glow">
	<div class="container entry-hero__inner">
		<?php Entries::breadcrumb( $consis_is_case ? [ [ __( 'Casos de éxito', 'consis' ), Entries::page_url( 'plataforma/casos-de-exito', '/casos/' ) ] ] : [ [ __( 'Blog', 'consis' ), Entries::page_url( 'recursos/blog', '/blog/' ) ] ], $consis_title ); ?>
		<h1 class="entry-hero__title"><?php echo esc_html( $consis_title ); ?></h1>
		<?php if ( $consis_desc ) : ?>
			<div class="entry-hero__lead"><?php echo wp_kses_post( $consis_desc ); ?></div>
		<?php endif; ?>
	</div>
</header>

<div class="entry-body entry-body--wide bg-network">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<?php if ( $consis_is_case ) : ?>
				<div class="c-case-list" data-single="true"><div class="c-case-list__items">
					<?php
					$consis_first = true;
					while ( have_posts() ) :
						the_post();
						$consis_case = Repository::case( (int) get_the_ID() );
						if ( $consis_case ) {
							Case_View::render( $consis_case, [ 'open' => $consis_first ] );
							$consis_first = false;
						}
					endwhile;
					?>
				</div></div>
			<?php else : ?>
				<ul class="c-blog__grid" role="list">
					<?php
					while ( have_posts() ) :
						the_post();
						$consis_cat = get_the_category();
						?>
						<li class="c-blog__item">
							<a class="c-blog__card<?php echo has_post_thumbnail() ? '' : ' is-noimage'; ?>" href="<?php the_permalink(); ?>">
								<?php the_post_thumbnail( 'consis-card', [ 'class' => 'c-blog__img', 'loading' => 'lazy', 'alt' => '' ] ); ?>
								<span class="c-blog__body">
									<span class="c-blog__meta"><?php echo esc_html( implode( ' · ', array_filter( [ $consis_cat ? $consis_cat[0]->name : '', get_the_date() ] ) ) ); ?></span>
									<span class="c-blog__title"><?php the_title(); ?></span>
								</span>
							</a>
						</li>
					<?php endwhile; ?>
				</ul>
			<?php endif; ?>

			<?php
			the_posts_pagination(
				[
					'class'     => 'entry-pages',
					'prev_text' => __( 'Anterior', 'consis' ),
					'next_text' => __( 'Siguiente', 'consis' ),
				]
			);
			?>
		<?php else : ?>
			<p class="entry-empty"><?php esc_html_e( 'No hay contenido para mostrar aquí todavía.', 'consis' ); ?></p>
		<?php endif; ?>
	</div>
</div>

<?php
get_template_part( 'templates/parts/entry-cta' );
get_footer();
