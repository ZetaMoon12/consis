<?php
/**
 * Widget Camino de pasos: pasos de texto que alternan izquierda / derecha unidos por una línea
 * sinuosa (tramos horizontales con esquinas redondeadas que bajan en S) con nodos en los tramos.
 * El SVG lo genera path-steps.js midiendo el DOM, así que sirve para cualquier número de pasos
 * (3 o más; con 2 dibuja una recta). La línea se dibuja al entrar en pantalla y los nodos aparecen
 * al paso del trazo; con "reducir movimiento" se muestra el estado final.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Path_Steps;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Path_Steps extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'path-steps';
	}

	public function get_title(): string {
		return esc_html__( 'Camino de pasos', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-flow';
	}

	public function get_keywords(): array {
		return [ 'consis', 'camino', 'pasos', 'proceso', 'linea', 'path', 'steps' ];
	}

	protected function motion_children(): string {
		return '.c-pps__item';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'title' => '', 'align' => 'left' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_steps', [ 'label' => esc_html__( 'Pasos', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => esc_html__( 'Paso', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );

		$this->add_control(
			'steps',
			[
				'label'       => esc_html__( 'Pasos (3 o más para el camino sinuoso)', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [
					[ 'title' => '1. Primer paso', 'text' => 'Descripción breve.' ],
					[ 'title' => '2. Segundo paso', 'text' => 'Descripción breve.' ],
					[ 'title' => '3. Tercer paso', 'text' => 'Descripción breve.' ],
				],
			]
		);

		$this->add_control(
			'ends_big',
			[
				'label'       => esc_html__( 'Primer y último paso como titulares grandes', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'El primero y el último paso muestran el título grande (sin texto), como origen y destino del camino (diseño de Protección de Crédito). Por defecto todos los pasos tienen el mismo tamaño.', 'consis-core' ),
			]
		);

		$this->add_control(
			'node_positions',
			[
				'label'       => esc_html__( 'Posición de los nodos (% de cada tramo)', 'consis-core' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '27,40,46',
				'description' => esc_html__( 'Un valor por tramo horizontal, separados por comas (0-100). Si hay más tramos que valores, se repiten. Vacío = sin nodos.', 'consis-core' ),
			]
		);

		$this->add_responsive_control(
			'last_anchor',
			[
				'label'       => esc_html__( 'Último tramo alineado con', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'bottom',
				'options'     => [
					'bottom' => esc_html__( 'El final del último paso', 'consis-core' ),
					'title'  => esc_html__( 'El título del último paso', 'consis-core' ),
				],
				'selectors'   => [ '{{WRAPPER}} .c-pps' => '--pps-last: {{VALUE}};' ],
				'description' => esc_html__( 'En el diseño de Servicios: al final en escritorio y a la altura del título en móvil.', 'consis-core' ),
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 280, 'max' => 1600 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-pps__stage' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'col',
			[
				'label'      => esc_html__( 'Ancho de la columna de texto', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 140, 'max' => 700 ],
					'%'  => [ 'min' => 20, 'max' => 70 ],
				],
				'selectors'  => [ '{{WRAPPER}} .c-pps' => '--pps-col: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'      => esc_html__( 'Espacio vertical para cada giro de la línea', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 30, 'max' => 300 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-pps' => '--pps-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_anim', [ 'label' => esc_html__( 'Línea y animación', 'consis-core' ) ] );

		$this->add_control(
			'draw',
			[
				'label'       => esc_html__( 'Dibujar la línea al entrar en pantalla', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'Con "reducir movimiento" del sistema (o desactivado) se muestra el trazo final.', 'consis-core' ),
			]
		);
		$this->add_control(
			'duration',
			[
				'label'     => esc_html__( 'Duración del trazo (s)', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 2.4,
				'min'       => 0.4,
				'max'       => 12,
				'step'      => 0.1,
				'condition' => [ 'draw' => 'yes' ],
			]
		);
		$this->add_control(
			'nodes_pop',
			[
				'label'     => esc_html__( 'Los nodos aparecen al paso del trazo', 'consis-core' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ 'draw' => 'yes' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h2' ] );

		$this->start_controls_section( 'section_style_steps', [ 'label' => esc_html__( 'Pasos y línea', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'step_title_typography',
				'label'    => esc_html__( 'Título del paso', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-pps__title',
			]
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'step_text_typography',
				'label'    => esc_html__( 'Texto del paso', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-pps__text',
			]
		);

		$colors = [
			'step_title_color' => [ esc_html__( 'Color del título del paso', 'consis-core' ), '.c-pps__title', 'color' ],
			'step_text_color'  => [ esc_html__( 'Color del texto del paso', 'consis-core' ), '.c-pps__text', 'color' ],
			'line_from'   => [ esc_html__( 'Línea: color a la izquierda', 'consis-core' ), '.c-pps', '--pps-from' ],
			'line_to'     => [ esc_html__( 'Línea: color a la derecha', 'consis-core' ), '.c-pps', '--pps-to' ],
			'node_color'  => [ esc_html__( 'Color de los nodos', 'consis-core' ), '.c-pps', '--pps-node-color' ],
		];
		foreach ( $colors as $id => [ $label, $sel, $prop ] ) {
			$this->add_control(
				$id,
				[
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} ' . $sel => $prop . ': {{VALUE}};' ],
				]
			);
		}

		$sizes = [
			'stroke' => [ esc_html__( 'Grosor de la línea (px)', 'consis-core' ), '--pps-stroke', 1, 12 ],
			'node'   => [ esc_html__( 'Diámetro de los nodos (px)', 'consis-core' ), '--pps-node', 8, 64 ],
			'radius' => [ esc_html__( 'Radio de las esquinas (px)', 'consis-core' ), '--pps-radius', 4, 80 ],
		];
		foreach ( $sizes as $id => [ $label, $var, $min, $max ] ) {
			$this->add_responsive_control(
				$id,
				[
					'label'      => $label,
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'px' ],
					'range'      => [ 'px' => [ 'min' => $min, 'max' => $max, 'step' => 0.5 ] ],
					'selectors'  => [ '{{WRAPPER}} .c-pps' => $var . ': {{SIZE}}{{UNIT}};' ],
				]
			);
		}

		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
