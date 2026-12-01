<?php
/**
 * Assets del plugin a partir del manifest de Vite (dist/manifest.json).
 *
 * Convención de widgets: cada carpeta src/Elementor/Widgets/<Nombre>/ puede
 * tener <nombre>.scss y <nombre>.js. Se registran (no se encolan) como
 * consis-widget-<nombre>; Elementor los encola solo si el widget está en la
 * página, a través de get_style_depends() / get_script_depends().
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Support;

use Consis\Core\Contracts\Service;
use Consis\Core\Plugin;

defined( 'ABSPATH' ) || exit;

final class Assets implements Service {

	public const WIDGET_PREFIX = 'consis-widget-';

	/** CSS común de componentes (botones, medios, fondos). */
	public const HANDLE_COMMON = 'consis-common';

	/** Runtime de animaciones (GSAP + ScrollTrigger bajo demanda). */
	public const HANDLE_MOTION = 'consis-motion';

	/** Cargador perezoso de Lottie y videos en loop. */
	public const HANDLE_LOTTIE = 'consis-lottie';

	/** Contadores animados (data-counter). */
	public const HANDLE_COUNTER = 'consis-counter';

	/** Fondo blanco/oscuro/blanco ligado al scroll (contenedores .js-bg-shift). */
	public const HANDLE_BG_SHIFT = 'consis-bg-shift';

	private const CORE_STYLES = [
		self::HANDLE_COMMON => 'assets/src/scss/common.scss',
	];

	private const CORE_SCRIPTS = [
		self::HANDLE_MOTION => 'assets/src/runtime/motion.js',
		self::HANDLE_LOTTIE => 'assets/src/runtime/lottie-loader.js',
		self::HANDLE_COUNTER => 'assets/src/runtime/counter.js',
		self::HANDLE_BG_SHIFT => 'assets/src/runtime/bg-shift.js',
	];

	private const WIDGET_PATTERN = '#^src/Elementor/Widgets/[^/]+/([a-z0-9-]+)\.(scss|js)$#';

	/**
	 * @var array<string, array<string, mixed>>|null
	 */
	private static ?array $manifest = null;

	public function register(): void {
		// En init (frontend, admin y AJAX): Elementor calcula y guarda las
		// dependencias de la página al guardar el documento desde admin-ajax.
		add_action( 'init', [ $this, 'register_widget_assets' ], 20 );
		add_action( 'elementor/editor/after_enqueue_styles', [ $this, 'enqueue_editor' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_bg_shift' ] );
		add_filter( 'script_loader_tag', [ $this, 'module_tag' ], 10, 2 );
	}

	public static function widget_handle( string $slug ): string {
		return self::WIDGET_PREFIX . sanitize_key( $slug );
	}

	/**
	 * ¿El manifest tiene un archivo compilado del widget? Se decide desde el
	 * manifest (no desde el registro) para que el resultado sea el mismo en
	 * cualquier contexto: frontend, editor o guardado por AJAX.
	 *
	 * @param string $type scss|js.
	 */
	public static function widget_has( string $slug, string $type ): bool {
		foreach ( array_keys( self::manifest() ) as $source ) {
			if ( is_string( $source ) && preg_match( self::WIDGET_PATTERN, $source, $m ) && $m[1] === $slug && $m[2] === $type ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Registra los CSS/JS de todos los widgets compilados (idempotente).
	 */
	public function register_widget_assets(): void {
		foreach ( self::CORE_STYLES as $handle => $entry ) {
			$file = self::entry_file( $entry );
			if ( null !== $file && ! wp_style_is( $handle, 'registered' ) ) {
				wp_register_style( $handle, Plugin::url( 'dist/' . $file ), [], null );
				wp_style_add_data( $handle, 'path', Plugin::path( 'dist/' . $file ) );
			}
		}

		foreach ( self::CORE_SCRIPTS as $handle => $entry ) {
			$file = self::entry_file( $entry );
			if ( null !== $file && ! wp_script_is( $handle, 'registered' ) ) {
				self::register_module( $handle, $file );
			}
		}

		foreach ( self::manifest() as $source => $chunk ) {
			if ( ! is_string( $source ) || ! preg_match( self::WIDGET_PATTERN, $source, $m ) ) {
				continue;
			}

			$file   = is_string( $chunk['file'] ?? null ) ? $chunk['file'] : '';
			$handle = self::widget_handle( $m[1] );
			if ( '' === $file ) {
				continue;
			}

			if ( 'scss' === $m[2] && ! wp_style_is( $handle, 'registered' ) ) {
				wp_register_style( $handle, Plugin::url( 'dist/' . $file ), [ self::HANDLE_COMMON ], null );
				// Con 'path', WordPress puede incrustar el CSS en <head> (wp_maybe_inline_styles)
				// y ahorrar una petición por widget.
				wp_style_add_data( $handle, 'path', Plugin::path( 'dist/' . $file ) );
			}

			if ( 'js' === $m[2] && ! wp_script_is( $handle, 'registered' ) ) {
				self::register_module( $handle, $file );
			}
		}
	}

	/**
	 * Registra un módulo ES diferido en el footer.
	 */
	private static function register_module( string $handle, string $file ): void {
		wp_register_script(
			$handle,
			Plugin::url( 'dist/' . $file ),
			[],
			null,
			[
				'in_footer' => true,
				'strategy'  => 'defer',
			]
		);
		wp_script_add_data( $handle, 'consis_module', true );
	}

	/**
	 * Fondo ligado al scroll: solo en la portada (los contenedores .js-bg-shift
	 * son del Home) y fuera del editor/vista previa de Elementor.
	 */
	public function enqueue_bg_shift(): void {
		if ( ! is_front_page() || self::is_elementor_edit() ) {
			return;
		}
		wp_enqueue_script( self::HANDLE_BG_SHIFT );
	}

	private static function is_elementor_edit(): bool {
		return isset( $_GET['elementor-preview'] ) || ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public function enqueue_editor(): void {
		$file = self::entry_file( 'assets/src/scss/editor.scss' );
		if ( null !== $file ) {
			wp_enqueue_style( 'consis-core-editor', Plugin::url( 'dist/' . $file ), [], null );
		}
	}

	/**
	 * @param mixed $tag    Etiqueta HTML.
	 * @param mixed $handle Handle.
	 * @return mixed
	 */
	public function module_tag( $tag, $handle ) {
		if ( ! is_string( $tag ) || ! is_string( $handle ) || ! str_starts_with( $handle, 'consis-' ) ) {
			return $tag;
		}
		if ( ! wp_scripts()->get_data( $handle, 'consis_module' ) || str_contains( $tag, 'type="module"' ) ) {
			return $tag;
		}

		return str_replace( '<script ', '<script type="module" ', $tag );
	}

	public static function entry_file( string $entry ): ?string {
		$file = self::manifest()[ $entry ]['file'] ?? null;

		return is_string( $file ) ? $file : null;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public static function manifest(): array {
		if ( null !== self::$manifest ) {
			return self::$manifest;
		}

		self::$manifest = [];
		$file           = Plugin::path( 'dist/manifest.json' );

		if ( ! is_readable( $file ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( '[consis-core] Falta dist/manifest.json: ejecuta npm run build en el plugin.' );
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
