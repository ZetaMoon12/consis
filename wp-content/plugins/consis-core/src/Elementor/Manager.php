<?php
/**
 * Integración con Elementor: categoría "Consis", registro de widgets y
 * ajustes de página propios.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor;

use Consis\Core\Contracts\Service;
use Consis\Core\Elementor\PageSettings\ThemeColor;

defined( 'ABSPATH' ) || exit;

final class Manager implements Service {

	public const CATEGORY = 'consis';

	/**
	 * Widgets del plugin (clases que extienden Base\Widget_Base).
	 * Se añaden a partir de la Fase 3.
	 *
	 * @var array<int, class-string<Base\Widget_Base>>
	 */
	private const WIDGETS = [];

	public function register(): void {
		add_action( 'elementor/init', [ $this, 'init' ] );
	}

	/**
	 * Solo se enganchan los hooks de Elementor cuando Elementor está cargado.
	 */
	public function init(): void {
		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );

		( new ThemeColor() )->register();
	}

	public function register_category( \Elementor\Elements_Manager $elements_manager ): void {
		$elements_manager->add_category(
			self::CATEGORY,
			[
				'title' => esc_html__( 'Consis', 'consis-core' ),
				'icon'  => 'eicon-star',
			]
		);
	}

	public function register_widgets( \Elementor\Widgets_Manager $widgets_manager ): void {
		/**
		 * Permite añadir o quitar widgets Consis.
		 *
		 * @param array<int, class-string> $widgets Clases de widget.
		 */
		$widgets = (array) apply_filters( 'consis/elementor/widgets', self::WIDGETS );

		foreach ( $widgets as $class ) {
			if ( is_string( $class ) && class_exists( $class ) && is_subclass_of( $class, Base\Widget_Base::class ) ) {
				$widgets_manager->register( new $class() );
			}
		}
	}
}
