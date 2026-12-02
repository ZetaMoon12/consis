<?php
/**
 * Widget Lista con iconos ("¿Cuándo necesitas…?", Beneficios): repeater de
 * icono (Elementor/SVG o imagen) + texto enriquecido, variante clara u
 * oscura y columnas responsive.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Icon_List;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Card_Style;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Media;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Icon_List extends Widget_Base {

	use Has_Heading;
	use Has_Media;
	use Has_Card_Style;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'icon-list';
	}

	public function get_title(): string {
		return esc_html__( 'Lista con iconos', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-bullet-list';
	}

	protected function media_prefixes(): array {
		return [ 'media' ];
	}

	protected function motion_children(): string {
		return '.c-icon-list__item';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Contenido', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'label' => esc_html__( 'Título (opcional)', 'consis-core' ) ] );

		$repeater = new Repeater();

		$repeater->add_control(
			'icon_type',
			[
				'label'   => esc_html__( 'Icono', 'consis-core' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'icon',
				'toggle'  => false,
				'options' => [
					'icon'  => [ 'title' => esc_html__( 'Icono', 'consis-core' ), 'icon' => 'eicon-star' ],
					'image' => [ 'title' => esc_html__( 'Imagen / SVG', 'consis-core' ), 'icon' => 'eicon-image' ],
				],
			]
		);

		$repeater->add_control(
			'icon',
			[
				'label'     => esc_html__( 'Icono', 'consis-core' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => [ 'value' => 'fas fa-check-circle', 'library' => 'fa-solid' ],
				'condition' => [ 'icon_type' => 'icon' ],
			]
		);

		$repeater->add_control(
			'image',
			[
				'label'       => esc_html__( 'Imagen o SVG', 'consis-core' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => [ 'image', 'svg' ],
				'condition'   => [ 'icon_type' => 'image' ],
			]
		);

		$repeater->add_control(
			'text',
			[
				'label'   => esc_html__( 'Texto', 'consis-core' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => esc_html__( 'Texto del elemento.', 'consis-core' ),
			]
		);

		$this->add_control(
			'items',
			[
				'label'       => esc_html__( 'Elementos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ text.replace(/<[^>]+>/g, "").slice(0, 48) }}}',
				'default'     => [
					[ 'text' => esc_html__( 'Primer elemento de la lista.', 'consis-core' ) ],
					[ 'text' => esc_html__( 'Segundo elemento de la lista.', 'consis-core' ) ],
					[ 'text' => esc_html__( 'Tercer elemento de la lista.', 'consis-core' ) ],
				],
			]
		);

		$this->end_controls_section();

		// Ilustración opcional a la izquierda de la lista (p. ej. ícono 3D de "Beneficios").
		$this->start_controls_section( 'section_media', [ 'label' => esc_html__( 'Ilustración (opcional)', 'consis-core' ) ] );
		$this->register_media_content( 'media', [ 'label' => esc_html__( 'Ilustración junto a la lista', 'consis-core' ), 'default_type' => 'none' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => esc_html__( 'Diseño', 'consis-core' ) ] );

		$this->add_control(
			'variant',
			[
				'label'   => esc_html__( 'Variante', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'light',
				'options' => [
					'light' => esc_html__( 'Clara (sobre fondo blanco)', 'consis-core' ),
					'dark'  => esc_html__( 'Oscura (sobre fondo negro)', 'consis-core' ),
					'card'  => esc_html__( 'Tarjeta oscura (degradado del color de la página, como el diseño)', 'consis-core' ),
				],
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'          => esc_html__( 'Columnas', 'consis-core' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '1',
				'tablet_default' => '1',
				'mobile_default' => '1',
				'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
				'selectors'      => [ '{{WRAPPER}} .c-icon-list__items' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
			]
		);

		$this->add_responsive_control(
			'row_gap',
			[
				'label'      => esc_html__( 'Separación vertical', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list__items' => 'row-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'column_gap',
			[
				'label'      => esc_html__( 'Separación horizontal', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list__items' => 'column-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'icon_position',
			[
				'label'     => esc_html__( 'Alineación del icono', 'consis-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => [
					'start'  => [ 'title' => esc_html__( 'Arriba', 'consis-core' ), 'icon' => 'eicon-v-align-top' ],
					'center' => [ 'title' => esc_html__( 'Centro', 'consis-core' ), 'icon' => 'eicon-v-align-middle' ],
				],
				'selectors' => [ '{{WRAPPER}} .c-icon-list__item' => 'align-items: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'dividers',
			[
				'label' => esc_html__( 'Líneas divisorias', 'consis-core' ),
				'type'  => Controls_Manager::SWITCHER,
			]
		);

		// Tarjeta oscura: medidas del diseño de las internas de Servicios (todo opcional; vacío = sin cambios).
		$this->add_responsive_control(
			'card_indent',
			[
				'label'       => esc_html__( 'Tarjeta: sangría del contenido (% del ancho)', 'consis-core' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ '%' ],
				'range'       => [ '%' => [ 'min' => 0, 'max' => 60 ] ],
				'description' => esc_html__( 'Desplaza el título y la lista hacia la derecha (tarjeta sin ilustración).', 'consis-core' ),
				'selectors'   => [
					'{{WRAPPER}} .c-icon-list--card:not(.c-icon-list--has-media) .c-icon-list__title, {{WRAPPER}} .c-icon-list--card:not(.c-icon-list--has-media) .c-icon-list__layout' => 'margin-left: {{SIZE}}{{UNIT}};',
				],
				'condition'   => [ 'variant' => 'card' ],
				'separator'   => 'before',
			]
		);

		$this->add_responsive_control(
			'card_padding',
			[
				'label'      => esc_html__( 'Tarjeta: relleno', 'consis-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px' ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list--card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
				'condition'  => [ 'variant' => 'card' ],
			]
		);

		$this->add_responsive_control(
			'card_min_height',
			[
				'label'      => esc_html__( 'Tarjeta: altura mínima', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 900 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list--card' => 'min-height: {{SIZE}}{{UNIT}};' ],
				'condition'  => [ 'variant' => 'card' ],
			]
		);

		$this->add_responsive_control(
			'card_radius',
			[
				'label'      => esc_html__( 'Tarjeta: radio de las esquinas', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 90 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list--card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
				'condition'  => [ 'variant' => 'card' ],
			]
		);

		$this->end_controls_section();

		// Estilo.
		$this->start_controls_section( 'section_style_media', [ 'label' => esc_html__( 'Ilustración', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_media_style( 'media', '{{WRAPPER}} .c-icon-list__media' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_title',
			[
				'label' => esc_html__( 'Título', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-icon-list__title', [ 'typography' => 'h3', 'align' => true ] );
		$this->add_responsive_control(
			'icon_margin',
			[
				'label'       => esc_html__( 'Margen vertical del icono', 'consis-core' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ 'px' ],
				'range'       => [ 'px' => [ 'min' => -80, 'max' => 40 ] ],
				'description' => esc_html__( 'Negativo: el icono sobresale de la fila y no la hace más alta (iconos grandes junto a textos de una línea).', 'consis-core' ),
				'selectors'   => [ '{{WRAPPER}} .c-icon-list__icon' => 'margin-block: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'title_gap',
			[
				'label'      => esc_html__( 'Espacio bajo el título', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list__title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_icon',
			[
				'label' => esc_html__( 'Icono', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Tamaño', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em', 'rem' ],
				'range'      => [ 'px' => [ 'min' => 12, 'max' => 160 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list__icon' => '--icon-size: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label'     => esc_html__( 'Color', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-icon-list__icon' => 'color: {{VALUE}}; fill: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'icon_bg',
			[
				'label'     => esc_html__( 'Fondo del icono', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-icon-list__icon' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'icon_padding',
			[
				'label'      => esc_html__( 'Relleno del icono', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list__icon' => 'padding: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'icon_radius',
			[
				'label'      => esc_html__( 'Radio del icono', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list__icon' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'icon_gap',
			[
				'label'      => esc_html__( 'Separación icono / texto', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icon-list__item' => 'column-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			[
				'label' => esc_html__( 'Texto y elementos', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .c-icon-list__text',
				'global'   => [ 'default' => 'globals/typography?id=text' ],
			]
		);

		$this->add_control(
			'text_color',
			[
				'label'     => esc_html__( 'Color del texto', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-icon-list__text' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'divider_color',
			[
				'label'     => esc_html__( 'Color de las líneas', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-icon-list' => '--divider-color: {{VALUE}};' ],
				'condition' => [ 'dividers' => 'yes' ],
			]
		);

		$this->register_card_style( 'item', '{{WRAPPER}} .c-icon-list__item', [ 'label' => esc_html__( 'Elemento', 'consis-core' ) ] );

		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
