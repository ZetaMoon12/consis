<?php
/**
 * Registro de CSS/JS a partir del manifest de Vite (nombres con hash).
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

namespace Consis\Theme\Core;

use function Consis\Theme\path;
use function Consis\Theme\uri;

defined( 'ABSPATH' ) || exit;

final class Assets implements Service {

	public const HANDLE_BASE = 'consis-base';
	public const HANDLE_JS   = 'consis-main';

	private const MANIFEST = 'dist/manifest.json';

	/**
	 * Manifest decodificado (caché por petición).
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static ?array $manifest = null;

	public function register(): void {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend' ], 5 );
		add_filter( 'script_loader_tag', [ $this, 'module_tag' ], 10, 2 );
	}

	public function enqueue_frontend(): void {
		self::enqueue_style( self::HANDLE_BASE, 'src/scss/main.scss' );
		self::enqueue_script( self::HANDLE_JS, 'src/js/main.js' );
	}

	/**
	 * Encola el CSS de una entrada del manifest.
	 *
	 * @param string[] $deps Dependencias.
	 */
	public static function enqueue_style( string $handle, string $entry, array $deps = [] ): bool {
		$file = self::entry_file( $entry );
		if ( null === $file ) {
			return false;
		}

		// El hash del nombre ya invalida la caché: versión null.
		wp_enqueue_style( $handle, uri( 'dist/' . $file ), $deps, null );
		wp_style_add_data( $handle, 'path', path( 'dist/' . $file ) );

		return true;
	}

	/**
	 * Encola el JS de una entrada del manifest como módulo ES diferido.
	 *
	 * @param string[] $deps Dependencias.
	 */
	public static function enqueue_script( string $handle, string $entry, array $deps = [] ): bool {
		$file = self::entry_file( $entry );
		if ( null === $file ) {
			return false;
		}

		wp_enqueue_script(
			$handle,
			uri( 'dist/' . $file ),
			$deps,
			null,
			[
				'in_footer' => true,
				'strategy'  => 'defer',
			]
		);
		wp_script_add_data( $handle, 'consis_module', true );

		// CSS importado desde el JS de la entrada.
		foreach ( self::entry_css( $entry ) as $i => $css ) {
			wp_enqueue_style( "{$handle}-css-{$i}", uri( 'dist/' . $css ), [], null );
		}

		return true;
	}

	/**
	 * Añade type="module" a los scripts marcados.
	 *
	 * @param mixed $tag    Etiqueta HTML.
	 * @param mixed $handle Handle del script.
	 * @return mixed
	 */
	public function module_tag( $tag, $handle ) {
		if ( ! is_string( $tag ) || ! is_string( $handle ) || ! wp_scripts()->get_data( $handle, 'consis_module' ) || str_contains( $tag, 'type="module"' ) ) {
			return $tag;
		}

		return str_replace( '<script ', '<script type="module" ', $tag );
	}

	/**
	 * Archivo compilado de una entrada (ruta relativa a dist/).
	 */
	public static function entry_file( string $entry ): ?string {
		$file = self::manifest()[ $entry ]['file'] ?? null;

		return is_string( $file ) ? $file : null;
	}

	/**
	 * CSS asociado a una entrada JS.
	 *
	 * @return string[]
	 */
	public static function entry_css( string $entry ): array {
		$css = self::manifest()[ $entry ]['css'] ?? [];

		return is_array( $css ) ? array_values( array_filter( $css, 'is_string' ) ) : [];
	}

	/**
	 * Lee el manifest una vez por petición. Si no existe (build pendiente)
	 * devuelve [] y deja aviso en debug.log, sin romper la página.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function manifest(): array {
		if ( null !== self::$manifest ) {
			return self::$manifest;
		}

		self::$manifest = [];
		$file           = path( self::MANIFEST );

		if ( ! is_readable( $file ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( '[consis] Falta dist/manifest.json: ejecuta npm run build en el tema.' );
			}
			return self::$manifest;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = json_decode( (string) file_get_contents( $file ), true );
		if ( is_array( $data ) ) {
			self::$manifest = $data;
		}

		return self::$manifest;
	}
}
