<?php
/**
 * Widget FAQ: acordeón accesible (button + aria-expanded), primera
 * pregunta abierta opcional, ítem activo con el degradado del tema y
 * JSON-LD FAQPage opcional.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Faq;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Card_Style;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Faq extends Widget_Base {

	use Has_Heading;
	use Has_Card_Style;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'faq';
	}

	public function get_title(): string {
		return esc_html__( 'FAQ (acordeón)', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-accordion';
	}

	protected function motion_children(): string {
		return '.c-faq__item';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Preguntas', 'consis-core' ) ] );

		$this->register_heading_content(
			'title',
			[
				'label'   => esc_html__( 'Título (opcional)', 'consis-core' ),
				'default' => esc_html__( 'Preguntas frecuentes', 'consis-core' ),
			]
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'question',
			[
				'label'       => esc_html__( 'Pregunta', 'consis-core' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => esc_html__( '¿Pregunta?', 'consis-core' ),
			]
		);
		$repeater->add_control(
			'answer',
			[
				'label'   => esc_html__( 'Respuesta', 'consis-core' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => esc_html__( 'Respuesta.', 'consis-core' ),
			]
		);

		$this->add_control(
			'items',
			[
				'label'       => esc_html__( 'Preguntas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ question }}}',
				'default'     => [
					[ 'question' => esc_html__( '¿Primera pregunta?', 'consis-core' ), 'answer' => esc_html__( 'Respuesta a la primera pregunta.', 'consis-core' ) ],
					[ 'question' => esc_html__( '¿Segunda pregunta?', 'consis-core' ), 'answer' => esc_html__( 'Respuesta a la segunda pregunta.', 'consis-core' ) ],
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_behavior', [ 'label' => esc_html__( 'Comportamiento', 'consis-core' ) ] );

		$this->add_control(
			'first_open',
			[
				'label'   => esc_html__( 'Primera pregunta abierta', 'consis-core' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'open_all',
			[
				'label'       => esc_html__( 'Todas abiertas al cargar', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'Abre todas las preguntas (desactiva "Solo una abierta a la vez" para que sigan abiertas).', 'consis-core' ),
			]
		);

		$this->add_control(
			'single',
			[
				'label'       => esc_html__( 'Solo una abierta a la vez', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
			]
		);

		$this->add_control(
			'schema',
			[
				'label'       => esc_html__( 'Datos estructurados FAQPage (SEO)', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'Usa solo un FAQ con esta opción por página.', 'consis-core' ),
			]
		);

		$this->add_control(
			'variant',
			[
				'label'   => esc_html__( 'Variante', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'dark',
				'options' => [
					'dark'  => esc_html__( 'Oscura (sobre fondo negro)', 'consis-core' ),
					'light' => esc_html__( 'Clara (sobre fondo blanco)', 'consis-core' ),
				],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'custom' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1600 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-faq' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'      => esc_html__( 'Separación entre preguntas', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 48 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-faq__list' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// Estilo.
		$this->start_controls_section(
			'section_style_title',
			[
				'label' => esc_html__( 'Título', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-faq__title', [ 'typography' => 'h2', 'align' => true ] );
		$this->add_responsive_control(
			'title_gap',
			[
				'label'      => esc_html__( 'Espacio bajo el título', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-faq__title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_items',
			[
				'label' => esc_html__( 'Preguntas', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'question_typography',
				'label'    => esc_html__( 'Tipografía de la pregunta', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-faq__question',
				'global'   => [ 'default' => 'globals/typography?id=secondary' ],
			]
		);

		$this->add_control(
			'question_color',
			[
				'label'     => esc_html__( 'Color de la pregunta', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-faq' => '--faq-q-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'answer_typography',
				'label'    => esc_html__( 'Tipografía de la respuesta', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-faq__answer',
				'global'   => [ 'default' => 'globals/typography?id=text' ],
			]
		);

		$this->add_control(
			'answer_color',
			[
				'label'     => esc_html__( 'Color de la respuesta', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-faq__answer' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label'     => esc_html__( 'Color del icono +/×', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-faq__icon' => 'color: {{VALUE}};' ],
			]
		);

		$this->register_card_style( 'item', '{{WRAPPER}} .c-faq__item', [ 'label' => esc_html__( 'Pregunta cerrada', 'consis-core' ), 'padding' => false ] );

		$this->add_responsive_control(
			'item_padding',
			[
				'label'      => esc_html__( 'Relleno de cada pregunta', 'consis-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'rem', 'custom' ],
				'selectors'  => [ '{{WRAPPER}} .c-faq' => '--faq-pad-y: {{TOP}}{{UNIT}}; --faq-pad-x: {{RIGHT}}{{UNIT}};' ],
				'allowed_dimensions' => [ 'top', 'right' ],
				'description' => esc_html__( 'Vertical y horizontal.', 'consis-core' ),
			]
		);

		$this->add_control(
			'active_heading',
			[
				'label'     => esc_html__( 'Pregunta abierta', 'consis-core' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'           => 'active_bg',
				'types'          => [ 'classic', 'gradient' ],
				'exclude'        => [ 'image' ],
				'selector'       => '{{WRAPPER}} .c-faq__item.is-open',
				'fields_options' => [
					'background' => [ 'description' => esc_html__( 'Vacío: degradado del tema de color.', 'consis-core' ) ],
				],
			]
		);

		$this->add_control(
			'active_text_color',
			[
				'label'     => esc_html__( 'Color del texto', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-faq__item.is-open, {{WRAPPER}} .c-faq__item.is-open .c-faq__answer' => '--faq-q-color: {{VALUE}}; color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$schema = '';

		if ( 'yes' === ( $settings['schema'] ?? '' ) ) {
			$entities = [];
			foreach ( (array) ( $settings['items'] ?? [] ) as $item ) {
				$q = trim( wp_strip_all_tags( (string) ( $item['question'] ?? '' ) ) );
				$a = trim( wp_strip_all_tags( (string) ( $item['answer'] ?? '' ) ) );
				if ( '' !== $q && '' !== $a ) {
					$entities[] = [
						'@type'          => 'Question',
						'name'           => $q,
						'acceptedAnswer' => [
							'@type' => 'Answer',
							'text'  => $a,
						],
					];
				}
			}

			if ( $entities ) {
				$schema = (string) wp_json_encode(
					[
						'@context'   => 'https://schema.org',
						'@type'      => 'FAQPage',
						'mainEntity' => $entities,
					],
					JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
				);
			}
		}

		return [ 'schema' => $schema ];
	}
}
