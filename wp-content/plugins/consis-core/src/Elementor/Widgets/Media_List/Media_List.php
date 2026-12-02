<?php
/**
 * Widget Imagen con lista: filas de imagen + título + lista de viñetas, con
 * la imagen alternando de lado (p. ej. "Capacidad universal de ramos").
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Media_List;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Media_List extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'media-list';
	}

	public function get_title(): string {
		return esc_html__( 'Imagen con lista', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-image-before-after';
	}

	protected function motion_children(): string {
		return '.c-mlist__row';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'align' => 'left' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_rows', [ 'label' => esc_html__( 'Filas', 'consis-core' ) ] );
		$repeater = new Repeater();
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'type' => Controls_Manager::MEDIA ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Título' ] );
		$repeater->add_responsive_control( 'title_size', [ 'label' => esc_html__( 'Tamaño del título (px, opcional)', 'consis-core' ), 'type' => Controls_Manager::SLIDER, 'size_units' => [ 'px' ], 'range' => [ 'px' => [ 'min' => 14, 'max' => 80 ] ], 'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .c-mlist__title' => 'font-size: {{SIZE}}{{UNIT}};' ] ] );
		$repeater->add_control( 'items', [ 'label' => esc_html__( 'Lista (una línea por elemento)', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 6 ] );
		$this->add_control(
			'rows',
			[
				'label'       => esc_html__( 'Filas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [ [ 'title' => 'Fila 1', 'items' => "Elemento\nElemento" ] ],
			]
		);
		$this->add_control( 'start', [ 'label' => esc_html__( 'Primera imagen', 'consis-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'right', 'options' => [ 'right' => esc_html__( 'A la derecha', 'consis-core' ), 'left' => esc_html__( 'A la izquierda', 'consis-core' ) ] ] );
		$this->add_control( 'layout', [ 'label' => esc_html__( 'Diseño', 'consis-core' ), 'type' => Controls_Manager::SELECT, 'default' => 'default', 'options' => [ 'default' => esc_html__( 'Por defecto', 'consis-core' ), 'wide' => esc_html__( 'Foto apaisada y viñetas con check (diseño de Soluciones)', 'consis-core' ) ], 'description' => esc_html__( 'Foto de proporción 2,7:1 con borde azul y esquinas muy redondeadas, viñetas con check y filas muy separadas.', 'consis-core' ) ] );
		$this->add_control( 'note', [ 'label' => esc_html__( 'Nota final', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2 ] );
		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-mlist' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h6' ] );
		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$rows = [];
		foreach ( (array) ( $settings['rows'] ?? [] ) as $r ) {
			$rows[] = [
				'_id'   => (string) ( $r['_id'] ?? '' ),
				'image' => (int) ( $r['image']['id'] ?? 0 ),
				'title' => (string) ( $r['title'] ?? '' ),
				'items' => array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) ( $r['items'] ?? '' ) ) ?: [] ) ) ),
			];
		}

		return [ 'rows' => $rows ];
	}
}
