<?php
/**
 * Widget Galería en carrusel: fotos con radios redondeados, N visibles dentro
 * del contenedor y la siguiente cortada por el borde de la ventana (sangrado).
 * Sin flechas ni avance automático: se arrastra, con teclado o con scroll.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Photo_Carousel;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Photo_Carousel extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'photo-carousel';
	}

	public function get_title(): string {
		return esc_html__( 'Galería en carrusel', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-media-carousel';
	}

	protected function motion_children(): string {
		return '.c-pcar__slide';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content();
		$this->end_controls_section();

		$this->start_controls_section( 'section_photos', [ 'label' => esc_html__( 'Fotos', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'type' => Controls_Manager::MEDIA ] );
		$repeater->add_control( 'alt', [ 'label' => esc_html__( 'Texto alternativo', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'description' => esc_html__( 'Vacío: usa el de Medios.', 'consis-core' ) ] );

		$this->add_control(
			'photos',
			[
				'label'       => esc_html__( 'Fotos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ alt || "Foto" }}}',
				'default'     => [ [], [], [], [] ],
			]
		);

		$this->add_responsive_control(
			'per_view',
			[
				'label'          => esc_html__( 'Fotos completas visibles', 'consis-core' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 3,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'selectors'      => [ '{{WRAPPER}} .c-pcar' => '--pc-n: {{VALUE}};' ],
				'description'    => esc_html__( 'Ancho de cada foto = (ancho del contenedor − separaciones) / este número; la siguiente asoma por el borde derecho de la ventana.', 'consis-core' ),
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'          => esc_html__( 'Separación', 'consis-core' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => [ 'px' ],
				'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'default'        => [ 'unit' => 'px', 'size' => 30 ],
				'tablet_default' => [ 'unit' => 'px', 'size' => 20 ],
				'mobile_default' => [ 'unit' => 'px', 'size' => 14 ],
				'selectors'      => [ '{{WRAPPER}} .c-pcar' => '--pc-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'aspect',
			[
				'label'     => esc_html__( 'Proporción (ancho / alto)', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0.5,
				'max'       => 3,
				'step'      => 0.01,
				'default'   => 1.165,
				'selectors' => [ '{{WRAPPER}} .c-pcar' => '--pc-ratio: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'radius',
			[
				'label'      => esc_html__( 'Radio', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 24 ],
				'selectors'  => [ '{{WRAPPER}} .c-pcar__img' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'bleed',
			[
				'label'       => esc_html__( 'Sangrar hasta el borde derecho', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'La tira sigue hasta el borde de la ventana (la última foto sale cortada). Desactivado: se queda en el contenedor.', 'consis-core' ),
			]
		);

		$this->end_controls_section();

		$this->register_section_style();
		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$photos = [];
		foreach ( (array) ( $settings['photos'] ?? [] ) as $p ) {
			$id = (int) ( $p['image']['id'] ?? 0 );
			if ( $id ) {
				$photos[] = [
					'_id' => (string) ( $p['_id'] ?? '' ),
					'id'  => $id,
					'alt' => trim( (string) ( $p['alt'] ?? '' ) ),
				];
			}
		}

		return [ 'photos' => $photos ];
	}
}
