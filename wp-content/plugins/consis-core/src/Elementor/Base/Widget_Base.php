<?php
/**
 * Clase base de todos los widgets Consis.
 *
 * Aporta:
 * - categoría "Consis", icono y palabras clave;
 * - carga de assets por widget: su CSS/JS propio (si fue compilado), el CSS
 *   común de componentes y los runtimes (animación, Lottie/video) solo
 *   cuando la instancia los usa;
 * - DOM optimizado y caché de elementos;
 * - render con vista separada (view.php junto a la clase del widget).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Base;

use Consis\Core\Elementor\Manager;
use Consis\Core\Elementor\Traits\Has_Media;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Support\Assets;

defined( 'ABSPATH' ) || exit;

abstract class Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Slug corto del widget (p. ej. "hero"). Debe coincidir con el nombre de
	 * sus archivos hero.scss / hero.js en la carpeta del widget.
	 */
	abstract protected function slug(): string;

	/**
	 * Datos que recibe view.php además de $settings y $widget.
	 *
	 * @param array<string, mixed> $settings Ajustes para mostrar.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		return [];
	}

	/**
	 * ¿La instancia necesita el JS propio del widget? (p. ej. solo en modo carrusel).
	 *
	 * @param array<string, mixed> $settings Ajustes guardados.
	 */
	protected function needs_own_script( array $settings, bool $editor ): bool {
		return true;
	}

	/**
	 * Runtimes adicionales que necesita la instancia (p. ej. contadores).
	 *
	 * @param array<string, mixed> $settings Ajustes guardados.
	 * @param bool                 $editor   Editor o instancia "tipo": declarar todo.
	 * @return string[]
	 */
	protected function runtime_depends( array $settings, bool $editor ): array {
		return [];
	}

	/**
	 * Prefijos de los medios (Has_Media) que usa el widget.
	 *
	 * @return string[]
	 */
	protected function media_prefixes(): array {
		return [];
	}

	public function get_name(): string {
		return 'consis-' . $this->slug();
	}

	public function get_categories(): array {
		return [ Manager::CATEGORY ];
	}

	public function get_keywords(): array {
		return [ 'consis', $this->slug() ];
	}

	public function get_icon(): string {
		return 'eicon-star-o';
	}

	/**
	 * @return string[]
	 */
	public function get_style_depends(): array {
		$deps = [ Assets::HANDLE_COMMON ];

		if ( Assets::widget_has( $this->slug(), 'scss' ) ) {
			$deps[] = Assets::widget_handle( $this->slug() );
		}

		return $deps;
	}

	/**
	 * @return string[]
	 */
	public function get_script_depends(): array {
		$deps     = [];
		$settings = $this->raw_settings();
		// Instancia "tipo" (sin datos, la que usa el editor para el panel):
		// se declaran todas las dependencias posibles.
		$editor = self::is_editor() || ! $this->has_instance_data();
		$traits   = $this->used_traits();

		if ( Assets::widget_has( $this->slug(), 'js' ) && $this->needs_own_script( $settings, $editor ) ) {
			$deps[] = Assets::widget_handle( $this->slug() );
		}

		if ( isset( $traits[ Has_Reveal_Animation::class ] ) && ( $editor || $this->motion_is_active( $settings ) ) ) {
			$deps[] = Assets::HANDLE_MOTION;
		}

		if ( isset( $traits[ Has_Media::class ] ) ) {
			foreach ( $this->media_prefixes() as $prefix ) {
				if ( $editor || $this->media_needs_loader( $prefix, $settings ) ) {
					$deps[] = Assets::HANDLE_LOTTIE;
					break;
				}
			}
		}

		return array_values( array_unique( array_merge( $deps, $this->runtime_depends( $settings, $editor ) ) ) );
	}

	/**
	 * ¿Es una instancia con datos (en una página) o la instancia "tipo"?
	 */
	protected function has_instance_data(): bool {
		// La instancia "tipo" no tiene id ni datos (get_data() fallaría).
		return ! empty( $this->get_id() );
	}

	/**
	 * Ajustes guardados, sin valores por defecto (seguro también en la
	 * instancia "tipo", donde devuelve []).
	 *
	 * @return array<string, mixed>
	 */
	protected function raw_settings(): array {
		if ( ! $this->has_instance_data() ) {
			return [];
		}

		$settings = $this->get_data( 'settings' );

		return is_array( $settings ) ? $settings : [];
	}

	/**
	 * Traits usados por la clase y sus padres.
	 *
	 * @return array<class-string, class-string>
	 */
	private function used_traits(): array {
		$traits = [];
		for ( $class = static::class; $class; $class = get_parent_class( $class ) ) {
			$traits += (array) class_uses( $class );
		}

		return $traits;
	}

	/**
	 * Sin envoltorio interno extra (DOM optimizado).
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * El HTML depende solo de los ajustes: permite la caché de elementos.
	 */
	protected function is_dynamic_content(): bool {
		return false;
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$settings = is_array( $settings ) ? $settings : [];

		$this->render_view( 'view', [ 'settings' => $settings ] + $this->view_data( $settings ) );
	}

	/**
	 * Atributos del elemento raíz del widget: clases BEM y data-attributes
	 * de animación.
	 *
	 * @param string[]              $classes Clases.
	 * @param array<string, string> $extra   Atributos adicionales.
	 * @param array<string, mixed>  $settings Ajustes.
	 */
	public function root_attributes( array $classes, array $settings, array $extra = [] ): string {
		$this->add_render_attribute( '_root', 'class', array_filter( $classes ) );

		if ( method_exists( $this, 'motion_attributes' ) ) {
			foreach ( $this->motion_attributes( $settings ) as $name => $value ) {
				$this->add_render_attribute( '_root', $name, $value );
			}
		}

		foreach ( $extra as $name => $value ) {
			$this->add_render_attribute( '_root', $name, $value );
		}

		return $this->get_render_attribute_string( '_root' );
	}

	/**
	 * Incluye una vista PHP de la carpeta del widget con variables aisladas.
	 * La vista recibe $widget (esta instancia) y $settings. Como el closure
	 * tiene el ámbito de Widget_Base, la vista puede llamar a los helpers
	 * protegidos de los traits ($widget->render_heading(), etc.).
	 *
	 * @param array<string, mixed> $vars Variables disponibles en la vista.
	 */
	protected function render_view( string $view = 'view', array $vars = [] ): void {
		$file = dirname( (string) ( new \ReflectionClass( $this ) )->getFileName() ) . '/' . sanitize_file_name( $view ) . '.php';

		if ( ! is_readable( $file ) ) {
			return;
		}

		( static function ( string $__file, array $__vars, Widget_Base $widget ): void {
			extract( $__vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
			include $__file;
		} )( $file, $vars, $this );
	}

	/**
	 * ¿Editor o vista previa de Elementor?
	 */
	protected static function is_editor(): bool {
		$plugin = \Elementor\Plugin::$instance;

		return ( isset( $plugin->editor ) && $plugin->editor->is_edit_mode() )
			|| ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() );
	}
}
