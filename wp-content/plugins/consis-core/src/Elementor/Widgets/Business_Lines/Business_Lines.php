<?php
/**
 * Widget Líneas de negocio (acordeón horizontal): el panel activo se
 * expande con icono, título, texto y enlace; los demás quedan como barras de
 * color. En mobile pasa a acordeón vertical.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Business_Lines;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Business_Lines extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'business-lines';
	}

	public function get_title(): string {
		return esc_html__( 'Líneas de negocio (acordeón horizontal)', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-accordion';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'title' => 'Una plataforma, cinco líneas de negocio' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_items', [ 'label' => esc_html__( 'Paneles', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'icon', [ 'label' => esc_html__( 'Icono', 'consis-core' ), 'type' => Controls_Manager::ICONS, 'default' => [ 'value' => 'fas fa-shield-alt', 'library' => 'fa-solid' ] ] );
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Icono como imagen/SVG (opcional)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => esc_html__( 'Línea de negocio', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );
		$repeater->add_control( 'link_text', [ 'label' => esc_html__( 'Texto del enlace', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Explorar solución', 'consis-core' ) ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL ] );
		$repeater->add_control( 'color_1', [ 'label' => esc_html__( 'Color 1', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#b8541d' ] );
		$repeater->add_control( 'color_2', [ 'label' => esc_html__( 'Color 2', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#f0b45a' ] );

		$this->add_control(
			'items',
			[
				'label'       => esc_html__( 'Paneles', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [ [ 'title' => 'Panel 1' ], [ 'title' => 'Panel 2' ] ],
			]
		);

		$this->add_control(
			'trigger',
			[
				'label'   => esc_html__( 'Abrir con', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => [
					'hover' => esc_html__( 'Puntero o clic', 'consis-core' ),
					'click' => esc_html__( 'Solo clic', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'       => esc_html__( 'Rotación automática', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'Al entrar en pantalla el panel activo avanza solo, en bucle. Se pausa con el puntero o el foco y se cancela con cualquier interacción. No se mueve con "reducir movimiento".', 'consis-core' ),
			]
		);

		$this->add_control(
			'autoplay_interval',
			[
				'label'     => esc_html__( 'Tiempo por panel (ms)', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 3500,
				'min'       => 1500,
				'step'      => 100,
				'condition' => [ 'autoplay' => 'yes' ],
			]
		);

		$this->add_control(
			'icons_only_closed',
			[
				'label'       => esc_html__( 'Móvil: paneles cerrados solo con icono', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'En móvil, las barras cerradas muestran solo el icono (el título sigue disponible para lectores de pantalla).', 'consis-core' ),
			]
		);

		$this->add_responsive_control(
			'height',
			[
				'label'      => esc_html__( 'Altura (escritorio)', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 160, 'max' => 700 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-lines' => '--lines-h: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'bar_width',
			[
				'label'      => esc_html__( 'Ancho de las barras cerradas', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 40, 'max' => 160 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-lines' => '--lines-bar: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h2' ] );

		$this->start_controls_section( 'section_style_items', [ 'label' => esc_html__( 'Paneles', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'item_title_typography',
				'label'    => esc_html__( 'Título', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-lines__title',
				'global'   => [ 'default' => 'globals/typography?id=h5' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'item_text_typography',
				'label'    => esc_html__( 'Texto', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-lines__text',
				'global'   => [ 'default' => 'globals/typography?id=text' ],
			]
		);

		$this->add_responsive_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Tamaño del icono', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 16, 'max' => 96 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-lines' => '--lines-icon: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'radius',
			[
				'label'      => esc_html__( 'Radio', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'selectors'  => [ '{{WRAPPER}} .c-lines__item' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_motion_section();
	}
}
