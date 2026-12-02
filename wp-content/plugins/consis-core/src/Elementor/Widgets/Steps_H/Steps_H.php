<?php
/**
 * Widget Pasos 1-5 (acordeón horizontal numerado): el paso activo se expande
 * y los demás quedan como barras con su número; colores alternos y autoplay
 * opcional. En mobile pasa a acordeón vertical.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Steps_H;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Steps_H extends Widget_Base {

	use Has_Heading;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'steps-h';
	}

	public function get_title(): string {
		return esc_html__( 'Pasos 1-5 (acordeón horizontal)', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-number-field';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Pasos', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'tag' => 'h3' ] );

		$repeater = new Repeater();
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => esc_html__( 'Paso', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );

		$this->add_control(
			'steps',
			[
				'label'       => esc_html__( 'Pasos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [ [ 'title' => 'Paso 1' ], [ 'title' => 'Paso 2' ], [ 'title' => 'Paso 3' ] ],
			]
		);

		$this->add_control(
			'active',
			[
				'label'   => esc_html__( 'Paso abierto al cargar', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'last',
				'options' => [
					'first' => esc_html__( 'El primero', 'consis-core' ),
					'last'  => esc_html__( 'El último', 'consis-core' ),
				],
			]
		);

		$this->add_control( 'autoplay', [ 'label' => esc_html__( 'Avance automático', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'interval', [ 'label' => esc_html__( 'Intervalo (ms)', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 3500, 'min' => 1000, 'condition' => [ 'autoplay' => 'yes' ] ] );

		$this->add_control( 'color_a', [ 'label' => esc_html__( 'Color A (impares)', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#b8541d', 'separator' => 'before' ] );
		$this->add_control( 'color_a2', [ 'label' => esc_html__( 'Color A claro', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#f0b45a' ] );
		$this->add_control( 'color_b', [ 'label' => esc_html__( 'Color B (pares)', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#1f7436' ] );
		$this->add_control( 'color_b2', [ 'label' => esc_html__( 'Color B claro', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#3fb456' ] );

		$this->add_responsive_control(
			'height',
			[
				'label'      => esc_html__( 'Altura (escritorio)', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 120, 'max' => 500 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps-h' => '--steps-h: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'bar_width',
			[
				'label'      => esc_html__( 'Ancho de las barras cerradas', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 40, 'max' => 160 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps-h' => '--steps-bar: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'bars_gap',
			[
				'label'      => esc_html__( 'Separación entre barras', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps-h' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'bars_radius',
			[
				'label'      => esc_html__( 'Radio de las barras', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps-h__item' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'mobile_numbers_only',
			[
				'label'       => esc_html__( 'Móvil: barras cerradas solo con el número', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'En móvil las barras cerradas muestran solo el número (el título sigue disponible para lectores de pantalla).', 'consis-core' ),
			]
		);

		$this->add_control(
			'peek',
			[
				'label'       => esc_html__( 'Escritorio: barras cerradas con el texto recortado', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'Las barras cerradas dejan ver el inicio del título y del texto, tapados por la siguiente (diseño de Salud). Por defecto solo muestran el número.', 'consis-core' ),
			]
		);

		$this->add_responsive_control(
			'text_width',
			[
				'label'      => esc_html__( 'Ancho del texto del paso', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 160, 'max' => 700 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps-h-wrap' => '--steps-text-w: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'title_gap',
			[
				'label'      => esc_html__( 'Espacio bajo el título', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps-h__heading' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps-h-wrap' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-steps-h__heading', [ 'typography' => 'small' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'num_typography', 'label' => esc_html__( 'Número', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-steps-h__num', 'global' => [ 'default' => 'globals/typography?id=h4' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'step_title_typography', 'label' => esc_html__( 'Título del paso', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-steps-h__title', 'global' => [ 'default' => 'globals/typography?id=secondary' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'step_text_typography', 'label' => esc_html__( 'Texto', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-steps-h__text', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );
		$this->end_controls_section();

		$this->register_motion_section();
	}
}
