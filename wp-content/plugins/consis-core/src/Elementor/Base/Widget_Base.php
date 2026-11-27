<?php
/**
 * Clase base de todos los widgets Consis.
 *
 * Aporta: categoría "Consis", carga de assets por widget (solo si el widget
 * está en la página), DOM optimizado y un render con vista separada
 * (view.php junto a la clase del widget). Los traits de controles
 * compartidos (Elementor/Traits) se suman en la Fase 3.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Base;

use Consis\Core\Elementor\Manager;
use Consis\Core\Support\Assets;

defined( 'ABSPATH' ) || exit;

abstract class Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Slug corto del widget (p. ej. "hero"). Debe coincidir con el nombre de
	 * sus archivos hero.scss / hero.js en la carpeta del widget.
	 */
	abstract protected function slug(): string;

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
	 * CSS propio del widget, si fue compilado.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		$handle = Assets::widget_handle( $this->slug() );

		return wp_style_is( $handle, 'registered' ) ? [ $handle ] : [];
	}

	/**
	 * JS propio del widget, si fue compilado.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		$handle = Assets::widget_handle( $this->slug() );

		return wp_script_is( $handle, 'registered' ) ? [ $handle ] : [];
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

	/**
	 * Incluye una vista PHP de la carpeta del widget con variables aisladas.
	 *
	 * @param array<string, mixed> $vars Variables disponibles en la vista.
	 */
	protected function render_view( string $view = 'view', array $vars = [] ): void {
		$file = dirname( ( new \ReflectionClass( $this ) )->getFileName() ) . '/' . sanitize_file_name( $view ) . '.php';

		if ( ! is_readable( $file ) ) {
			return;
		}

		( static function ( string $__file, array $__vars, Widget_Base $widget ): void {
			extract( $__vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
			include $__file;
		} )( $file, $vars + [ 'settings' => $this->get_settings_for_display() ], $this );
	}
}
