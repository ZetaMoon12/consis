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
use Consis\Core\Elementor\PageSettings\FloatCard;
use Consis\Core\Elementor\PageSettings\ThemeColor;

defined( 'ABSPATH' ) || exit;

final class Manager implements Service {

	public const CATEGORY = 'consis';

	/** Pestaña propia "Animación" en el panel de cada widget Consis. */
	public const TAB_ANIMATION = 'consis-animation';

	/**
	 * Widgets del plugin (clases que extienden Base\Widget_Base).
	 *
	 * @var array<int, class-string<Base\Widget_Base>>
	 */
	private const WIDGETS = [
		Widgets\Hero\Hero::class,
		Widgets\Cta\Cta::class,
		Widgets\Icon_List\Icon_List::class,
		Widgets\Faq\Faq::class,
		Widgets\Header\Header::class,
		Widgets\Footer\Footer::class,
		Widgets\Stats\Stats::class,
		Widgets\Text_Block\Text_Block::class,
		Widgets\Routes\Routes::class,
		Widgets\Badges\Badges::class,
		Widgets\Tabs\Tabs::class,
		Widgets\Card_Carousel\Card_Carousel::class,
		Widgets\Business_Lines\Business_Lines::class,
		Widgets\Globe\Globe::class,
		Widgets\Logos\Logos::class,
		Widgets\Case_Cards\Case_Cards::class,
		Widgets\Steps\Steps::class,
		Widgets\Posts_Grid\Posts_Grid::class,
		Widgets\Problem\Problem::class,
		Widgets\Compare\Compare::class,
		Widgets\Steps_H\Steps_H::class,
		Widgets\Value_Chain\Value_Chain::class,
		Widgets\Features\Features::class,
		Widgets\Hub\Hub::class,
		Widgets\Case_Inline\Case_Inline::class,
		Widgets\Icon_Circles\Icon_Circles::class,
		Widgets\Flow\Flow::class,
		Widgets\Case_List\Case_List::class,
		Widgets\Blog_Grid\Blog_Grid::class,
		Widgets\Resource_Cards\Resource_Cards::class,
		Widgets\Path_Steps\Path_Steps::class,
		Widgets\Cycle_Steps\Cycle_Steps::class,
		Widgets\Stacked_Layers\Stacked_Layers::class,
		Widgets\Module_Puzzle\Module_Puzzle::class,
		Widgets\Spotlight\Spotlight::class,
		Widgets\Media_List\Media_List::class,
		Widgets\Photo_Carousel\Photo_Carousel::class,
		Widgets\Illustrated_Cards\Illustrated_Cards::class,
		Widgets\Form\Form::class,
		Widgets\Contact_Intro\Contact_Intro::class,
	];

	public function register(): void {
		add_action( 'elementor/init', [ $this, 'init' ] );
	}

	/**
	 * Solo se enganchan los hooks de Elementor cuando Elementor está cargado.
	 */
	public function init(): void {
		\Elementor\Controls_Manager::add_tab( self::TAB_ANIMATION, esc_html__( 'Animación', 'consis-core' ) );

		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );

		( new ThemeColor() )->register();
		( new FloatCard() )->register();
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
