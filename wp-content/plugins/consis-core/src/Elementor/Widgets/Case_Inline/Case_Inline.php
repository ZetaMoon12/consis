<?php
/**
 * Widget Caso de éxito embebido: título, logo, cliente, etiquetas, texto,
 * resultados y enlace. Texto libre por ahora; preparado para leer un caso del
 * CPT consis_case (Fase 8).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Case_Inline;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

final class Case_Inline extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	public const CPT = 'consis_case';

	protected function slug(): string {
		return 'case-inline';
	}

	public function get_title(): string {
		return esc_html__( 'Caso de éxito embebido', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-testimonial';
	}

	protected function is_dynamic_content(): bool {
		return 'post' === ( $this->raw_settings()['source'] ?? 'manual' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Caso', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'default' => esc_html__( 'Caso de éxito', 'consis-core' ) ] );

		$this->add_control(
			'source',
			[
				'label'       => esc_html__( 'Origen', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'manual',
				'options'     => [
					'manual' => esc_html__( 'Texto libre', 'consis-core' ),
					'post'   => esc_html__( 'Caso del CPT', 'consis-core' ),
				],
				'description' => post_type_exists( self::CPT ) ? '' : esc_html__( 'El tipo de contenido Casos de éxito llega en la Fase 8.', 'consis-core' ),
			]
		);

		$this->add_control( 'post_id', [ 'label' => esc_html__( 'ID del caso', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'condition' => [ 'source' => 'post' ] ] );

		$this->add_control( 'logo', [ 'label' => esc_html__( 'Logo del cliente', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ], 'condition' => [ 'source' => 'manual' ] ] );
		$this->add_control( 'client', [ 'label' => esc_html__( 'Cliente', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'condition' => [ 'source' => 'manual' ] ] );
		$this->add_control( 'tags', [ 'label' => esc_html__( 'Etiquetas (separadas por coma)', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'condition' => [ 'source' => 'manual' ] ] );
		$this->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 5, 'condition' => [ 'source' => 'manual' ] ] );
		$this->add_control( 'results', [ 'label' => esc_html__( 'Resultados (uno por línea)', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 4, 'condition' => [ 'source' => 'manual' ] ] );

		$this->register_button_content( 'btn', [ 'text' => '', 'style' => 'light' ] );

		$this->add_control(
			'variant',
			[
				'label'     => esc_html__( 'Estilo', 'consis-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'plain',
				'options'   => [
					'plain' => esc_html__( 'Texto centrado', 'consis-core' ),
					'card'  => esc_html__( 'Tarjeta con logo', 'consis-core' ),
				],
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-case-inline' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-case-inline__title', [ 'typography' => 'h3', 'align' => true ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'text_typography', 'label' => esc_html__( 'Texto', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-case-inline__text, {{WRAPPER}} .c-case-inline__results', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );
		$this->add_control( 'card_bg', [ 'label' => esc_html__( 'Fondo de la tarjeta', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-case-inline--card .c-case-inline__card' => 'background: {{VALUE}};' ] ] );
		$this->register_button_style( 'btn', '{{WRAPPER}} .c-case-inline__btn' );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$case = [
			'logo'    => (int) ( $settings['logo']['id'] ?? 0 ),
			'client'  => (string) ( $settings['client'] ?? '' ),
			'tags'    => array_filter( array_map( 'trim', explode( ',', (string) ( $settings['tags'] ?? '' ) ) ) ),
			'text'    => (string) ( $settings['text'] ?? '' ),
			'results' => array_filter( array_map( 'trim', explode( "\n", (string) ( $settings['results'] ?? '' ) ) ) ),
		];

		$post_id = (int) ( $settings['post_id'] ?? 0 );
		if ( 'post' === ( $settings['source'] ?? 'manual' ) && $post_id && self::CPT === get_post_type( $post_id ) ) {
			$case = [
				'logo'    => (int) get_post_thumbnail_id( $post_id ),
				'client'  => get_the_title( $post_id ),
				'tags'    => wp_get_post_terms( $post_id, [ 'consis_country', 'consis_line' ], [ 'fields' => 'names' ] ) ?: [],
				'text'    => get_the_excerpt( $post_id ),
				'results' => [],
			];
		}

		return [ 'case' => $case ];
	}
}
