<?php
/**
 * Reporte individual: año, descripción y descarga (libre o con formulario).
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

use Consis\Core\Content\Repository;
use Consis\Theme\Core\Entries;

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$consis_id     = (int) get_the_ID();
	$consis_report = null;
	if ( class_exists( Repository::class ) ) {
		foreach ( Repository::reports() as $consis_r ) {
			if ( $consis_r['id'] === $consis_id ) {
				$consis_report = $consis_r;
			}
		}
	}
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry entry--report' ); ?>>
		<header class="entry-hero bg-dark-glow">
			<div class="container entry-hero__inner">
				<?php Entries::breadcrumb( [ [ __( 'Recursos', 'consis' ), Entries::page_url( 'recursos' ) ], [ __( 'Reportes', 'consis' ), Entries::page_url( 'recursos/reportes' ) ] ], get_the_title() ); ?>
				<p class="entry-hero__eyebrow"><?php echo esc_html( trim( __( 'Reporte', 'consis' ) . ( ! empty( $consis_report['year'] ) ? ' · ' . $consis_report['year'] : '' ) ) ); ?></p>
				<h1 class="entry-hero__title"><?php the_title(); ?></h1>
				<?php if ( ! empty( $consis_report['description'] ) ) : ?>
					<p class="entry-hero__lead"><?php echo esc_html( $consis_report['description'] ); ?></p>
				<?php endif; ?>
				<?php if ( $consis_report ) : ?>
					<a class="c-btn c-btn--fill" href="<?php echo esc_url( $consis_report['download'] ); ?>"<?php echo $consis_report['is_free'] ? ' download' : ''; ?>>
						<?php echo esc_html( $consis_report['is_free'] ? __( 'Descargar reporte (PDF)', 'consis' ) : __( 'Solicitar el reporte', 'consis' ) ); ?>
					</a>
				<?php endif; ?>
			</div>
		</header>

		<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
			<div class="entry-body container">
				<div class="entry-prose"><?php the_content(); ?></div>
			</div>
		<?php endif; ?>

		<?php get_template_part( 'templates/parts/entry-cta' ); ?>
	</article>
	<?php
endwhile;

get_footer();
