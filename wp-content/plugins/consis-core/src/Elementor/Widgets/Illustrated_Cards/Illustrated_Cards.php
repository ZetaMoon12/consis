<?php
/**
 * Widget Tarjetas con ilustración: rejilla de tarjetas blancas con borde del
 * color de acento, ilustración arriba, título y texto (p. ej. "El futuro
 * InsurTech que se discute hoy" de Eventos). 2 columnas en escritorio, 1 en móvil.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Illustrated_Cards;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Illustrated_Cards extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'illustrated-cards';
	}

	public function get_title(): string {
		return esc_html__( 'Tarjetas con ilustración', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	protected function motion_children(): string {
		return '.c-icards__card';
	}

	protected function needs_own_script( array $settings, bool $editor ): bool {
		return false;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content();
		$this->end_controls_section();

		$this->start_controls_section( 'section_cards', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Ilustración', 'consis-core' ), 'type' => Controls_Manager::MEDIA ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => esc_html__( 'Título', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 4 ] );

		$this->add_control(
			'cards',
			[
				'label'       => esc_html__( 'Tarjetas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [ [ 'title' => 'Tarjeta 1' ], [ 'title' => 'Tarjeta 2' ] ],
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'          => esc_html__( 'Columnas', 'consis-core' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 4,
				'default'        => 2,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => [ '{{WRAPPER}} .c-icards__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'          => esc_html__( 'Separación', 'consis-core' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => [ 'px' ],
				'range'          => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'default'        => [ 'unit' => 'px', 'size' => 24 ],
				'mobile_default' => [ 'unit' => 'px', 'size' => 20 ],
				'selectors'      => [ '{{WRAPPER}} .c-icards__grid' => 'column-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'row_gap',
			[
				'label'      => esc_html__( 'Separación entre filas', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 16 ],
				'selectors'  => [ '{{WRAPPER}} .c-icards__grid' => 'row-gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icards' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style();

		$this->start_controls_section( 'section_style_cards', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'card_title_typography',
				'label'    => esc_html__( 'Título', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-icards__title',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'card_text_typography',
				'label'    => esc_html__( 'Texto', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-icards__text',
			]
		);

		$this->add_control( 'card_title_color', [ 'label' => esc_html__( 'Color del título', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-icards__title' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'card_text_color', [ 'label' => esc_html__( 'Color del texto', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-icards__text' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'card_bg', [ 'label' => esc_html__( 'Fondo', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-icards__card' => 'background: {{VALUE}};' ] ] );
		$this->add_control( 'card_border', [ 'label' => esc_html__( 'Color del borde', 'consis-core' ), 'description' => esc_html__( 'Vacío: color de acento de la página.', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-icards__card' => '--ic-border: {{VALUE}};' ] ] );

		$this->add_responsive_control(
			'card_radius',
			[
				'label'      => esc_html__( 'Radio', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-icards__card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$cards = [];
		foreach ( (array) ( $settings['cards'] ?? [] ) as $c ) {
			$cards[] = [
				'_id'   => (string) ( $c['_id'] ?? '' ),
				'image' => (int) ( $c['image']['id'] ?? 0 ),
				'title' => (string) ( $c['title'] ?? '' ),
				'text'  => (string) ( $c['text'] ?? '' ),
			];
		}

		return [ 'cards' => $cards ];
	}
}
