<?php
/**
 * Widget Comparativa "Tu operación hoy / Con Acsel": dos tarjetas con filas
 * enfrentadas.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Compare;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Compare extends Widget_Base {

	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'compare';
	}

	public function get_title(): string {
		return esc_html__( 'Comparativa Hoy vs Con Acsel', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-table';
	}

	// AE (CUADRO / comps de página): las dos columnas hacen solo fade (sin
	// desplazamiento), ~0.7 s, con ~0.5 s entre una y otra.
	protected function default_motion(): string {
		return 'fade';
	}

	protected function default_motion_duration(): int {
		return 700;
	}

	protected function default_motion_stagger(): int {
		return 500;
	}

	protected function motion_children(): string {
		return '.c-compare__col';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Comparativa', 'consis-core' ) ] );

		$this->add_control( 'left_title', [ 'label' => esc_html__( 'Título izquierda', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Tu operación hoy' ] );
		$this->add_control( 'right_title', [ 'label' => esc_html__( 'Título derecha', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Con Acsel' ] );

		$repeater = new Repeater();
		$repeater->add_control( 'left', [ 'label' => esc_html__( 'Hoy', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2 ] );
		$repeater->add_control( 'right', [ 'label' => esc_html__( 'Con Acsel', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2 ] );

		$this->add_control(
			'rows',
			[
				'label'       => esc_html__( 'Filas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ left }}}',
				'default'     => [ [ 'left' => 'Situación actual.', 'right' => 'Con Acsel.' ] ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-compare' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'head_typography', 'label' => esc_html__( 'Títulos', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-compare__head', 'global' => [ 'default' => 'globals/typography?id=secondary' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'row_typography', 'label' => esc_html__( 'Filas', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-compare__row', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );
		$this->add_control( 'left_heading', [ 'label' => esc_html__( 'Tarjeta izquierda', 'consis-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Background::get_type(), [ 'name' => 'left_bg', 'types' => [ 'classic', 'gradient' ], 'exclude' => [ 'image' ], 'selector' => '{{WRAPPER}} .c-compare__col--left' ] );
		$this->add_control( 'right_heading', [ 'label' => esc_html__( 'Tarjeta derecha', 'consis-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		$this->add_group_control( Group_Control_Background::get_type(), [ 'name' => 'right_bg', 'types' => [ 'classic', 'gradient' ], 'exclude' => [ 'image' ], 'selector' => '{{WRAPPER}} .c-compare__col--right' ] );
		$this->add_responsive_control( 'cols_gap', [ 'label' => esc_html__( 'Separación entre tarjetas', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 80 ] ], 'selectors' => [ '{{WRAPPER}} .c-compare' => 'gap: {{SIZE}}{{UNIT}};' ], 'separator' => 'before' ] );
		$this->add_responsive_control( 'col_padding', [ 'label' => esc_html__( 'Relleno de las tarjetas', 'consis-core' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => [ 'px' ], 'selectors' => [ '{{WRAPPER}} .c-compare__col' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'row_padding', [ 'label' => esc_html__( 'Relleno vertical de las filas', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 80 ] ], 'selectors' => [ '{{WRAPPER}} .c-compare__row' => 'padding-block: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'row_min_height', [ 'label' => esc_html__( 'Altura mínima de las filas', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px', 'em' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 200 ] ], 'selectors' => [ '{{WRAPPER}} .c-compare__row' => 'min-height: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'col_radius', [ 'label' => esc_html__( 'Radio de las tarjetas', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 80 ] ], 'selectors' => [ '{{WRAPPER}} .c-compare__col' => 'border-radius: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'head_spacing', [ 'label' => esc_html__( 'Espacio bajo el título', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 120 ] ], 'selectors' => [ '{{WRAPPER}} .c-compare__head' => 'margin-bottom: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'line_color', [ 'label' => esc_html__( 'Color de las líneas', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-compare' => '--compare-line: {{VALUE}};' ], 'separator' => 'before' ] );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
