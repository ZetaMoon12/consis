<?php
/**
 * Widget Puzzle de módulos: una pieza principal (columna izquierda, dos filas)
 * y hasta cuatro piezas en rejilla 2×2, unidas por "pestañas" circulares.
 * Cada pieza lleva logo, texto, enlace y color de borde propio.
 *
 * La posición de las pestañas es fija según el orden: principal → 1 (derecha),
 * 1 → 2 (derecha), 1 → 3 (abajo), 2 → 4 (abajo), 3 → principal (izquierda) y
 * 3 → 4 (derecha), como en el diseño del ecosistema Acsel.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Module_Puzzle;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Module_Puzzle extends Widget_Base {

	use Has_Heading;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'module-puzzle';
	}

	public function get_title(): string {
		return esc_html__( 'Puzzle de módulos', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-justified';
	}

	protected function motion_children(): string {
		return '.c-puzzle__piece';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_main', [ 'label' => esc_html__( 'Pieza principal', 'consis-core' ) ] );
		$this->register_heading_content( 'title', [ 'default' => '', 'tag' => 'h3' ] );
		$this->add_control( 'main_logo', [ 'label' => esc_html__( 'Logo', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$this->add_control( 'main_name', [ 'label' => esc_html__( 'Nombre (si no hay logo)', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Core' ] );
		$this->add_control( 'main_text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );
		$this->add_control( 'main_link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL ] );
		$this->add_control( 'main_c1', [ 'label' => esc_html__( 'Color superior', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#5aa7f5', 'selectors' => [ '{{WRAPPER}} .c-puzzle' => '--pz-main-1: {{VALUE}};' ] ] );
		$this->add_control( 'main_c2', [ 'label' => esc_html__( 'Color inferior', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#1c3a8a', 'selectors' => [ '{{WRAPPER}} .c-puzzle' => '--pz-main-2: {{VALUE}};' ] ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_pieces', [ 'label' => esc_html__( 'Piezas', 'consis-core' ) ] );
		$repeater = new Repeater();
		$repeater->add_control( 'logo', [ 'label' => esc_html__( 'Logo', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$repeater->add_control( 'name', [ 'label' => esc_html__( 'Nombre', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Módulo' ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2 ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL ] );
		$repeater->add_control( 'color', [ 'label' => esc_html__( 'Color del borde', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#335dcb' ] );
		$this->add_control(
			'pieces',
			[
				'label'       => esc_html__( 'Piezas (máximo 4)', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ name }}}',
				'max_items'   => 4,
				'default'     => [ [ 'name' => 'Módulo 1' ], [ 'name' => 'Módulo 2' ], [ 'name' => 'Módulo 3' ], [ 'name' => 'Módulo 4' ] ],
			]
		);
		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1200 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-puzzle' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-puzzle__title', [ 'typography' => 'h6' ] );
		$this->end_controls_section();

		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$pieces = [];
		foreach ( array_slice( (array) ( $settings['pieces'] ?? [] ), 0, 4 ) as $p ) {
			$pieces[] = [
				'_id'   => (string) ( $p['_id'] ?? '' ),
				'logo'  => (int) ( $p['logo']['id'] ?? 0 ),
				'name'  => (string) ( $p['name'] ?? '' ),
				'text'  => (string) ( $p['text'] ?? '' ),
				'url'   => (string) ( $p['link']['url'] ?? '' ),
				'color' => sanitize_hex_color( (string) ( $p['color'] ?? '' ) ) ?: '#335dcb',
			];
		}

		return [
			'main'   => [
				'logo' => (int) ( $settings['main_logo']['id'] ?? 0 ),
				'name' => (string) ( $settings['main_name'] ?? '' ),
				'text' => (string) ( $settings['main_text'] ?? '' ),
				'url'  => (string) ( $settings['main_link']['url'] ?? '' ),
			],
			'pieces' => $pieces,
		];
	}
}
