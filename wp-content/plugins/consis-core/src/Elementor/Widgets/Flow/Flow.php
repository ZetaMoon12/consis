<?php
/**
 * Widget Flujo con conectores: nodos (caja de color, caja con borde o nota)
 * unidos por flechas, en horizontal o en vertical. Sirve para "movimiento de
 * póliza → motor → cuenta", "canal financiero → póliza", "póliza maestra →
 * certificados", etc.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Flow;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Flow extends Widget_Base {

	use Has_Heading;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'flow';
	}

	public function get_title(): string {
		return esc_html__( 'Flujo con conectores', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-flow';
	}

	protected function motion_children(): string {
		return '.c-flow__node';
	}

	/**
	 * El JS propio solo hace falta si el flujo anima su trazo (o en el editor).
	 *
	 * @param array<string, mixed> $settings Ajustes guardados.
	 */
	protected function needs_own_script( array $settings, bool $editor ): bool {
		return $editor || 'snake' === ( $settings['layout'] ?? 'default' ) || in_array( $settings['flow_anim'] ?? 'none', [ 'trace', 'balls' ], true );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Flujo', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'tag' => 'h3' ] );

		$repeater = new Repeater();
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => esc_html__( 'Paso', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );
		$repeater->add_control(
			'style',
			[
				'label'   => esc_html__( 'Estilo', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'outline',
				'options' => [
					'solid'   => esc_html__( 'Caja de color', 'consis-core' ),
					'outline' => esc_html__( 'Caja con borde', 'consis-core' ),
					'note'    => esc_html__( 'Nota (borde punteado)', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'nodes',
			[
				'label'       => esc_html__( 'Nodos (en orden)', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [ [ 'title' => 'Inicio', 'style' => 'solid' ], [ 'title' => 'Proceso' ], [ 'title' => 'Resultado', 'style' => 'solid' ] ],
			]
		);

		$this->add_control(
			'direction',
			[
				'label'   => esc_html__( 'Dirección (escritorio)', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'row',
				'options' => [
					'row'    => esc_html__( 'Horizontal', 'consis-core' ),
					'column' => esc_html__( 'Vertical', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'layout',
			[
				'label'       => esc_html__( 'Estilo del flujo', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'default',
				'options'     => [
					'default' => esc_html__( 'Cajas con flechas (actual)', 'consis-core' ),
					'snake'   => esc_html__( 'Serpiente (como el diseño)', 'consis-core' ),
				],
				'description' => esc_html__( 'Serpiente: textos alternados a izquierda y derecha unidos por una línea con curvas (el orden de los nodos es el de lectura). En móvil pasa a una línea vertical.', 'consis-core' ),
			]
		);

		$this->add_control(
			'flow_anim',
			[
				'label'       => esc_html__( 'Animación del conector', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'none',
				'options'     => [
					'none'  => esc_html__( 'Ninguna (flechas estáticas)', 'consis-core' ),
					'trace' => esc_html__( 'Trazo que se dibuja', 'consis-core' ),
					'balls' => esc_html__( 'Trazo + bolas que recorren el camino', 'consis-core' ),
				],
				'description' => esc_html__( 'Se reproduce al entrar en pantalla; sin movimiento con "reducir movimiento" y, si la animación móvil está desactivada, en móvil.', 'consis-core' ),
			]
		);

		$this->add_control(
			'snake_ball_count',
			[
				'label'     => esc_html__( 'Número de bolas (serpiente)', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 8,
				'min'       => 1,
				'max'       => 12,
				'condition' => [ 'layout' => 'snake', 'flow_anim' => 'balls' ],
			]
		);

		$this->add_control(
			'snake_spawn',
			[
				'label'     => esc_html__( 'Segundos entre bolas (serpiente)', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1.27,
				'min'       => 0.3,
				'max'       => 4,
				'step'      => 0.01,
				'condition' => [ 'layout' => 'snake', 'flow_anim' => 'balls' ],
			]
		);

		$this->add_control(
			'snake_travel',
			[
				'label'       => esc_html__( 'Duración del recorrido (s, serpiente)', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 3.5,
				'min'         => 1,
				'max'         => 12,
				'step'        => 0.1,
				'condition'   => [ 'layout' => 'snake', 'flow_anim' => 'balls' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 280, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-flow-wrap' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-flow__heading', [ 'typography' => 'secondary' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'node_title_typography', 'label' => esc_html__( 'Título del nodo', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-flow__title', 'global' => [ 'default' => 'globals/typography?id=secondary' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'node_text_typography', 'label' => esc_html__( 'Texto del nodo', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-flow__text', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );
		$this->add_control( 'line_color', [ 'label' => esc_html__( 'Color de bordes y flechas', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-flow__stage' => '--flow-line: {{VALUE}};' ] ] );
		$this->add_control( 'path_from', [ 'label' => esc_html__( 'Serpiente: color de inicio del trazo', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-flow__stage' => '--path-from: {{VALUE}};' ], 'condition' => [ 'layout' => 'snake' ] ] );
		$this->add_control( 'path_to', [ 'label' => esc_html__( 'Serpiente: color de fin del trazo y bolas', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-flow__stage' => '--path-to: {{VALUE}};' ], 'condition' => [ 'layout' => 'snake' ] ] );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
