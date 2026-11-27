<?php
/**
 * Widget Proceso / Camino: pasos con icono, título y texto ("Del diagnóstico
 * a la operación estable…"), con línea de unión opcional.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Steps;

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

final class Steps extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'steps';
	}

	public function get_title(): string {
		return esc_html__( 'Proceso / Camino', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-time-line';
	}

	protected function motion_children(): string {
		return '.c-steps__item';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'title' => 'Del diagnóstico a la operación estable, en un camino que puedes auditar', 'button' => 'Conoce nuestros servicios', 'align' => 'center' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_steps', [ 'label' => esc_html__( 'Pasos', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'icon', [ 'label' => esc_html__( 'Icono', 'consis-core' ), 'type' => Controls_Manager::ICONS, 'default' => [ 'value' => 'fas fa-search', 'library' => 'fa-solid' ] ] );
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Icono como imagen/SVG (opcional)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => esc_html__( 'Paso', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );

		$this->add_control(
			'steps',
			[
				'label'       => esc_html__( 'Pasos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [ [ 'title' => 'Paso 1' ], [ 'title' => 'Paso 2' ] ],
			]
		);

		$this->add_control(
			'line',
			[
				'label' => esc_html__( 'Línea que une los pasos', 'consis-core' ),
				'type'  => Controls_Manager::SWITCHER,
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo de la lista', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps__list' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h2' ] );

		$this->start_controls_section( 'section_style_steps', [ 'label' => esc_html__( 'Pasos', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'step_title_typography', 'label' => esc_html__( 'Título', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-steps__title', 'global' => [ 'default' => 'globals/typography?id=text' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'step_text_typography', 'label' => esc_html__( 'Texto', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-steps__text', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );

		$this->add_responsive_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Tamaño del icono', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 16, 'max' => 120 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps' => '--steps-icon: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label'     => esc_html__( 'Color del icono', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-steps__icon' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'      => esc_html__( 'Separación entre pasos', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps__list' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
