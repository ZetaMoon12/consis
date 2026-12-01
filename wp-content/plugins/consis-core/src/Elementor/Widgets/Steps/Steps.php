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

	protected function needs_own_script( array $settings, bool $editor ): bool {
		// Las bolas (solo con línea) y los caminos (2x2, anillo, zigzag) necesitan JS (medir y dibujar el trazo).
		return $editor
			|| ( 'yes' === ( $settings['line'] ?? '' ) && 'yes' === ( $settings['balls'] ?? '' ) )
			|| 'list' !== ( $settings['path_layout'] ?? 'list' );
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

		$this->add_control(
			'path_layout',
			[
				'label'       => esc_html__( 'Disposición de los pasos', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'list',
				'options'     => [
					'list'   => esc_html__( 'Lista vertical', 'consis-core' ),
					'grid2'  => esc_html__( '2×2 (serpiente, como el diseño de Servicios)', 'consis-core' ),
					'ring'   => esc_html__( 'Anillo (4 pasos, como Gerencia)', 'consis-core' ),
					'zigzag' => esc_html__( 'Zigzag (como Consultoría)', 'consis-core' ),
				],
				'description' => esc_html__( 'Coloca los pasos y dibuja el camino que los une (el orden de lectura es siempre el de la lista). El anillo necesita exactamente 4 pasos; el 2×2 y el zigzag, 3 o más. En móvil vuelve a la lista vertical.', 'consis-core' ),
			]
		);

		$this->add_control(
			'balls',
			[
				'label'       => esc_html__( 'Bolas que recorren el camino', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'Bolitas que recorren la línea o el camino de un paso al siguiente (animación de After Effects). Requiere "Línea que une los pasos". Se ocultan con "reducir movimiento".', 'consis-core' ),
				'condition'   => [ 'line' => 'yes' ],
			]
		);

		$this->add_control(
			'balls_count',
			[
				'label'     => esc_html__( 'Número de bolas', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 6,
				'min'       => 1,
				'max'       => 10,
				'condition' => [ 'line' => 'yes', 'balls' => 'yes' ],
			]
		);

		$this->add_control(
			'balls_speed',
			[
				'label'       => esc_html__( 'Duración del recorrido (s)', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 3.5,
				'min'         => 1,
				'max'         => 12,
				'step'        => 0.1,
				'description' => esc_html__( 'Lo que tarda cada bola en bajar por todo el camino. Las bolas salen a intervalos iguales.', 'consis-core' ),
				'condition'   => [ 'line' => 'yes', 'balls' => 'yes' ],
			]
		);

		$this->add_control(
			'balls_spawn',
			[
				'label'       => esc_html__( 'Segundos entre bolas (caminos 2×2, anillo, zigzag)', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'max'         => 4,
				'step'        => 0.01,
				'description' => esc_html__( '0 = automático (recorrido / número de bolas). AE: Servicios 1.37, Consultoría 1.05, Gerencia 1.1.', 'consis-core' ),
				'condition'   => [ 'line' => 'yes', 'balls' => 'yes', 'path_layout!' => 'list' ],
			]
		);

		$this->add_control(
			'balls_size',
			[
				'label'      => esc_html__( 'Tamaño de la bola (px)', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 6, 'max' => 28 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps' => '--steps-ball: {{SIZE}}{{UNIT}};' ],
				'condition'  => [ 'line' => 'yes', 'balls' => 'yes' ],
			]
		);

		$this->add_control(
			'balls_color',
			[
				'label'     => esc_html__( 'Color de las bolas', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-steps' => '--steps-ball-color: {{VALUE}};' ],
				'condition' => [ 'line' => 'yes', 'balls' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo de la lista', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-steps__stage' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h2' ] );

		$this->start_controls_section( 'section_style_steps', [ 'label' => esc_html__( 'Pasos', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'step_title_typography', 'label' => esc_html__( 'Título', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-steps__title', 'global' => [ 'default' => 'globals/typography?id=text' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'step_text_typography', 'label' => esc_html__( 'Texto', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-steps__text', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );

		$this->add_control(
			'path_from',
			[
				'label'     => esc_html__( 'Camino: color de inicio', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-steps' => '--path-from: {{VALUE}};' ],
				'condition' => [ 'path_layout!' => 'list' ],
			]
		);

		$this->add_control(
			'path_to',
			[
				'label'     => esc_html__( 'Camino: color de fin', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-steps' => '--path-to: {{VALUE}};' ],
				'condition' => [ 'path_layout!' => 'list' ],
			]
		);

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
				'selectors'  => [
					'{{WRAPPER}} .c-steps__list'  => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .c-steps__stage' => '--steps-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
