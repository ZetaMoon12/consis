<?php
/**
 * Entrada individual: si está hecha con Elementor se imprime a ancho completo; si no,
 * dentro del contenedor con el título.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	if ( \Consis\Theme\is_built_with_elementor( (int) get_the_ID() ) ) :
		the_content();
	else :
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'container section entry' ); ?>>
			<h1 class="entry__title"><?php the_title(); ?></h1>
			<div class="entry__content"><?php the_content(); ?></div>
		</article>
		<?php
	endif;
endwhile;

get_footer();
