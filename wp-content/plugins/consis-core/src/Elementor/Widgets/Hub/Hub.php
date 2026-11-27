<?php
/**
 * Widget Integraciones (hub): logo o texto central con nodos alrededor
 * (icono o imagen + etiqueta) y bloque de título y texto. Sin nodos queda
 * como bloque de texto centrado.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Hub;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Hub extends Widget_Base {

	use Has_Heading;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'hub';
	}

	public function get_title(): string {
		return esc_html__( 'Integraciones (hub)', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-share';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Texto', 'consis-core' ) ] );
		$this->register_heading_content( 'title', [ 'default' => esc_html__( 'Integraciones', 'consis-core' ) ] );
		$this->register_heading_content( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'tag' => 'p', 'rows' => 5 ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_hub', [ 'label' => esc_html__( 'Diagrama', 'consis-core' ) ] );
		$this->add_control( 'center_image', [ 'label' => esc_html__( 'Logo central', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$this->add_control( 'center_text', [ 'label' => esc_html__( 'Texto central (si no hay logo)', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );

		$repeater = new Repeater();
		$repeater->add_control( 'icon', [ 'label' => esc_html__( 'Icono', 'consis-core' ), 'type' => Controls_Manager::ICONS, 'default' => [ 'value' => 'fas fa-plug', 'library' => 'fa-solid' ] ] );
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Imagen/SVG (opcional)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$repeater->add_control( 'label', [ 'label' => esc_html__( 'Etiqueta (texto en lugar de icono)', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );
		$repeater->add_control( 'name', [ 'label' => esc_html__( 'Nombre accesible', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );

		$this->add_control(
			'nodes',
			[
				'label'       => esc_html__( 'Nodos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ name || label }}}',
				'default'     => [],
			]
		);

		$this->add_control(
			'position',
			[
				'label'   => esc_html__( 'Diagrama a la', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'left',
				'options' => [
					'left'  => esc_html__( 'Izquierda', 'consis-core' ),
					'right' => esc_html__( 'Derecha', 'consis-core' ),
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
				'selectors'  => [ '{{WRAPPER}} .c-hub' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-hub__title', [ 'typography' => 'h3', 'align' => true ] );
		$this->register_heading_style( 'text', '{{WRAPPER}} .c-hub__text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'typography' => 'small', 'align' => true ] );
		$this->add_control( 'node_border', [ 'label' => esc_html__( 'Color de nodos y líneas', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-hub' => '--hub-line: {{VALUE}};' ], 'separator' => 'before' ] );
		$this->add_control( 'node_icon', [ 'label' => esc_html__( 'Color de iconos', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-hub' => '--hub-icon: {{VALUE}};' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'node_label_typography', 'label' => esc_html__( 'Etiquetas de nodo', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-hub__node-label', 'global' => [ 'default' => 'globals/typography?id=h5' ] ] );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
