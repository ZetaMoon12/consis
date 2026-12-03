<?php
/**
 * Widget Pestañas numeradas (Diferenciales 01-03, Arquitectura): pestañas
 * accesibles con título, texto, texto destacado e imagen por pestaña.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Tabs;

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

final class Tabs extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'tabs';
	}

	public function get_title(): string {
		return esc_html__( 'Pestañas numeradas', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-tabs';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content(
			[
				'title'    => 'Lo que nos hace diferentes',
				'subtitle' => 'Tres diferencias que cambian el resultado de tu proyecto, con la evidencia detrás de cada una.',
				'align'    => 'center',
			]
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_tabs', [ 'label' => esc_html__( 'Pestañas', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'label', [ 'label' => esc_html__( 'Etiqueta de la pestaña', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => '01' ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::WYSIWYG ] );
		$repeater->add_control( 'highlight', [ 'label' => esc_html__( 'Texto destacado (bajo la línea)', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'type' => Controls_Manager::MEDIA ] );
		$repeater->add_control( 'icon_image', [ 'label' => esc_html__( 'Icono de la pestaña (imagen/SVG)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ], 'description' => esc_html__( 'Solo en la disposición Iconos: la pestaña muestra este icono (la etiqueta queda para lectores de pantalla).', 'consis-core' ) ] );
		$repeater->add_control( 'btn_text', [ 'label' => esc_html__( 'Texto del botón del panel', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );
		$repeater->add_control( 'btn_link', [ 'label' => esc_html__( 'Enlace del botón del panel', 'consis-core' ), 'type' => Controls_Manager::URL ] );

		$this->add_control(
			'tabs',
			[
				'label'       => esc_html__( 'Pestañas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ label }}} · {{{ title }}}',
				'default'     => [
					[ 'label' => '01', 'title' => 'Primera pestaña' ],
					[ 'label' => '02', 'title' => 'Segunda pestaña' ],
				],
			]
		);

		$this->add_control(
			'layout',
			[
				'label'       => esc_html__( 'Disposición', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'tabs',
				'options'     => [
					'tabs'  => esc_html__( 'Pestañas (por defecto)', 'consis-core' ),
					'icons' => esc_html__( 'Iconos: fila de iconos en escritorio y acordeón con foto y botón en móvil', 'consis-core' ),
				],
				'description' => esc_html__( 'En "Iconos" cada pestaña usa su icono; el panel activo muestra título, texto, botón y foto. En móvil los iconos pasan a acordeón vertical.', 'consis-core' ),
			]
		);

		$this->add_control(
			'mobile_accordion',
			[
				'label'       => esc_html__( 'Acordeón en móvil', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'condition'   => [ 'layout' => 'tabs' ],
				'description' => esc_html__( 'En móvil (hasta 767px) cada pestaña pasa a cabecera de acordeón con su panel debajo. El escritorio no cambia.', 'consis-core' ),
			]
		);

		$this->add_control(
			'image_side',
			[
				'label'       => esc_html__( 'Texto del encabezado a la izquierda e imagen a la derecha', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'condition'   => [ 'layout' => 'tabs' ],
				'description' => esc_html__( 'Para una pestaña con solo imagen: en escritorio el título y subtítulo quedan a la izquierda y la imagen a la derecha. En móvil se apilan.', 'consis-core' ),
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'       => esc_html__( 'Recorrer las pestañas al entrar', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => esc_html__( 'Pasa de la primera a la última pestaña una sola vez (como en el diseño) y se detiene con cualquier interacción, con el cursor encima o con "reducir movimiento".', 'consis-core' ),
			]
		);

		$this->add_control(
			'autoplay_interval',
			[
				'label'     => esc_html__( 'Tiempo por pestaña (ms)', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 2800,
				'min'       => 1500,
				'max'       => 10000,
				'condition' => [ 'autoplay' => 'yes' ],
			]
		);

		$this->add_control(
			'tabs_align',
			[
				'label'     => esc_html__( 'Alineación de las pestañas', 'consis-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'space-around',
				'options'   => [
					'space-around' => esc_html__( 'Repartidas', 'consis-core' ),
					'flex-start'   => esc_html__( 'Izquierda', 'consis-core' ),
					'center'       => esc_html__( 'Centro', 'consis-core' ),
				],
				'selectors' => [ '{{WRAPPER}} .c-tabs__list' => 'justify-content: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-tabs' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'image_column',
			[
				'label'      => esc_html__( 'Ancho de la imagen', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'range'      => [ '%' => [ 'min' => 20, 'max' => 70 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-tabs' => '--tabs-image: {{SIZE}}%;' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h2', 'subtitle' => 'small' ] );

		$this->start_controls_section( 'section_style_tabs', [ 'label' => esc_html__( 'Pestañas y panel', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'tab_typography',
				'label'    => esc_html__( 'Etiquetas', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-tabs__tab',
				'global'   => [ 'default' => 'globals/typography?id=h5' ],
			]
		);

		$this->add_control(
			'tab_active',
			[
				'label'     => esc_html__( 'Color de la pestaña activa', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-tabs' => '--tabs-active: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'panel_title_typography',
				'label'    => esc_html__( 'Título del panel', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-tabs__title',
				'global'   => [ 'default' => 'globals/typography?id=h5' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'panel_text_typography',
				'label'    => esc_html__( 'Texto del panel', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-tabs__text, {{WRAPPER}} .c-tabs__highlight',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		$this->add_responsive_control(
			'image_radius',
			[
				'label'      => esc_html__( 'Radio de la imagen', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'selectors'  => [ '{{WRAPPER}} .c-tabs__image img' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
