<?php
/**
 * Plantilla de respaldo: listado genérico.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container section">
	<?php if ( have_posts() ) : ?>
		<?php if ( ! is_singular() ) : ?>
			<h1 class="page-title"><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ?: get_bloginfo( 'name' ) ) ); ?></h1>
		<?php endif; ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
				<h2 class="entry__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<div class="entry__excerpt"><?php the_excerpt(); ?></div>
			</article>
			<?php
		endwhile;
		the_posts_pagination();
		?>
	<?php else : ?>
		<p><?php esc_html_e( 'No hay contenido para mostrar.', 'consis' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
