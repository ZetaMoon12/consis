<?php
/**
 * Widget Hero: breadcrumb, etiqueta, título, subtítulo, 1-2 botones y un
 * medio (imagen, Lottie o video) sobre fondo oscuro con brillo del tema,
 * degradado o claro con red. Layout dividido o centrado.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Hero;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Media;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Hero extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Media;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'hero';
	}

	public function get_title(): string {
		return esc_html__( 'Hero', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-header';
	}

	protected function media_prefixes(): array {
		return [ 'media' ];
	}

	protected function default_motion(): string {
		return 'none';
	}

	protected function motion_children(): string {
		return '.c-hero__content > *, .c-hero__media';
	}

	protected function is_dynamic_content(): bool {
		$mode = $this->raw_settings()['breadcrumb'] ?? 'auto';

		return 'auto' === ( $mode ?: 'auto' );
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_layout_controls();
		$this->register_style_controls();
		$this->register_theme_color_section();
		$this->register_motion_section();
	}

	private function register_content_controls(): void {
		// Breadcrumb y etiqueta de página.
		$this->start_controls_section( 'section_breadcrumb', [ 'label' => esc_html__( 'Breadcrumb', 'consis-core' ) ] );

		$this->add_control(
			'breadcrumb',
			[
				'label'   => esc_html__( 'Breadcrumb', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => [
					'auto'   => esc_html__( 'Automático (jerarquía de páginas)', 'consis-core' ),
					'manual' => esc_html__( 'Manual', 'consis-core' ),
					'none'   => esc_html__( 'Ocultar', 'consis-core' ),
				],
			]
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'text',
			[
				'label'   => esc_html__( 'Texto', 'consis-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Página', 'consis-core' ),
			]
		);
		$repeater->add_control(
			'link',
			[
				'label'       => esc_html__( 'Enlace (vacío en el último)', 'consis-core' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'breadcrumb_items',
			[
				'label'       => esc_html__( 'Elementos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ text }}}',
				'default'     => [
					[ 'text' => esc_html__( 'Inicio', 'consis-core' ), 'link' => [ 'url' => home_url( '/' ) ] ],
					[ 'text' => esc_html__( 'Página actual', 'consis-core' ) ],
				],
				'condition'   => [ 'breadcrumb' => 'manual' ],
			]
		);

		$this->add_control(
			'page_label',
			[
				'label'       => esc_html__( 'Etiqueta de página (arriba a la derecha)', 'consis-core' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => [ 'active' => true ],
				'placeholder' => 'Acsel Suite',
			]
		);

		$this->end_controls_section();

		// Contenido.
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Contenido', 'consis-core' ) ] );

		$this->add_control(
			'eyebrow',
			[
				'label'   => esc_html__( 'Etiqueta superior', 'consis-core' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->register_heading_content(
			'title',
			[
				'label'   => esc_html__( 'Título', 'consis-core' ),
				'default' => esc_html__( 'Configura sin código, integra sin reemplazar', 'consis-core' ),
				'tag'     => 'h1',
			]
		);

		$this->register_heading_content(
			'subtitle',
			[
				'label'   => esc_html__( 'Subtítulo', 'consis-core' ),
				'default' => '',
				'tag'     => 'p',
				'rows'    => 4,
			]
		);

		$this->register_button_content( 'btn1', [ 'label' => esc_html__( 'Botón principal', 'consis-core' ), 'text' => esc_html__( 'Solicitar demo', 'consis-core' ) ] );
		$this->register_button_content( 'btn2', [ 'label' => esc_html__( 'Botón secundario', 'consis-core' ), 'style' => 'light' ] );

		$this->add_control( 'mobile_btn_on_media', [ 'label' => esc_html__( 'Móvil: botón montado sobre el borde inferior del medio', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'separator' => 'before', 'description' => esc_html__( 'Solo con medio y sin "Medio sobresale": en móvil (hasta 767 px) el botón se centra sobre el borde inferior del medio (diseño de Servicios).', 'consis-core' ) ] );
		$this->add_responsive_control( 'crop_ratio', [ 'label' => esc_html__( 'Proporción del recorte del medio (ancho / alto)', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0.5, 'max' => 4, 'step' => 0.01, 'description' => esc_html__( 'Recorta el medio a esa proporción (p. ej. 1.5). Vacío = proporción propia de la imagen. No se usa con "Medio sobresale".', 'consis-core' ), 'selectors' => [ '{{WRAPPER}} .c-hero__media' => 'aspect-ratio: {{VALUE}}; overflow: hidden;', '{{WRAPPER}} .c-hero__media img' => 'width: 100%; height: 100%; object-fit: cover;' ], 'condition' => [ 'media_overlap!' => 'yes' ] ] );
		$this->add_responsive_control( 'subtitle_max', [ 'label' => esc_html__( 'Ancho máximo del subtítulo', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px', '%' ], 'range' => [ 'px' => [ 'min' => 200, 'max' => 1000 ] ], 'selectors' => [ '{{WRAPPER}} .c-hero__subtitle' => 'max-width: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'title_gap', [ 'label' => esc_html__( 'Espacio bajo el título', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 120 ] ], 'selectors' => [ '{{WRAPPER}} .c-hero__title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'subtitle_gap', [ 'label' => esc_html__( 'Espacio bajo el subtítulo', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 120 ] ], 'selectors' => [ '{{WRAPPER}} .c-hero__subtitle' => 'margin-bottom: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_responsive_control( 'top_gap', [ 'label' => esc_html__( 'Espacio bajo breadcrumb y etiqueta', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 0, 'max' => 200 ] ], 'selectors' => [ '{{WRAPPER}} .c-hero__top' => 'margin-bottom: {{SIZE}}{{UNIT}};' ] ] );
		$this->add_control( 'mobile_btn_first', [ 'label' => esc_html__( 'Móvil: botón antes del medio, centrado', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'description' => esc_html__( 'Solo con medio: en móvil el botón va justo bajo el párrafo (centrado y de ancho propio) y el medio queda debajo. Por defecto el medio va antes de los botones.', 'consis-core' ) ] );
		$this->add_control( 'mobile_label', [ 'label' => esc_html__( 'Móvil: mostrar la etiqueta de página', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'description' => esc_html__( 'Por defecto la etiqueta de página solo se ve en tablet y escritorio.', 'consis-core' ) ] );

		$this->end_controls_section();

		// Medio.
		$this->start_controls_section( 'section_media', [ 'label' => esc_html__( 'Medio (imagen, Lottie o video)', 'consis-core' ) ] );
		$this->register_media_content( 'media', [ 'priority' => true ] );
		$this->end_controls_section();
	}

	private function register_layout_controls(): void {
		$this->start_controls_section( 'section_layout', [ 'label' => esc_html__( 'Diseño', 'consis-core' ) ] );

		$this->add_control(
			'layout',
			[
				'label'   => esc_html__( 'Disposición', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'split',
				'options' => [
					'split'    => esc_html__( 'Texto a la izquierda, medio a la derecha', 'consis-core' ),
					'centered' => esc_html__( 'Centrado, medio debajo', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'reverse',
			[
				'label'     => esc_html__( 'Medio a la izquierda', 'consis-core' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => [ 'layout' => 'split' ],
			]
		);

		$this->add_control(
			'background',
			[
				'label'   => esc_html__( 'Fondo', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'dark',
				'options' => [
					'dark'  => esc_html__( 'Oscuro con brillo del tema', 'consis-core' ),
					'deep'  => esc_html__( 'Degradado del tema', 'consis-core' ),
					'light' => esc_html__( 'Claro con red de puntos', 'consis-core' ),
					'none'  => esc_html__( 'Sin fondo (usar el del contenedor)', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'media_overlap',
			[
				'label'        => esc_html__( 'Medio sobresale del hero', 'consis-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'description'  => esc_html__( 'El fondo oscuro termina a la altura elegida del medio y el resto queda sobre la sección siguiente (que debe llevar relleno superior suficiente). Pensado para la disposición centrada.', 'consis-core' ),
				'separator'    => 'before',
				'return_value' => 'yes',
			]
		);

		$this->add_responsive_control(
			'media_overlap_pct',
			[
				'label'      => esc_html__( 'Parte del medio fuera del hero (%)', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'range'      => [ '%' => [ 'min' => 0, 'max' => 100 ] ],
				'default'    => [ 'unit' => '%', 'size' => 50 ],
				'selectors'  => [ '{{WRAPPER}} .c-hero' => '--hero-overlap-pct: {{SIZE}};' ],
				'condition'  => [ 'media_overlap' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'media_frame',
			[
				'label'       => esc_html__( 'Proporción del medio (ancho / alto)', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0.5,
				'max'         => 8,
				'step'        => 0.01,
				'default'     => 3.04,
				'description' => esc_html__( 'Número, p. ej. 3.04 = 1200 × 395. Se usa para calcular cuánto sobresale el medio.', 'consis-core' ),
				'selectors'   => [ '{{WRAPPER}} .c-hero' => '--hero-media-ratio: {{VALUE}};' ],
				'condition'   => [ 'media_overlap' => 'yes' ],
			]
		);

		$this->add_control(
			'buttons_on_media',
			[
				'label'        => esc_html__( 'Botones sobre el borde inferior del medio', 'consis-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'description'  => esc_html__( 'Los botones se centran montados sobre el borde inferior del medio (la mitad dentro y la mitad fuera). Requiere "Medio sobresale del hero".', 'consis-core' ),
				'return_value' => 'yes',
				'condition'    => [ 'media_overlap' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'align',
			[
				'label'     => esc_html__( 'Alineación del texto', 'consis-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'selectors'            => [ '{{WRAPPER}} .c-hero' => '{{VALUE}}' ],
				'selectors_dictionary' => [
					'left'   => '--hero-align: left; --hero-justify: flex-start;',
					'center' => '--hero-align: center; --hero-justify: center;',
					'right'  => '--hero-align: right; --hero-justify: flex-end;',
				],
			]
		);

		$this->add_responsive_control(
			'min_height',
			[
				'label'      => esc_html__( 'Altura mínima', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'vh', 'svh', 'custom' ],
				'range'      => [
					'px'  => [ 'min' => 200, 'max' => 1400 ],
					'vh'  => [ 'min' => 20, 'max' => 100 ],
					'svh' => [ 'min' => 20, 'max' => 100 ],
				],
				'selectors'  => [ '{{WRAPPER}} .c-hero' => 'min-height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'content_width',
			[
				'label'      => esc_html__( 'Ancho del contenedor', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'custom' ],
				'range'      => [ 'px' => [ 'min' => 600, 'max' => 1920 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-hero__inner' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'content_max_width',
			[
				'label'      => esc_html__( 'Ancho máximo del texto', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'custom' ],
				'range'      => [ 'px' => [ 'min' => 400, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-hero__content' => 'max-width: {{SIZE}}{{UNIT}};' ],
				'condition'  => [ 'layout' => 'centered' ],
			]
		);

		$this->add_responsive_control(
			'text_column',
			[
				'label'      => esc_html__( 'Ancho de la columna de texto', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'range'      => [ '%' => [ 'min' => 30, 'max' => 80 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-hero' => '--hero-text-col: {{SIZE}}%;' ],
				'condition'  => [ 'layout' => 'split' ],
			]
		);

		$this->add_responsive_control(
			'valign',
			[
				'label'     => esc_html__( 'Alineación vertical', 'consis-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'start'  => [ 'title' => esc_html__( 'Arriba', 'consis-core' ), 'icon' => 'eicon-v-align-top' ],
					'center' => [ 'title' => esc_html__( 'Centro', 'consis-core' ), 'icon' => 'eicon-v-align-middle' ],
					'end'    => [ 'title' => esc_html__( 'Abajo', 'consis-core' ), 'icon' => 'eicon-v-align-bottom' ],
				],
				'selectors' => [ '{{WRAPPER}} .c-hero__grid' => 'align-items: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'      => esc_html__( 'Separación texto / medio', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem', 'custom' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-hero__grid' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'padding',
			[
				'label'      => esc_html__( 'Relleno', 'consis-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'rem', 'vh', 'custom' ],
				'selectors'  => [ '{{WRAPPER}} .c-hero__inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	private function register_style_controls(): void {
		$this->start_controls_section(
			'section_style_text',
			[
				'label' => esc_html__( 'Textos', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control( 'breadcrumb_style_heading', [ 'label' => esc_html__( 'Breadcrumb y etiqueta', 'consis-core' ), 'type' => Controls_Manager::HEADING ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'breadcrumb_typography',
				'selector' => '{{WRAPPER}} .c-hero__breadcrumb',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'label_typography',
				'label'    => esc_html__( 'Tipografía de la etiqueta de página', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-hero__label',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		$this->add_control(
			'breadcrumb_color',
			[
				'label'     => esc_html__( 'Color', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-hero__top' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control( 'eyebrow_style_heading', [ 'label' => esc_html__( 'Etiqueta superior', 'consis-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'eyebrow_typography',
				'selector' => '{{WRAPPER}} .c-hero__eyebrow',
				'global'   => [ 'default' => 'globals/typography?id=eyebrow' ],
			]
		);

		$this->add_control(
			'eyebrow_color',
			[
				'label'     => esc_html__( 'Color', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-hero__eyebrow' => 'color: {{VALUE}};' ],
			]
		);

		$this->register_heading_style( 'title', '{{WRAPPER}} .c-hero__title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'typography' => 'h1' ] );
		$this->register_heading_style( 'subtitle', '{{WRAPPER}} .c-hero__subtitle', [ 'label' => esc_html__( 'Subtítulo', 'consis-core' ), 'typography' => 'text' ] );

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_buttons',
			[
				'label' => esc_html__( 'Botones', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->register_button_style( 'btn1', '{{WRAPPER}} .c-hero__btn--1', [ 'label' => esc_html__( 'Botón principal', 'consis-core' ) ] );
		$this->register_button_style( 'btn2', '{{WRAPPER}} .c-hero__btn--2', [ 'label' => esc_html__( 'Botón secundario', 'consis-core' ) ] );

		$this->add_responsive_control(
			'buttons_gap',
			[
				'label'      => esc_html__( 'Separación entre botones', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'separator'  => 'before',
				'selectors'  => [ '{{WRAPPER}} .c-hero__buttons' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_media',
			[
				'label' => esc_html__( 'Medio', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);
		$this->register_media_style( 'media', '{{WRAPPER}} .c-hero__media' );

		$this->add_responsive_control(
			'media_position',
			[
				'label'       => esc_html__( 'Encuadre del recorte', 'consis-core' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'center 3%',
				'description' => esc_html__( 'object-position de la imagen cuando se recorta (ej. "center top", "50% 10%"). Vacío = centrado.', 'consis-core' ),
				'selectors'   => [ '{{WRAPPER}} .c-hero__media img, {{WRAPPER}} .c-hero__media video' => 'object-position: {{VALUE}};' ],
				'condition'   => [ 'media_type!' => 'none' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => 'media_border',
				'selector'  => '{{WRAPPER}} .c-hero__media',
				'condition' => [ 'media_type!' => 'none' ],
			]
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_background',
			[
				'label' => esc_html__( 'Fondo', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'bg_color',
			[
				'label'       => esc_html__( 'Color de fondo', 'consis-core' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Sustituye el color base del fondo elegido (el brillo se mantiene).', 'consis-core' ),
				'selectors'   => [ '{{WRAPPER}} .c-hero' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'text_color',
			[
				'label'     => esc_html__( 'Color de texto general', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-hero' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		return [ 'crumbs' => $this->crumbs( $settings ) ];
	}

	/**
	 * Elementos del breadcrumb: [texto, url|null].
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<int, array{0: string, 1: ?string}>
	 */
	private function crumbs( array $settings ): array {
		$mode = (string) ( $settings['breadcrumb'] ?? 'auto' );

		if ( 'none' === $mode ) {
			return [];
		}

		if ( 'manual' === $mode ) {
			$items = [];
			foreach ( (array) ( $settings['breadcrumb_items'] ?? [] ) as $item ) {
				$text = trim( (string) ( $item['text'] ?? '' ) );
				if ( '' !== $text ) {
					$url     = (string) ( $item['link']['url'] ?? '' );
					$items[] = [ $text, '' !== $url ? $url : null ];
				}
			}
			return $items;
		}

		$items   = [ [ __( 'Inicio', 'consis-core' ), home_url( '/' ) ] ];
		$post_id = (int) get_queried_object_id();
		if ( ! $post_id ) {
			$post_id = (int) get_the_ID();
		}

		if ( $post_id && (int) get_option( 'page_on_front' ) !== $post_id ) {
			foreach ( array_reverse( get_post_ancestors( $post_id ) ) as $ancestor ) {
				$items[] = [ get_the_title( $ancestor ), (string) get_permalink( $ancestor ) ];
			}
			$items[] = [ get_the_title( $post_id ), null ];
		}

		return $items;
	}
}
