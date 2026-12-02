<?php
/**
 * Widget Rutas de modernización: caja de origen, rutas con flecha y caja de
 * destino ("Tu core actual" → rutas 1 y 2 → "Operación modernizada").
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Routes;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Routes extends Widget_Base {

	use Has_Heading;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'routes';
	}

	public function get_title(): string {
		return esc_html__( 'Rutas de modernización', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-flow';
	}

	protected function motion_children(): string {
		return '.c-routes__box, .c-routes__route';
	}

	// La coreografía propia (routes.js) sustituye al reveal genérico del bloque.
	protected function default_motion(): string {
		return 'none';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Contenido', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'default' => esc_html__( 'Las dos rutas de modernización', 'consis-core' ), 'tag' => 'h3' ] );

		$this->add_control( 'origin', [ 'label' => esc_html__( 'Caja de origen', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => esc_html__( 'Tu core actual', 'consis-core' ) ] );
		$this->add_control( 'target', [ 'label' => esc_html__( 'Caja de destino', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => esc_html__( 'Operación modernizada', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Ruta', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );

		$this->add_control(
			'routes',
			[
				'label'       => esc_html__( 'Rutas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [
					[ 'title' => 'Ruta 1: integrar sin reemplazar', 'text' => 'Los módulos Acsel (Claims, Factory, Reinsurance, Mobile) se conectan a tu legacy y modernizan por fases, sin detener la operación.' ],
					[ 'title' => 'Ruta 2: cambio de core completo', 'text' => 'Acsel Suite reemplaza tu core, con migración planificada por análisis de brechas y construcción en sprints.' ],
				],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-routes' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'box_width',
			[
				'label'      => esc_html__( 'Ancho de las cajas de origen y destino', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 100, 'max' => 400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-routes__grid' => 'grid-template-columns: {{SIZE}}{{UNIT}} minmax(0, 1fr) {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'box_min_height',
			[
				'label'      => esc_html__( 'Alto mínimo de las cajas', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 500 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-routes__box' => 'min-height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->register_heading_style( 'title', '{{WRAPPER}} .c-routes__title', [ 'typography' => 'small' ] );

		$this->add_control( 'origin_heading', [ 'label' => esc_html__( 'Caja de origen', 'consis-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Background::get_type(), [ 'name' => 'origin_bg', 'types' => [ 'classic', 'gradient' ], 'exclude' => [ 'image' ], 'selector' => '{{WRAPPER}} .c-routes__box--origin' ] );

		$this->add_control( 'target_heading', [ 'label' => esc_html__( 'Caja de destino', 'consis-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Background::get_type(), [ 'name' => 'target_bg', 'types' => [ 'classic', 'gradient' ], 'exclude' => [ 'image' ], 'selector' => '{{WRAPPER}} .c-routes__box--target' ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'box_typography',
				'label'     => esc_html__( 'Texto de las cajas', 'consis-core' ),
				'selector'  => '{{WRAPPER}} .c-routes__box',
				'global'    => [ 'default' => 'globals/typography?id=text' ],
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'route_typography',
				'label'    => esc_html__( 'Texto de las rutas', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-routes__route',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		$this->add_control(
			'line_color',
			[
				'label'     => esc_html__( 'Color de líneas', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-routes' => '--routes-line: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'arrow_color',
			[
				'label'     => esc_html__( 'Color de flechas', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-routes' => '--routes-arrow: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_motion_section();

		$this->start_controls_section( 'section_draw', [ 'label' => esc_html__( 'Dibujo de rutas', 'consis-core' ), 'tab' => \Consis\Core\Elementor\Manager::TAB_ANIMATION ] );
		$this->add_control(
			'draw',
			[
				'label'       => esc_html__( 'Dibujar las rutas al entrar', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'Caja de origen, líneas y flechas que se dibujan (0.6 s) y caja de destino, escalonadas desde que el bloque entra en pantalla.', 'consis-core' ),
			]
		);
		$this->add_control(
			'draw_mobile',
			[
				'label'     => esc_html__( 'Animar en mobile', 'consis-core' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ 'draw' => 'yes' ],
			]
		);
		$this->end_controls_section();
	}
}
