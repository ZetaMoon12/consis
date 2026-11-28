<?php
/**
 * Widget Tarjeta destacada: tarjeta oscura con luz del color del tema, una
 * imagen a un lado (con animación opcional: giro 3D o flotación) y título +
 * texto enriquecido al otro. Pensada para mensajes clave como "Lo que
 * realmente cuesta un core".
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Spotlight;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

final class Spotlight extends Widget_Base {

	use Has_Heading;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'spotlight';
	}

	public function get_title(): string {
		return esc_html__( 'Tarjeta destacada', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-image-box';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Contenido', 'consis-core' ) ] );
		$this->register_heading_content( 'title', [ 'default' => 'Título', 'tag' => 'h2' ] );
		$this->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::WYSIWYG ] );
		$this->add_control( 'image', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'type' => Controls_Manager::MEDIA ] );
		$this->add_control(
			'image_motion',
			[
				'label'   => esc_html__( 'Animación de la imagen', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => [
					'none'  => esc_html__( 'Ninguna', 'consis-core' ),
					'spin'  => esc_html__( 'Giro 3D (moneda)', 'consis-core' ),
					'float' => esc_html__( 'Flotación', 'consis-core' ),
				],
			]
		);
		$this->add_control(
			'image_side',
			[
				'label'   => esc_html__( 'Lado de la imagen', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'left',
				'options' => [
					'left'  => esc_html__( 'Izquierda', 'consis-core' ),
					'right' => esc_html__( 'Derecha', 'consis-core' ),
				],
			]
		);
		$this->add_responsive_control(
			'image_width',
			[
				'label'      => esc_html__( 'Ancho de la imagen', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 60, 'max' => 500 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 200 ],
				'selectors'  => [ '{{WRAPPER}} .c-spot' => '--spot-img: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-spot' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-spot__title', [ 'typography' => 'h4' ] );
		$this->add_control( 'card_bg', [ 'label' => esc_html__( 'Fondo de la tarjeta', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-spot' => 'background-color: {{VALUE}};' ] ] );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		return [
			'image'  => (int) ( $settings['image']['id'] ?? 0 ),
			'motion' => in_array( $settings['image_motion'] ?? '', [ 'spin', 'float' ], true ) ? $settings['image_motion'] : 'none',
			'side'   => 'right' === ( $settings['image_side'] ?? 'left' ) ? 'right' : 'left',
		];
	}
}
