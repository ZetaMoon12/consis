<?php
/**
 * Widget Pasos en ciclo: un anillo con un nodo por paso, arcos exteriores y
 * el texto de cada paso alrededor (arriba, derecha, abajo, izquierda con 4
 * pasos). Entra al hacerse visible (anillo, nodos, arcos y textos en cascada)
 * y mantiene la misma composición, reducida, en móvil.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Cycle_Steps;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Cycle_Steps extends Widget_Base {

	use Has_Heading;
	use Has_Reveal_Animation;

	/** Lienzo en unidades de diseño (1200 px de ancho). */
	public const W = 1200;
	public const H = 760;

	protected function slug(): string {
		return 'cycle-steps';
	}

	public function get_title(): string {
		return esc_html__( 'Pasos en ciclo (círculo)', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-circle-o';
	}

	public function get_keywords(): array {
		return [ 'consis', 'ciclo', 'circulo', 'proceso', 'pasos', 'cycle' ];
	}

	protected function default_motion(): string {
		return 'none';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Pasos', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'label' => esc_html__( 'Título (opcional)', 'consis-core' ), 'default' => esc_html__( 'Proceso', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título del paso', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => esc_html__( 'Paso', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 4 ] );

		$this->add_control(
			'steps',
			[
				'label'       => esc_html__( 'Pasos (en sentido horario desde arriba)', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [
					[ 'title' => 'Paso 1', 'text' => 'Descripción del primer paso.' ],
					[ 'title' => 'Paso 2', 'text' => 'Descripción del segundo paso.' ],
					[ 'title' => 'Paso 3', 'text' => 'Descripción del tercer paso.' ],
					[ 'title' => 'Paso 4', 'text' => 'Descripción del cuarto paso.' ],
				],
			]
		);

		$this->add_responsive_control(
			'title_gap',
			[
				'label'      => esc_html__( 'Espacio bajo el título', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-cycle__title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'design',
			[
				'label'       => esc_html__( 'Diseño', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => [
					''     => esc_html__( 'Anillo con nodos (Servicios)', 'consis-core' ),
					'ring' => esc_html__( 'Anillo vacío con arcos grandes (Cumplimiento, 5 pasos)', 'consis-core' ),
				],
				'description' => esc_html__( 'El diseño "Anillo vacío" solo cambia la composición con 5 pasos: sin nodos, anillo central grande, arcos amplios y textos más grandes.', 'consis-core' ),
			]
		);

		$this->add_control(
			'animate',
			[
				'label'       => esc_html__( 'Animación de entrada', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'Al hacerse visible, el anillo y los arcos se dibujan, los nodos aparecen y los textos entran en cascada. Se desactiva con "reducir movimiento".', 'consis-core' ),
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo del círculo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 280, 'max' => 1600 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-cycle__stage' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->register_heading_style( 'title', '{{WRAPPER}} .c-cycle__title', [ 'typography' => 'h2', 'align' => true ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'step_title_typography',
				'label'    => esc_html__( 'Título del paso', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-cycle__step-title',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'step_text_typography',
				'label'    => esc_html__( 'Texto del paso', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-cycle__step-text',
			]
		);

		$this->add_control( 'text_color', [ 'label' => esc_html__( 'Color de los textos', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-cycle' => '--cycle-text: {{VALUE}};' ], 'separator' => 'before' ] );
		$this->add_control( 'node_color', [ 'label' => esc_html__( 'Color de los nodos', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-cycle' => '--cycle-node: {{VALUE}};' ] ] );
		$this->add_control( 'ring_color', [ 'label' => esc_html__( 'Color del anillo', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-cycle' => '--cycle-ring: {{VALUE}};' ] ] );
		$this->add_control( 'arc_color', [ 'label' => esc_html__( 'Color de los arcos', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-cycle' => '--cycle-arc: {{VALUE}};' ] ] );

		$this->end_controls_section();

		$this->register_motion_section();
	}
}
