<?php
/**
 * Widget Capas apiladas: imágenes isométricas (losas del ecosistema Acsel u
 * otras) que se apilan con una animación de caída escalonada al entrar en
 * pantalla. Cada capa puede enlazar a su página.
 *
 * Todas las imágenes deben tener el mismo tamaño; el paso vertical entre capas
 * se expresa en % del ancho del widget.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Stacked_Layers;

use Consis\Core\Elementor\Base\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Stacked_Layers extends Widget_Base {

	protected function slug(): string {
		return 'stacked-layers';
	}

	public function get_title(): string {
		return esc_html__( 'Capas apiladas', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-layout-settings';
	}

	protected function needs_own_script( array $settings, bool $editor ): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_layers', [ 'label' => esc_html__( 'Capas', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Imagen (PNG/WebP con transparencia)', 'consis-core' ), 'type' => Controls_Manager::MEDIA ] );
		$repeater->add_control( 'label', [ 'label' => esc_html__( 'Nombre (texto alternativo)', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Capa' ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL ] );

		$this->add_control(
			'layers',
			[
				'label'       => esc_html__( 'Capas (de arriba hacia abajo)', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ label }}}',
				'default'     => [ [ 'label' => 'Capa 1' ], [ 'label' => 'Capa 2' ] ],
			]
		);

		$this->add_control(
			'step',
			[
				'label'      => esc_html__( 'Separación entre capas', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'range'      => [ '%' => [ 'min' => 5, 'max' => 40, 'step' => 0.1 ] ],
				'default'    => [ 'unit' => '%', 'size' => 19.8 ],
				'selectors'  => [ '{{WRAPPER}} .c-layers' => '--layers-step: {{SIZE}}%;' ],
			]
		);

		$this->add_control(
			'order',
			[
				'label'   => esc_html__( 'Capa delante', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => [
					'top'    => esc_html__( 'La superior', 'consis-core' ),
					'bottom' => esc_html__( 'La inferior', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'animate',
			[
				'label'   => esc_html__( 'Animar al entrar en pantalla', 'consis-core' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 160, 'max' => 900 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 420 ],
				'selectors'  => [ '{{WRAPPER}} .c-layers' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$layers = [];
		foreach ( (array) ( $settings['layers'] ?? [] ) as $layer ) {
			$layers[] = [
				'_id'   => (string) ( $layer['_id'] ?? '' ),
				'image' => (int) ( $layer['image']['id'] ?? 0 ),
				'label' => (string) ( $layer['label'] ?? '' ),
				'url'   => (string) ( $layer['link']['url'] ?? '' ),
			];
		}

		return [ 'layers' => $layers ];
	}
}
