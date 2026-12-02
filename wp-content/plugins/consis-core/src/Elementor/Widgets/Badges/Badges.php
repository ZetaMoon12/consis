<?php
/**
 * Widget Validación / Badges: imagen (trofeo), título, texto y píldoras de
 * certificaciones.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Badges;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Media;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Badges extends Widget_Base {

	use Has_Heading;
	use Has_Media;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'badges';
	}

	public function get_title(): string {
		return esc_html__( 'Validación / Badges', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-rating';
	}

	protected function media_prefixes(): array {
		return [ 'media' ];
	}

	protected function motion_children(): string {
		return '.c-badges__media, .c-badges__title, .c-badges__text, .c-badges__pill';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Contenido', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'default' => esc_html__( 'Validado por un tercero independiente', 'consis-core' ) ] );
		$this->register_heading_content( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'tag' => 'p', 'rows' => 3 ] );

		$repeater = new Repeater();
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Certificación', 'consis-core' ) ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace (opcional)', 'consis-core' ), 'type' => Controls_Manager::URL ] );

		$this->add_control(
			'pills',
			[
				'label'       => esc_html__( 'Píldoras', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ text }}}',
				'default'     => [ [ 'text' => 'Celent XCelent Functionality' ], [ 'text' => 'Celent XCelent Technology' ] ],
			]
		);

		$this->add_responsive_control(
			'pill_columns',
			[
				'label'          => esc_html__( 'Columnas de píldoras', 'consis-core' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '2',
				'mobile_default' => '1',
				'options'        => [ '1' => '1', '2' => '2', '3' => '3' ],
				'selectors'      => [ '{{WRAPPER}} .c-badges__pills' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, max-content));' ],
			]
		);

		$this->add_responsive_control(
			'pills_gap',
			[
				'label'      => esc_html__( 'Separación vertical entre píldoras', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-badges__pills' => 'row-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'pills_equal',
			[
				'label'        => esc_html__( 'Píldoras del ancho de la columna', 'consis-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'description'  => esc_html__( 'Todas las píldoras ocupan el ancho disponible (el texto largo se parte en vez de cortarse). Úsalo con 1 columna.', 'consis-core' ),
				'return_value' => 'yes',
				'selectors'    => [
					'{{WRAPPER}} .c-badges__pills' => 'grid-template-columns: minmax(0, 1fr);',
					'{{WRAPPER}} .c-badges__pill'  => 'width: 100%; min-width: 0; padding-inline: 10px;',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_media', [ 'label' => esc_html__( 'Imagen', 'consis-core' ) ] );
		$this->register_media_content( 'media' );

		$this->add_responsive_control(
			'media_column',
			[
				'label'      => esc_html__( 'Ancho de la columna de imagen', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '%' ],
				'range'      => [ '%' => [ 'min' => 10, 'max' => 60 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-badges' => '--badges-media: {{SIZE}}%;' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->register_heading_style( 'title', '{{WRAPPER}} .c-badges__title', [ 'typography' => 'h3' ] );
		$this->register_heading_style( 'text', '{{WRAPPER}} .c-badges__text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'typography' => 'text' ] );

		$this->add_control( 'pill_heading', [ 'label' => esc_html__( 'Píldoras', 'consis-core' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'pill_typography',
				'selector' => '{{WRAPPER}} .c-badges__pill',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		foreach ( [
			'pill_color'  => [ esc_html__( 'Texto', 'consis-core' ), 'color' ],
			'pill_bg'     => [ esc_html__( 'Fondo', 'consis-core' ), 'background-color' ],
			'pill_border' => [ esc_html__( 'Borde', 'consis-core' ), 'border-color' ],
		] as $id => [ $label, $prop ] ) {
			$this->add_control(
				$id,
				[
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .c-badges__pill' => $prop . ': {{VALUE}};' ],
				]
			);
		}

		$this->end_controls_section();

		$this->start_controls_section( 'section_style_media', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_media_style( 'media', '{{WRAPPER}} .c-badges__media' );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
