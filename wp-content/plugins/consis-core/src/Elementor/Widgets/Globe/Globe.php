<?php
/**
 * Widget Globo de presencia: esfera con medio (imagen del mapa, Lottie o
 * video), países con posición x/y que aparecen en secuencia, métricas
 * superpuestas con conteo y botón.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Globe;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Media;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Consis\Core\Support\Assets;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Globe extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Media;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'globe';
	}

	public function get_title(): string {
		return esc_html__( 'Globo de presencia', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-globe';
	}

	protected function media_prefixes(): array {
		return [ 'media' ];
	}

	protected function default_motion(): string {
		return 'fade';
	}

	protected function runtime_depends( array $settings, bool $editor ): array {
		return [ Assets::HANDLE_COUNTER ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Textos y botón', 'consis-core' ) ] );
		$this->register_heading_content( 'title', [ 'default' => esc_html__( 'Presente en más de 20 países de América, Europa y Asia', 'consis-core' ) ] );
		$this->register_heading_content( 'subtitle', [ 'label' => esc_html__( 'Subtítulo', 'consis-core' ), 'tag' => 'p', 'rows' => 3 ] );
		$this->register_button_content( 'btn', [ 'text' => esc_html__( 'Ver presencia por país', 'consis-core' ), 'style' => 'light' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_metrics', [ 'label' => esc_html__( 'Métricas superpuestas', 'consis-core' ) ] );
		$metrics = new Repeater();
		$metrics->add_control( 'number', [ 'label' => esc_html__( 'Número', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 20 ] );
		$metrics->add_control( 'suffix', [ 'label' => esc_html__( 'Sufijo', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => '+' ] );
		$metrics->add_control( 'label', [ 'label' => esc_html__( 'Etiqueta', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'default' => esc_html__( 'Etiqueta', 'consis-core' ) ] );
		$this->add_control(
			'metrics',
			[
				'label'       => esc_html__( 'Métricas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $metrics->get_controls(),
				'title_field' => '{{{ number }}}{{{ suffix }}} · {{{ label }}}',
				'default'     => [],
			]
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_globe', [ 'label' => esc_html__( 'Globo y países', 'consis-core' ) ] );
		$this->register_media_content( 'media', [ 'label' => esc_html__( 'Medio del globo', 'consis-core' ) ] );

		$this->add_control( 'map_heading', [ 'label' => esc_html__( 'Encuadre del mapa (solo imagen)', 'consis-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
		foreach ( [
			'map_w' => [ esc_html__( 'Ancho del mapa (%)', 'consis-core' ), 230, 100, 400, '--map-w' ],
			'map_x' => [ esc_html__( 'Desplazamiento horizontal (%)', 'consis-core' ), -14, -300, 100, '--map-x' ],
			'map_y' => [ esc_html__( 'Desplazamiento vertical (%)', 'consis-core' ), 4, -100, 100, '--map-y' ],
		] as $id => [ $label, $default, $min, $max, $var ] ) {
			$this->add_responsive_control(
				$id,
				[
					'label'      => $label,
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ '%' ],
					'range'      => [ '%' => [ 'min' => $min, 'max' => $max ] ],
					'default'    => [ 'unit' => '%', 'size' => $default ],
					'selectors'  => [ '{{WRAPPER}} .c-globe' => $var . ': {{SIZE}}%;' ],
				]
			);
		}

		$countries = new Repeater();
		$countries->add_control( 'name', [ 'label' => esc_html__( 'País', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'País' ] );
		$countries->add_control( 'x', [ 'label' => esc_html__( 'Posición X (%)', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 100, 'step' => 0.1, 'default' => 50 ] );
		$countries->add_control( 'y', [ 'label' => esc_html__( 'Posición Y (%)', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 100, 'step' => 0.1, 'default' => 50 ] );
		$countries->add_control(
			'side',
			[
				'label'   => esc_html__( 'Etiqueta a la', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'right',
				'options' => [
					'right' => esc_html__( 'Derecha', 'consis-core' ),
					'left'  => esc_html__( 'Izquierda', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'countries',
			[
				'label'       => esc_html__( 'Países (en orden de aparición)', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $countries->get_controls(),
				'title_field' => '{{{ name }}} ({{{ x }}}, {{{ y }}})',
				'separator'   => 'before',
				'default'     => [],
			]
		);

		$this->add_control(
			'interval',
			[
				'label'   => esc_html__( 'Tiempo por país (ms)', 'consis-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 900,
				'min'     => 100,
				'max'     => 3000,
			]
		);

		$this->add_control(
			'video_speed',
			[
				'label'       => esc_html__( 'Velocidad del giro', 'consis-core' ),
				'description' => esc_html__( '1 = velocidad original del video; 0.35 = giro lento. Los puntos siguen al video.', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 1,
				'min'         => 0.1,
				'max'         => 2,
				'step'        => 0.05,
				'condition'   => [ 'media_type' => 'video' ],
			]
		);

		$this->add_control(
			'spin_intro',
			[
				'label'       => esc_html__( 'Giro rápido al fijarse', 'consis-core' ),
				'description' => esc_html__( 'Solo en una sección con la clase is-pin-stage (escritorio/tablet): el globo espera quieto, y al fijarse da una vuelta rápida y sigue girando lento. Desactivado: gira siempre a "Velocidad del giro".', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'condition'   => [ 'media_type' => 'video' ],
			]
		);

		$this->add_control(
			'slow_speed',
			[
				'label'       => esc_html__( 'Velocidad del tramo lento', 'consis-core' ),
				'description' => esc_html__( '0.11 = unos 5°/s (64° en 13 s). Es la velocidad tras el giro rápido.', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0.11,
				'min'         => 0.05,
				'max'         => 1,
				'step'        => 0.01,
				'condition'   => [ 'media_type' => 'video', 'spin_intro' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'size',
			[
				'label'      => esc_html__( 'Diámetro del globo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'vw' ],
				'range'      => [ 'px' => [ 'min' => 240, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-globe' => '--globe-size: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'visible',
			[
				'label'      => esc_html__( 'Parte visible del globo (%)', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'range'      => [ '%' => [ 'min' => 30, 'max' => 100 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-globe' => '--globe-visible: {{SIZE}};' ],
			]
		);

		$this->add_control(
			'crop',
			[
				'label'        => esc_html__( 'Cortar el globo por abajo', 'consis-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'description'  => esc_html__( 'Oculta lo que sobra de "Parte visible del globo": solo se ve la mitad superior, cortada por el borde inferior (como en el diseño). Quita el relleno inferior del contenedor para que el corte coincida con el borde de la sección.', 'consis-core' ),
				'return_value' => 'yes',
			]
		);

		$this->add_responsive_control(
			'head_width',
			[
				'label'      => esc_html__( 'Ancho del bloque de título', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'custom' ],
				'range'      => [ 'px' => [ 'min' => 280, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-globe__head' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// Estilo.
		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Textos', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-globe__title', [ 'typography' => 'h2', 'align' => true ] );
		$this->register_heading_style( 'subtitle', '{{WRAPPER}} .c-globe__subtitle', [ 'label' => esc_html__( 'Subtítulo', 'consis-core' ), 'typography' => 'small', 'align' => true ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style_globe', [ 'label' => esc_html__( 'Globo, países y métricas', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		foreach ( [
			'sphere_color' => [ esc_html__( 'Color de la esfera', 'consis-core' ), '--globe-sphere' ],
			'rim_color'    => [ esc_html__( 'Color del borde', 'consis-core' ), '--globe-rim' ],
			'pin_color'    => [ esc_html__( 'Color de los puntos', 'consis-core' ), '--globe-pin' ],
		] as $id => [ $label, $var ] ) {
			$this->add_control(
				$id,
				[
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .c-globe' => $var . ': {{VALUE}};' ],
				]
			);
		}

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'country_typography',
				'label'    => esc_html__( 'Etiquetas de país', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-globe__label',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'metric_typography',
				'label'    => esc_html__( 'Número de las métricas', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-globe__metric-number',
				'global'   => [ 'default' => 'globals/typography?id=h3' ],
			]
		);

		$this->register_button_style( 'btn', '{{WRAPPER}} .c-globe__btn' );

		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
