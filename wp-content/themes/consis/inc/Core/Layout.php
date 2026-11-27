<?php
/**
 * Imprime el header y el footer desde el CPT consis_layout (Elementor),
 * con un fallback HTML simple si no hay layout o Elementor no está activo.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

namespace Consis\Theme\Core;

use function Consis\Theme\elementor_loaded;

defined( 'ABSPATH' ) || exit;

final class Layout implements Service {

	public const POST_TYPE = 'consis_layout';
	public const META_KEY  = '_consis_layout_location';

	public const LOCATIONS = [ 'header', 'footer' ];

	/**
	 * IDs resueltos por ubicación (caché por petición).
	 *
	 * @var array<string, int>
	 */
	private static array $ids = [];

	public function register(): void {
		// Antes de wp_head: así el CSS del layout queda en <head>.
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_layout_css' ], 20 );
	}

	public function enqueue_layout_css(): void {
		if ( ! self::should_render() || ! elementor_loaded() ) {
			return;
		}

		$enqueued_frontend = false;

		foreach ( self::LOCATIONS as $location ) {
			$id = self::get_id( $location );
			if ( ! $id ) {
				continue;
			}

			if ( ! $enqueued_frontend ) {
				// Necesario en páginas que no están hechas con Elementor (p. ej. entradas del blog).
				\Elementor\Plugin::$instance->frontend->enqueue_styles();
				$enqueued_frontend = true;
			}

			\Elementor\Core\Files\CSS\Post::create( $id )->enqueue();
		}
	}

	/**
	 * ID del layout publicado para una ubicación (0 si no hay).
	 */
	public static function get_id( string $location ): int {
		if ( isset( self::$ids[ $location ] ) ) {
			return self::$ids[ $location ];
		}

		$id = 0;

		if ( post_type_exists( self::POST_TYPE ) ) {
			$found = get_posts(
				[
					'post_type'              => self::POST_TYPE,
					'post_status'            => 'publish',
					'posts_per_page'         => 1,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
					'orderby'                => [
						'menu_order' => 'ASC',
						'date'       => 'DESC',
					],
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'meta_query'             => [
						[
							'key'   => self::META_KEY,
							'value' => $location,
						],
					],
				]
			);
			$id = isset( $found[0] ) ? (int) $found[0] : 0;
		}

		/**
		 * Permite cambiar el layout por página (p. ej. header transparente).
		 *
		 * @param int    $id       ID del layout.
		 * @param string $location header|footer.
		 */
		$id = (int) apply_filters( 'consis/layout/id', $id, $location );

		self::$ids[ $location ] = $id;

		return $id;
	}

	/**
	 * No se imprime header/footer mientras se ve o edita un layout.
	 */
	public static function should_render(): bool {
		if ( is_singular( self::POST_TYPE ) ) {
			return false;
		}

		// La plantilla Canvas de Elementor no imprime header ni footer.
		return ! ( is_singular() && 'elementor_canvas' === get_page_template_slug( (int) get_queried_object_id() ) );
	}

	/**
	 * Imprime la ubicación pedida.
	 */
	public static function render( string $location ): void {
		if ( ! self::should_render() || ! in_array( $location, self::LOCATIONS, true ) ) {
			return;
		}

		$id = self::get_id( $location );

		if ( $id && elementor_loaded() ) {
			$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id );
			if ( '' !== trim( (string) $html ) ) {
				$tag = 'header' === $location ? 'header' : 'footer';
				printf(
					'<%1$s class="site-%2$s" data-consis-layout="%3$d">%4$s</%1$s>',
					tag_escape( $tag ),
					esc_attr( $location ),
					(int) $id,
					$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML generado por Elementor.
				);
				return;
			}
		}

		self::fallback( $location );
	}

	/**
	 * HTML mínimo cuando aún no existe el layout.
	 */
	private static function fallback( string $location ): void {
		$name = get_bloginfo( 'name' );

		if ( 'header' === $location ) {
			?>
			<header class="site-header site-header--fallback">
				<div class="container site-header__inner">
					<a class="site-header__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
						<?php
						if ( has_custom_logo() ) {
							echo wp_kses_post( get_custom_logo() );
						} else {
							echo esc_html( $name );
						}
						?>
					</a>
					<?php
					if ( has_nav_menu( 'primary' ) ) {
						wp_nav_menu(
							[
								'theme_location' => 'primary',
								'container'      => 'nav',
								'container_class' => 'site-header__nav',
								'container_aria_label' => __( 'Principal', 'consis' ),
								'depth'          => 2,
								'fallback_cb'    => false,
							]
						);
					}
					?>
				</div>
			</header>
			<?php
			return;
		}
		?>
		<footer class="site-footer site-footer--fallback">
			<div class="container site-footer__inner">
				<p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . $name ); ?></p>
				<?php
				if ( has_nav_menu( 'footer_legal' ) ) {
					wp_nav_menu(
						[
							'theme_location' => 'footer_legal',
							'container'      => 'nav',
							'container_aria_label' => __( 'Legal', 'consis' ),
							'depth'          => 1,
							'fallback_cb'    => false,
						]
					);
				}
				?>
			</div>
		</footer>
		<?php
	}
}
