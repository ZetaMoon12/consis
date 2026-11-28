<?php
/**
 * Caso de éxito individual: reutiliza el marcado del widget Listado de casos
 * (Case_View) en modo estático, con hero, caso completo y otros casos.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

use Consis\Core\Content\Case_View;
use Consis\Core\Content\Repository;
use Consis\Theme\Core\Entries;

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$consis_case = class_exists( Repository::class ) ? Repository::case( (int) get_the_ID() ) : null;
	$consis_list = Entries::page_url( 'plataforma/casos-de-exito', '/casos/' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry entry--case' ); ?>>
		<header class="entry-hero bg-dark-glow">
			<div class="container entry-hero__inner">
				<?php Entries::breadcrumb( [ [ __( 'Plataforma', 'consis' ), Entries::page_url( 'plataforma', '/plataforma/' ) ], [ __( 'Casos de éxito', 'consis' ), $consis_list ] ], get_the_title() ); ?>
				<p class="entry-hero__eyebrow"><?php esc_html_e( 'Caso de éxito', 'consis' ); ?></p>
				<h1 class="entry-hero__title"><?php echo esc_html( $consis_case['headline'] ?? get_the_title() ); ?></h1>
			</div>
		</header>

		<div class="entry-body entry-body--wide bg-network">
			<div class="container">
				<?php
				if ( $consis_case ) {
					Case_View::render( $consis_case, [ 'static' => true, 'heading' => 'h2' ] );
				} else {
					the_excerpt();
				}
				?>
			</div>
		</div>

		<?php
		$consis_others = $consis_case ? array_slice( array_values( array_filter( Repository::cases(), static fn( $c ) => $c['id'] !== $consis_case['id'] ) ), 0, 3 ) : [];
		if ( $consis_others ) :
			?>
			<section class="entry-related bg-dark-glow" aria-labelledby="entry-related-title">
				<div class="container">
					<h2 id="entry-related-title" class="entry-section-title"><?php esc_html_e( 'Otros casos', 'consis' ); ?></h2>
					<ul class="entry-cases" role="list">
						<?php foreach ( $consis_others as $consis_o ) : ?>
							<li>
								<a class="entry-cases__card" href="<?php echo esc_url( $consis_list . '#case-' . $consis_o['slug'] ); ?>" style="<?php echo esc_attr( '--case-1:' . $consis_o['color_1'] . ';--case-2:' . $consis_o['color_2'] ); ?>">
									<span class="entry-cases__name"><?php echo esc_html( trim( $consis_o['name'] . ( $consis_o['country_label'] ? ' · ' . $consis_o['country_label'] : '' ) ) ); ?></span>
									<span class="entry-cases__title"><?php echo esc_html( $consis_o['card_title'] ?: $consis_o['headline'] ); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="entry-related__more"><a class="c-btn c-btn--light" href="<?php echo esc_url( $consis_list ); ?>"><?php esc_html_e( 'Ver todos los casos', 'consis' ); ?></a></p>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'templates/parts/entry-cta',
			null,
			[
				'title' => __( '¿Eres cliente Consis y quieres publicar tu caso?', 'consis' ),
				'text'  => __( 'Documentamos el proyecto contigo y publicamos solo lo que apruebes.', 'consis' ),
				'btn'   => __( 'Cuéntanos tu caso', 'consis' ),
				'url'   => home_url( '/contacto/?motivo=caso#agenda' ),
			]
		);
		?>
	</article>
	<?php
endwhile;

get_footer();
