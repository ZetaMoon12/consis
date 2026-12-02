<?php
/**
 * Widget Header / Mega Menú: logo, menú principal de WordPress con
 * megamenús por ítem (alimentados por otros menús), botones Contacto y CTA,
 * sticky con cambio de fondo al hacer scroll, modo transparente sobre hero
 * oscuro y panel mobile con acordeones. Accesible por teclado.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Header;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Support\Menus;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Header extends Widget_Base {

	use Has_Button;

	protected function slug(): string {
		return 'header';
	}

	public function get_title(): string {
		return esc_html__( 'Header / Mega Menú', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-nav-menu';
	}

	/**
	 * Marca el ítem activo según la página: no se cachea.
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls(): void {
		$menus = Menus::options();

		// ------------------------------------------------------------ Logo.
		$this->start_controls_section( 'section_logo', [ 'label' => esc_html__( 'Logo', 'consis-core' ) ] );

		$this->add_control(
			'logo',
			[
				'label'       => esc_html__( 'Logo', 'consis-core' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => [ 'image', 'svg' ],
			]
		);

		$this->add_control(
			'logo_light',
			[
				'label'       => esc_html__( 'Logo claro (modo transparente)', 'consis-core' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => [ 'image', 'svg' ],
				'description' => esc_html__( 'Se muestra mientras el header es transparente sobre un hero oscuro.', 'consis-core' ),
			]
		);

		$this->add_responsive_control(
			'logo_width',
			[
				'label'      => esc_html__( 'Ancho del logo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 60, 'max' => 320 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 118 ],
				'selectors'  => [ '{{WRAPPER}} .c-header__logo img' => 'width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// ------------------------------------------------------------ Menú.
		$this->start_controls_section( 'section_menu', [ 'label' => esc_html__( 'Menú y megamenús', 'consis-core' ) ] );

		$this->add_control(
			'menu',
			[
				'label'       => esc_html__( 'Menú principal', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $menus,
				'description' => esc_html__( 'Se edita en Apariencia → Menús.', 'consis-core' ),
			]
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'item_title',
			[
				'label'       => esc_html__( 'Ítem del menú principal', 'consis-core' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'Plataforma',
				'description' => esc_html__( 'Texto exacto del ítem que abre el panel.', 'consis-core' ),
			]
		);
		$repeater->add_control(
			'panel_menu',
			[
				'label'       => esc_html__( 'Menú del panel', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $menus,
				'description' => esc_html__( 'Cada ítem de primer nivel es una columna (su texto es el encabezado; la clase CSS mega-hide-title lo oculta). La descripción del ítem se muestra como subtítulo.', 'consis-core' ),
			]
		);
		$repeater->add_control(
			'columns',
			[
				'label'   => esc_html__( 'Columnas', 'consis-core' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 5,
				'default' => 3,
			]
		);
		$repeater->add_control(
			'link_parent',
			[
				'label'       => esc_html__( 'El ítem también es un enlace', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'Escritorio: el clic navega a la URL del ítem y el hover/foco abre el panel. Mobile: el texto es enlace y una flecha aparte abre el acordeón. Añade "Ver todo" al final del panel.', 'consis-core' ),
			]
		);
		$repeater->add_control(
			'all_label',
			[
				'label'     => esc_html__( 'Texto de "Ver todo"', 'consis-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => 'Ver todos los recursos',
				'condition' => [ 'link_parent' => 'yes' ],
			]
		);

		$this->add_control(
			'megas',
			[
				'label'       => esc_html__( 'Megamenús', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ item_title }}}',
				'default'     => [],
			]
		);

		$this->end_controls_section();

		// ------------------------------------------------------------ Botones.
		$this->start_controls_section( 'section_buttons', [ 'label' => esc_html__( 'Botones', 'consis-core' ) ] );
		$this->register_button_content( 'btn1', [ 'label' => esc_html__( 'Botón secundario', 'consis-core' ), 'text' => esc_html__( 'Contacto', 'consis-core' ), 'style' => 'outline' ] );
		$this->register_button_content( 'btn2', [ 'label' => esc_html__( 'Botón principal', 'consis-core' ), 'text' => esc_html__( 'Agenda una consultoría', 'consis-core' ) ] );
		$this->end_controls_section();

		// ------------------------------------------------------------ Comportamiento.
		$this->start_controls_section( 'section_behavior', [ 'label' => esc_html__( 'Comportamiento', 'consis-core' ) ] );

		$this->add_control(
			'sticky',
			[
				'label'   => esc_html__( 'Fijo al hacer scroll (sticky)', 'consis-core' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'transparent',
			[
				'label'       => esc_html__( 'Transparente sobre el hero', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'El header se superpone al primer bloque (hero oscuro) y toma fondo al hacer scroll. También se puede activar por página con la clase de body "consis-header-transparent".', 'consis-core' ),
			]
		);

		$this->add_control(
			'breakpoint',
			[
				'label'   => esc_html__( 'Menú hamburguesa desde', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tablet',
				'options' => [
					'tablet' => esc_html__( 'Tablet (≤ 1024 px)', 'consis-core' ),
					'mobile' => esc_html__( 'Mobile (≤ 767 px)', 'consis-core' ),
				],
			]
		);

		$this->add_responsive_control(
			'height',
			[
				'label'      => esc_html__( 'Altura de la barra', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 48, 'max' => 140 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-header' => '--header-h: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'content_width',
			[
				'label'      => esc_html__( 'Ancho del contenido', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 600, 'max' => 1920 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-header' => '--header-max: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_style_controls();
	}

	private function register_style_controls(): void {
		// Barra.
		$this->start_controls_section( 'section_style_bar', [ 'label' => esc_html__( 'Barra', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_control(
			'bar_bg',
			[
				'label'     => esc_html__( 'Fondo', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-header' => '--header-bg: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'bar_bg_scrolled',
			[
				'label'     => esc_html__( 'Fondo al hacer scroll', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-header' => '--header-bg-scrolled: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'bar_shadow',
				'label'    => esc_html__( 'Sombra al hacer scroll', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-header.is-scrolled .c-header__bar',
			]
		);

		$this->end_controls_section();

		// Enlaces.
		$this->start_controls_section( 'section_style_links', [ 'label' => esc_html__( 'Enlaces del menú', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'link_typography',
				'selector' => '{{WRAPPER}} .c-header__link',
				'global'   => [ 'default' => 'globals/typography?id=accent' ],
			]
		);

		foreach ( [
			'link_color'   => [ esc_html__( 'Color', 'consis-core' ), '--header-link' ],
			'link_hover'   => [ esc_html__( 'Color hover', 'consis-core' ), '--header-link-hover' ],
			'link_active'  => [ esc_html__( 'Indicador del ítem activo', 'consis-core' ), '--header-active' ],
			'link_light'   => [ esc_html__( 'Color en modo transparente', 'consis-core' ), '--header-link-light' ],
		] as $id => [ $label, $var ] ) {
			$this->add_control(
				$id,
				[
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .c-header' => $var . ': {{VALUE}};' ],
				]
			);
		}

		$this->add_responsive_control(
			'link_gap',
			[
				'label'      => esc_html__( 'Separación entre ítems', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 4, 'max' => 80 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-header__menu' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// Megamenú.
		$this->start_controls_section( 'section_style_mega', [ 'label' => esc_html__( 'Paneles del megamenú', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'     => 'mega_bg',
				'types'    => [ 'classic', 'gradient' ],
				'exclude'  => [ 'image' ],
				'selector' => '{{WRAPPER}} .c-header__mega-inner',
			]
		);

		$this->add_responsive_control(
			'mega_radius',
			[
				'label'      => esc_html__( 'Radio', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'selectors'  => [ '{{WRAPPER}} .c-header__mega-inner' => 'border-radius: 0 0 {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'mega_shadow',
				'selector' => '{{WRAPPER}} .c-header__mega-inner',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'col_title_typography',
				'label'    => esc_html__( 'Encabezado de columna', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-header__col-title',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'mega_title_typography',
				'label'    => esc_html__( 'Título del enlace', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-header__mega-title',
				'global'   => [ 'default' => 'globals/typography?id=secondary' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'mega_desc_typography',
				'label'    => esc_html__( 'Descripción', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-header__mega-desc',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		foreach ( [
			'mega_title_color' => [ esc_html__( 'Color del título', 'consis-core' ), '--mega-title' ],
			'mega_desc_color'  => [ esc_html__( 'Color de la descripción', 'consis-core' ), '--mega-desc' ],
			'mega_line_color'  => [ esc_html__( 'Color de las líneas', 'consis-core' ), '--mega-line' ],
		] as $id => [ $label, $var ] ) {
			$this->add_control(
				$id,
				[
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .c-header' => $var . ': {{VALUE}};' ],
				]
			);
		}

		$this->end_controls_section();

		// Botones.
		$this->start_controls_section( 'section_style_buttons', [ 'label' => esc_html__( 'Botones', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_button_style( 'btn1', '{{WRAPPER}} .c-header__btn--1', [ 'label' => esc_html__( 'Botón secundario', 'consis-core' ) ] );
		$this->register_button_style( 'btn2', '{{WRAPPER}} .c-header__btn--2', [ 'label' => esc_html__( 'Botón principal', 'consis-core' ) ] );
		$this->end_controls_section();

		// Mobile.
		$this->start_controls_section( 'section_style_mobile', [ 'label' => esc_html__( 'Panel mobile', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_control(
			'drawer_bg',
			[
				'label'     => esc_html__( 'Fondo del panel', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-header' => '--drawer-bg: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'           => 'drawer_open_bg',
				'label'          => esc_html__( 'Fondo del acordeón abierto', 'consis-core' ),
				'types'          => [ 'classic', 'gradient' ],
				'exclude'        => [ 'image' ],
				'selector'       => '{{WRAPPER}} .c-header__acc.is-open',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'drawer_typography',
				'label'    => esc_html__( 'Tipografía', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-header__drawer-link',
				'global'   => [ 'default' => 'globals/typography?id=lead' ],
			]
		);

		$this->add_control(
			'toggle_color',
			[
				'label'     => esc_html__( 'Color de la hamburguesa', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-header__toggle' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$current = Menus::current_ids();
		$tree    = Menus::tree( (int) ( $settings['menu'] ?? 0 ) );

		// Paneles por título de ítem.
		$panels = [];
		foreach ( (array) ( $settings['megas'] ?? [] ) as $mega ) {
			$title = trim( (string) ( $mega['item_title'] ?? '' ) );
			$menu  = (int) ( $mega['panel_menu'] ?? 0 );
			if ( '' !== $title && $menu ) {
				$panels[ mb_strtolower( $title ) ] = [
					'tree'    => Menus::tree( $menu ),
					'columns' => max( 1, min( 5, (int) ( $mega['columns'] ?? 3 ) ) ),
					'link'    => 'yes' === ( $mega['link_parent'] ?? '' ),
					'all'     => trim( (string) ( $mega['all_label'] ?? '' ) ),
				];
			}
		}

		$items = [];
		foreach ( $tree as $node ) {
			$panel  = $panels[ mb_strtolower( $node['title'] ) ] ?? null;
			$active = ( $node['object_id'] && in_array( $node['object_id'], $current, true ) )
				|| ( $panel && Menus::tree_has_current( $panel['tree'], $current ) );

			// "Inicio" solo está activo en la portada.
			if ( $node['object_id'] && (int) get_option( 'page_on_front' ) === $node['object_id'] ) {
				$active = is_front_page();
			}

			$items[] = $node + [
				'panel'  => $panel,
				'active' => $active,
			];
		}

		return [
			'items'   => $items,
			'current' => $current,
			'uid'     => 'hdr-' . $this->get_id(),
		];
	}
}
