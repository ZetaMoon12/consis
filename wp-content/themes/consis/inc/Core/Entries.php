<?php
/**
 * Plantillas PHP de contenido (artículos, casos, eventos, reportes y
 * archivos): CSS propio, color de tema por tipo y utilidades de plantilla.
 *
 * Los estilos de componentes compartidos (tarjetas del blog, acordeón de
 * casos) se reutilizan desde los widgets de consis-core.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

namespace Consis\Theme\Core;

defined( 'ABSPATH' ) || exit;

final class Entries implements Service {

	/**
	 * Color de tema por tipo de contenido (mismo sistema que las páginas).
	 */
	private const THEMES = [
		'post'          => 'verde-luz',
		'consis_case'   => 'azul',
		'consis_event'  => 'rojo-luz',
		'consis_report' => 'cian',
	];

	public function register(): void {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue' ], 20 );
		add_filter( 'body_class', [ $this, 'body_class' ] );
		// Títulos de archivo sin el prefijo "Archivos:" / "Categoría:".
		add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
	}

	public static function applies(): bool {
		return ( is_singular( array_keys( self::THEMES ) ) && ! \Consis\Theme\is_built_with_elementor( (int) get_queried_object_id() ) )
			|| is_home() || is_archive() || is_search();
	}

	public function enqueue(): void {
		if ( ! self::applies() ) {
			return;
		}

		Assets::enqueue_style( 'consis-entry', 'src/scss/widgets/entry.scss', [ 'consis-base' ] );

		foreach ( [ 'consis-common', 'consis-widget-blog-grid' ] as $handle ) {
			if ( wp_style_is( $handle, 'registered' ) ) {
				wp_enqueue_style( $handle );
			}
		}

		if ( is_singular( 'consis_case' ) && class_exists( \Consis\Core\Content\Case_View::class ) ) {
			\Consis\Core\Content\Case_View::enqueue();
		}
	}

	/**
	 * @param array<int, string> $classes Clases del body.
	 * @return array<int, string>
	 */
	public function body_class( array $classes ): array {
		if ( ! self::applies() ) {
			return $classes;
		}
		foreach ( $classes as $class ) {
			if ( str_starts_with( $class, 'consis-theme--' ) ) {
				return $classes;
			}
		}

		$type      = is_singular() ? get_post_type() : ( is_post_type_archive() ? (string) get_query_var( 'post_type' ) : 'post' );
		$classes[] = 'consis-theme--' . ( self::THEMES[ $type ] ?? 'azul' );
		$classes[] = 'consis-entry-page';

		return $classes;
	}

	/**
	 * Minutos de lectura aproximados (200 palabras por minuto).
	 */
	public static function reading_time( int $post_id ): int {
		$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );

		return max( 1, (int) ceil( $words / 200 ) );
	}

	/**
	 * Migas de pan simples: Inicio / padre / actual.
	 *
	 * @param array<int, array{0: string, 1: string}> $trail [texto, url] intermedios.
	 */
	public static function breadcrumb( array $trail, string $current ): void {
		echo '<nav class="entry-hero__crumbs" aria-label="' . esc_attr__( 'Migas de pan', 'consis' ) . '"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Inicio', 'consis' ) . '</a>';
		foreach ( $trail as [ $text, $url ] ) {
			echo ' <span aria-hidden="true">/</span> <a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
		}
		echo ' <span aria-hidden="true">/</span> <span aria-current="page">' . esc_html( $current ) . '</span></nav>';
	}

	/**
	 * URL de una página por ruta, con respaldo.
	 */
	public static function page_url( string $path, string $fallback = '/' ): string {
		$page = get_page_by_path( $path );

		return $page ? (string) get_permalink( $page ) : home_url( $fallback );
	}
}
