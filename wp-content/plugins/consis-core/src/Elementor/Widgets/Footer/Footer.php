<?php
/**
 * Widget Footer: logo, lema, columnas de menús de WordPress, copyright y
 * enlaces legales sobre fondo oscuro con el brillo del tema.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Footer;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Consis\Core\Support\Menus;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Footer extends Widget_Base {

	use Has_Theme_Color;

	protected function slug(): string {
		return 'footer';
	}

	public function get_title(): string {
		return esc_html__( 'Footer', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-footer';
	}

	protected function register_controls(): void {
		$menus = Menus::options();

		$this->start_controls_section( 'section_brand', [ 'label' => esc_html__( 'Marca', 'consis-core' ) ] );

		$this->add_control(
			'logo',
			[
				'label'       => esc_html__( 'Logo', 'consis-core' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => [ 'image', 'svg' ],
			]
		);

		$this->add_responsive_control(
			'logo_width',
			[
				'label'      => esc_html__( 'Ancho del logo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 60, 'max' => 320 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 176 ],
				'selectors'  => [ '{{WRAPPER}} .c-footer__logo img' => 'width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'tagline',
			[
				'label'   => esc_html__( 'Lema', 'consis-core' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => esc_html__( '39 años de core de seguros para aseguradoras en Latinoamérica.', 'consis-core' ),
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_columns', [ 'label' => esc_html__( 'Columnas', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control(
			'title',
			[
				'label'   => esc_html__( 'Título', 'consis-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Columna', 'consis-core' ),
			]
		);
		$repeater->add_control(
			'menu',
			[
				'label'   => esc_html__( 'Menú', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $menus,
			]
		);

		$this->add_control(
			'columns',
			[
				'label'       => esc_html__( 'Columnas de menú', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [],
			]
		);

		$this->add_responsive_control(
			'grid_columns',
			[
				'label'          => esc_html__( 'Columnas por fila', 'consis-core' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '5',
				'tablet_default' => '3',
				'mobile_default' => '2',
				'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ],
				'selectors'      => [ '{{WRAPPER}} .c-footer__cols' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_bottom', [ 'label' => esc_html__( 'Barra inferior', 'consis-core' ) ] );

		$this->add_control(
			'copyright',
			[
				'label'       => esc_html__( 'Copyright', 'consis-core' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '© {year} Consis International',
				'description' => esc_html__( '{year} se reemplaza por el año actual.', 'consis-core' ),
			]
		);

		$this->add_control(
			'legal_menu',
			[
				'label'   => esc_html__( 'Menú legal', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $menus,
			]
		);

		$this->add_control(
			'background',
			[
				'label'   => esc_html__( 'Fondo', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'dark',
				'options' => [
					'dark' => esc_html__( 'Oscuro con brillo del tema', 'consis-core' ),
					'deep' => esc_html__( 'Degradado del tema', 'consis-core' ),
					'none' => esc_html__( 'Sin fondo', 'consis-core' ),
				],
			]
		);

		$this->end_controls_section();

		// Estilo.
		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Textos', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'title_typography',
				'label'    => esc_html__( 'Títulos de columna', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-footer__col-title',
				'global'   => [ 'default' => 'globals/typography?id=secondary' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'link_typography',
				'label'    => esc_html__( 'Enlaces', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-footer__list a, {{WRAPPER}} .c-footer__tagline, {{WRAPPER}} .c-footer__bottom',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		foreach ( [
			'text_color'  => [ esc_html__( 'Color del texto', 'consis-core' ), '--footer-text' ],
			'hover_color' => [ esc_html__( 'Color hover', 'consis-core' ), '--footer-hover' ],
			'line_color'  => [ esc_html__( 'Color de la línea', 'consis-core' ), '--footer-line' ],
		] as $id => [ $label, $var ] ) {
			$this->add_control(
				$id,
				[
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .c-footer' => $var . ': {{VALUE}};' ],
				]
			);
		}

		$this->add_responsive_control(
			'padding',
			[
				'label'      => esc_html__( 'Relleno', 'consis-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'rem' ],
				'selectors'  => [ '{{WRAPPER}} .c-footer__inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_theme_color_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$columns = [];
		foreach ( (array) ( $settings['columns'] ?? [] ) as $col ) {
			$columns[] = [
				'title' => (string) ( $col['title'] ?? '' ),
				'tree'  => Menus::tree( (int) ( $col['menu'] ?? 0 ) ),
				'_id'   => (string) ( $col['_id'] ?? '' ),
			];
		}

		return [
			'columns' => $columns,
			'legal'   => Menus::tree( (int) ( $settings['legal_menu'] ?? 0 ) ),
		];
	}
}
