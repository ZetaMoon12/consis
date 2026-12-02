<?php
/**
 * Widget CTA final: título, texto opcional y botón sobre fondo oscuro con
 * el brillo del tema (o degradado / claro).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Cta;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Card_Style;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

final class Cta extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Card_Style;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'cta';
	}

	public function get_title(): string {
		return esc_html__( 'CTA final', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-call-to-action';
	}

	protected function motion_children(): string {
		return '.c-cta__box > *';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Contenido', 'consis-core' ) ] );

		$this->register_heading_content(
			'title',
			[
				'default' => esc_html__( '¿Listo para modernizar tu core sin reemplazarlo?', 'consis-core' ),
				'tag'     => 'h2',
			]
		);

		$this->register_heading_content(
			'text',
			[
				'label' => esc_html__( 'Texto', 'consis-core' ),
				'tag'   => 'p',
				'rows'  => 3,
			]
		);

		$this->register_button_content( 'btn', [ 'text' => esc_html__( 'Agenda una consultoría', 'consis-core' ) ] );
		$this->register_button_content( 'btn2', [ 'label' => esc_html__( 'Segundo botón (opcional)', 'consis-core' ), 'style' => 'light' ] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => esc_html__( 'Diseño', 'consis-core' ) ] );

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
					'none'  => esc_html__( 'Sin fondo', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'boxed',
			[
				'label'       => esc_html__( 'Como tarjeta', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'El fondo se aplica a una caja redondeada dentro del contenedor, en lugar de a toda la franja.', 'consis-core' ),
			]
		);

		$this->add_responsive_control(
			'align',
			[
				'label'     => esc_html__( 'Alineación', 'consis-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'default'   => 'center',
				'selectors' => [ '{{WRAPPER}} .c-cta' => '{{VALUE}}' ],
				'selectors_dictionary' => [
					'left'   => '--cta-align: left; --cta-justify: flex-start;',
					'center' => '--cta-align: center; --cta-justify: center;',
					'right'  => '--cta-align: right; --cta-justify: flex-end;',
				],
			]
		);

		$this->add_responsive_control(
			'min_height',
			[
				'label'      => esc_html__( 'Altura mínima', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'vh', 'custom' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 900 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-cta__box' => 'min-height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'padding',
			[
				'label'      => esc_html__( 'Relleno', 'consis-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'rem', 'custom' ],
				'selectors'  => [ '{{WRAPPER}} .c-cta__box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			[
				'label' => esc_html__( 'Estilo', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->register_heading_style( 'title', '{{WRAPPER}} .c-cta__title', [ 'typography' => 'h2' ] );
		$this->register_heading_style( 'text', '{{WRAPPER}} .c-cta__text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'typography' => 'lead' ] );
		$this->register_button_style( 'btn', '{{WRAPPER}} .c-cta__btn:not(.c-cta__btn--2)' );
		$this->register_button_style( 'btn2', '{{WRAPPER}} .c-cta__btn--2', [ 'label' => esc_html__( 'Segundo botón', 'consis-core' ) ] );
		$this->register_card_style( 'box', '{{WRAPPER}} .c-cta__box', [ 'label' => esc_html__( 'Caja', 'consis-core' ), 'hover' => false, 'padding' => false ] );

		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
