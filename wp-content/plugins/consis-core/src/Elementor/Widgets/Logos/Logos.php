<?php
/**
 * Widget Logos de clientes: fila desplazable con flechas (sin librerías) o
 * grid. Modo monocromo: el logo se pinta con un color (máscara CSS), útil para
 * unificar logos de distintas marcas.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Logos;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Logos extends Widget_Base {

	use Has_Heading;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'logos';
	}

	public function get_title(): string {
		return esc_html__( 'Logos de clientes', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-logo';
	}

	protected function motion_children(): string {
		return '.c-logos__item';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Logos', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'default' => esc_html__( 'Algunas aseguradoras que usan tecnología de Consis International', 'consis-core' ), 'tag' => 'h2' ] );

		$repeater = new Repeater();
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Logo', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$repeater->add_control( 'name', [ 'label' => esc_html__( 'Nombre (texto alternativo)', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace (opcional)', 'consis-core' ), 'type' => Controls_Manager::URL ] );

		$this->add_control(
			'logos',
			[
				'label'       => esc_html__( 'Logos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ name }}}',
				'default'     => [],
			]
		);

		$this->add_control(
			'layout',
			[
				'label'   => esc_html__( 'Disposición', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'row',
				'options' => [
					'row'  => esc_html__( 'Fila desplazable con flechas', 'consis-core' ),
					'grid' => esc_html__( 'Grid', 'consis-core' ),
				],
			]
		);

		$this->add_responsive_control(
			'per_row',
			[
				'label'          => esc_html__( 'Logos visibles por fila', 'consis-core' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 10,
				'default'        => 6,
				'tablet_default' => 4,
				'mobile_default' => 2,
				'selectors'      => [ '{{WRAPPER}} .c-logos' => '--logos-per-row: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'marquee',
			[
				'label'     => esc_html__( 'Desplazamiento automático', 'consis-core' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ 'layout' => 'row' ],
			]
		);

		$this->add_control(
			'marquee_speed',
			[
				'label'       => esc_html__( 'Velocidad (px/s)', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 100,
				'min'         => 20,
				'max'         => 300,
				'description' => esc_html__( 'Referencia a 1200 px de ancho; en pantallas menores se escala. Se pausa con el cursor, el foco o el botón, y no se mueve con "reducir movimiento".', 'consis-core' ),
				'condition'   => [ 'layout' => 'row', 'marquee' => 'yes' ],
			]
		);

		$this->add_control(
			'marquee_arrows',
			[
				'label'       => esc_html__( 'Flechas con desplazamiento automático', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'Muestra las flechas ‹ › a los lados: cada clic mueve la tira el ancho de un logo y el desplazamiento automático continúa.', 'consis-core' ),
				'condition'   => [ 'layout' => 'row', 'marquee' => 'yes' ],
			]
		);

		$this->add_control(
			'mode',
			[
				'label'   => esc_html__( 'Color', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'mono',
				'options' => [
					'mono'     => esc_html__( 'Monocromo (un color)', 'consis-core' ),
					'original' => esc_html__( 'Original', 'consis-core' ),
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->register_heading_style( 'title', '{{WRAPPER}} .c-logos__title', [ 'typography' => 'h4', 'align' => true ] );

		$this->add_control(
			'logo_color',
			[
				'label'     => esc_html__( 'Color de los logos (monocromo)', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-logos' => '--logos-color: {{VALUE}};' ],
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'logo_height',
			[
				'label'      => esc_html__( 'Alto de los logos', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 16, 'max' => 160 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-logos' => '--logos-h: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'logo_opacity',
			[
				'label'     => esc_html__( 'Opacidad', 'consis-core' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [ 'px' => [ 'min' => 0.2, 'max' => 1, 'step' => 0.05 ] ],
				'selectors' => [ '{{WRAPPER}} .c-logos__item' => 'opacity: {{SIZE}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_motion_section();
	}
}
