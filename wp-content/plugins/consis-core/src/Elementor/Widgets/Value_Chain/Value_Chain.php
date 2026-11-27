<?php
/**
 * Widget Cadena de valor (diagrama circular): nodos con título y subtítulo
 * repartidos alrededor de un anillo, con contenido central opcional. En
 * mobile pasa a lista vertical conectada.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Value_Chain;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Value_Chain extends Widget_Base {

	use Has_Heading;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'value-chain';
	}

	public function get_title(): string {
		return esc_html__( 'Cadena de valor (diagrama circular)', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-sync';
	}

	protected function motion_children(): string {
		return '.c-chain__node';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Contenido', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'default' => esc_html__( 'La cadena de valor completa, en una sola plataforma', 'consis-core' ), 'tag' => 'h3' ] );
		$this->add_control( 'intro', [ 'label' => esc_html__( 'Líneas bajo el título (una por línea)', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );

		$repeater = new Repeater();
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Nodo' ] );
		$repeater->add_control( 'subtitle', [ 'label' => esc_html__( 'Subtítulo', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );

		$this->add_control(
			'nodes',
			[
				'label'       => esc_html__( 'Nodos (en sentido horario desde arriba)', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [ [ 'title' => 'Nodo 1' ], [ 'title' => 'Nodo 2' ], [ 'title' => 'Nodo 3' ], [ 'title' => 'Nodo 4' ] ],
			]
		);

		$this->add_control( 'center_text', [ 'label' => esc_html__( 'Texto central (opcional)', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );
		$this->add_control( 'center_image', [ 'label' => esc_html__( 'Imagen central (opcional)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 280, 'max' => 1200 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-chain' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-chain__title', [ 'typography' => 'secondary' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'node_title_typography', 'label' => esc_html__( 'Título del nodo', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-chain__node-title', 'global' => [ 'default' => 'globals/typography?id=secondary' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'node_sub_typography', 'label' => esc_html__( 'Subtítulo del nodo', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-chain__node-sub', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );
		$this->add_control( 'node_bg', [ 'label' => esc_html__( 'Fondo de los nodos', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-chain' => '--chain-node: {{VALUE}};' ] ] );
		$this->add_control( 'ring_color', [ 'label' => esc_html__( 'Color del anillo', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-chain' => '--chain-ring: {{VALUE}};' ] ] );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
