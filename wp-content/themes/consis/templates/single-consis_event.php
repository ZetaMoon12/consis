<?php
/**
 * Evento individual: fechas, lugar, stand, descripción y botón.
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
	$consis_id    = (int) get_the_ID();
	$consis_start = (int) get_post_meta( $consis_id, 'start_date', true );
	$consis_end   = (int) get_post_meta( $consis_id, 'end_date', true );
	$consis_dates = class_exists( Repository::class ) ? Repository::date_range( $consis_start, $consis_end ) : '';
	$consis_place = (string) get_post_meta( $consis_id, 'place', true );
	$consis_stand = (string) get_post_meta( $consis_id, 'stand', true );
	$consis_past  = ( $consis_end ?: $consis_start ) && ( $consis_end ?: $consis_start ) < (int) wp_date( 'Ymd' );
	$consis_btn   = (string) get_post_meta( $consis_id, 'cta_text', true ) ?: __( 'Agenda una reunión', 'consis' );
	$consis_url   = (string) get_post_meta( $consis_id, 'cta_url', true ) ?: home_url( '/contacto/?motivo=evento#agenda' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry entry--event' ); ?>>
		<header class="entry-hero bg-dark-glow">
			<div class="container entry-hero__inner">
				<?php Entries::breadcrumb( [ [ __( 'Recursos', 'consis' ), Entries::page_url( 'recursos' ) ], [ __( 'Eventos', 'consis' ), Entries::page_url( 'recursos/eventos' ) ] ], get_the_title() ); ?>
				<p class="entry-hero__eyebrow"><?php echo esc_html( $consis_past ? __( 'Evento realizado', 'consis' ) : __( 'Próximo evento', 'consis' ) ); ?></p>
				<h1 class="entry-hero__title"><?php the_title(); ?></h1>
				<ul class="entry-facts" role="list">
					<?php if ( $consis_dates ) : ?>
						<li><span><?php esc_html_e( 'Fechas', 'consis' ); ?></span><?php echo esc_html( $consis_dates ); ?></li>
					<?php endif; ?>
					<?php if ( $consis_place ) : ?>
						<li><span><?php esc_html_e( 'Lugar', 'consis' ); ?></span><?php echo esc_html( $consis_place ); ?></li>
					<?php endif; ?>
					<?php if ( $consis_stand ) : ?>
						<li><span><?php esc_html_e( 'Stand', 'consis' ); ?></span><?php echo esc_html( $consis_stand ); ?></li>
					<?php endif; ?>
				</ul>
				<?php if ( ! $consis_past ) : ?>
					<a class="c-btn c-btn--fill" href="<?php echo esc_url( $consis_url ); ?>"><?php echo esc_html( $consis_btn ); ?></a>
				<?php endif; ?>
			</div>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="entry-cover container">
				<?php the_post_thumbnail( 'consis-hero', [ 'class' => 'entry-cover__img', 'loading' => 'eager', 'sizes' => '(max-width: 1200px) 94vw, 1100px' ] ); ?>
			</figure>
		<?php endif; ?>

		<div class="entry-main bg-network bg-network--left">
			<div class="entry-body container">
				<div class="entry-prose"><?php the_content(); ?></div>
			</div>
		</div>

		<?php get_template_part( 'templates/parts/entry-cta' ); ?>
	</article>
	<?php
endwhile;

get_footer();
