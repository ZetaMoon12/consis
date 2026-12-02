<?php
/**
 * Widget Texto destacado: título y texto enriquecido ("Por qué modernizar…",
 * "Problema").
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Text_Block;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Media;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

final class Text_Block extends Widget_Base {

	use Has_Heading;
	use Has_Media;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'text-block';
	}

	public function get_title(): string {
		return esc_html__( 'Texto destacado', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-text';
	}

	protected function media_prefixes(): array {
		return [ 'media' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Contenido', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'default' => esc_html__( 'Título del bloque', 'consis-core' ) ] );

		$this->add_control(
			'text',
			[
				'label'   => esc_html__( 'Texto', 'consis-core' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '<p>' . esc_html__( 'Texto del bloque.', 'consis-core' ) . '</p>',
			]
		);

		$this->add_responsive_control(
			'align',
			[
				'label'     => esc_html__( 'Alineación', 'consis-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'selectors' => [ '{{WRAPPER}} .c-text-block' => 'text-align: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'ch' ],
				'range'      => [ 'px' => [ 'min' => 280, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-text-block' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'title_gap',
			[
				'label'      => esc_html__( 'Espacio bajo el título', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-text-block__title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'center_block',
			[
				'label'     => esc_html__( 'Centrar el bloque', 'consis-core' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'selectors' => [ '{{WRAPPER}} .c-text-block' => 'margin-inline: auto;' ],
			]
		);

		$this->add_control(
			'subheads_style',
			[
				'label'        => esc_html__( 'Subtítulos (h3) del texto en negrita 20 px', 'consis-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'description'  => esc_html__( 'Los h3 dentro del texto se ven como subtítulo en negrita del tamaño del texto, separados ~40 px del bloque anterior (en vez de títulos grandes).', 'consis-core' ),
				'return_value' => 'yes',
			]
		);

		$this->end_controls_section();

		// Ilustración opcional junto al texto (p. ej. flechas giratorias de Acsel Factory).
		$this->start_controls_section( 'section_media', [ 'label' => esc_html__( 'Ilustración (opcional)', 'consis-core' ) ] );
		$this->register_media_content( 'media', [ 'default_type' => 'none', 'label' => esc_html__( 'Ilustración junto al texto', 'consis-core' ) ] );
		$this->add_control(
			'media_side',
			[
				'label'     => esc_html__( 'Posición', 'consis-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'end',
				'options'   => [
					'end'   => esc_html__( 'A la derecha del texto', 'consis-core' ),
					'start' => esc_html__( 'A la izquierda del texto', 'consis-core' ),
				],
				'condition' => [ 'media_type!' => 'none' ],
			]
		);
		$this->add_responsive_control(
			'media_col',
			[
				'label'      => esc_html__( 'Ancho de la columna del medio', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 120, 'max' => 600 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-text-block' => '--tb-media: {{SIZE}}{{UNIT}};' ],
				'condition'  => [ 'media_type!' => 'none' ],
			]
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Textos', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->register_heading_style( 'title', '{{WRAPPER}} .c-text-block__title', [ 'typography' => 'h3', 'align' => true ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'text_typography',
				'label'    => esc_html__( 'Texto', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-text-block__text',
				'global'   => [ 'default' => 'globals/typography?id=text' ],
			]
		);

		$this->add_control(
			'text_color',
			[
				'label'     => esc_html__( 'Color del texto', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-text-block__text' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style_media', [ 'label' => esc_html__( 'Ilustración', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => [ 'media_type!' => 'none' ] ] );
		$this->register_media_style( 'media', '{{WRAPPER}} .c-text-block__media' );
		$this->end_controls_section();

		$this->register_motion_section();
	}
}
