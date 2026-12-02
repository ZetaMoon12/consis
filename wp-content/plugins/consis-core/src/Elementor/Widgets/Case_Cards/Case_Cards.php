<?php
/**
 * Widget Casos destacados: tarjetas con etiqueta (cliente · país), titular,
 * texto y degradado. Por ahora manuales; queda preparado para leer el CPT de
 * casos (consis_case) cuando exista en la Fase 8.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Case_Cards;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Case_Cards extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	public const CPT = 'consis_case';

	protected function slug(): string {
		return 'case-cards';
	}

	public function get_title(): string {
		return esc_html__( 'Casos destacados', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-posts-grid';
	}

	protected function motion_children(): string {
		return '.c-cases__card';
	}

	protected function is_dynamic_content(): bool {
		return 'query' === ( $this->raw_settings()['source'] ?? 'manual' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'title' => 'Resultados reales de aseguradoras que ya modernizaron su core', 'button' => 'Ver todos los casos', 'align' => 'center' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_cards', [ 'label' => esc_html__( 'Casos', 'consis-core' ) ] );

		$this->add_control(
			'source',
			[
				'label'       => esc_html__( 'Origen', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'manual',
				'options'     => [
					'manual' => esc_html__( 'Manual', 'consis-core' ),
					'query'  => esc_html__( 'Casos de éxito (CPT)', 'consis-core' ),
				],
				'description' => post_type_exists( self::CPT ) ? '' : esc_html__( 'El tipo de contenido Casos de éxito llega en la Fase 8; mientras tanto se usan las tarjetas manuales.', 'consis-core' ),
			]
		);

		$this->add_control(
			'query_count',
			[
				'label'     => esc_html__( 'Cantidad', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 3,
				'min'       => 1,
				'max'       => 12,
				'condition' => [ 'source' => 'query' ],
			]
		);

		$this->add_control(
			'query_ids',
			[
				'label'       => esc_html__( 'Casos concretos (opcional)', 'consis-core' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => \Consis\Core\Content\Repository::case_options(),
				'description' => esc_html__( 'Vacío: los más recientes según la cantidad.', 'consis-core' ),
				'condition'   => [ 'source' => 'query' ],
			]
		);

		$ov = new Repeater();
		$ov->add_control( 'case_id', [ 'label' => esc_html__( 'Caso', 'consis-core' ), 'type' => Controls_Manager::SELECT2, 'label_block' => true, 'options' => \Consis\Core\Content\Repository::case_options() ] );
		$ov->add_control( 'color_1', [ 'label' => esc_html__( 'Color 1', 'consis-core' ), 'type' => Controls_Manager::COLOR ] );
		$ov->add_control( 'color_2', [ 'label' => esc_html__( 'Color 2', 'consis-core' ), 'type' => Controls_Manager::COLOR ] );

		$this->add_control(
			'color_overrides',
			[
				'label'       => esc_html__( 'Colores propios de esta sección', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $ov->get_controls(),
				'title_field' => '{{{ case_id }}}',
				'description' => esc_html__( 'Opcional: sustituye el color del caso solo en esta sección (el caso y su página mantienen el suyo).', 'consis-core' ),
				'condition'   => [ 'source' => 'query' ],
			]
		);

		$repeater = new Repeater();
		$repeater->add_control( 'eyebrow', [ 'label' => esc_html__( 'Cliente · país', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Cliente · País' ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Titular', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2 ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL ] );
		$repeater->add_control( 'color_1', [ 'label' => esc_html__( 'Color 1', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#1f7436' ] );
		$repeater->add_control( 'color_2', [ 'label' => esc_html__( 'Color 2', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#3fb456' ] );

		$this->add_control(
			'cards',
			[
				'label'       => esc_html__( 'Tarjetas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ eyebrow }}}',
				'default'     => [ [ 'eyebrow' => 'Cliente · País', 'title' => 'Titular del caso', 'text' => 'Resumen del caso.' ] ],
				'condition'   => [ 'source' => 'manual' ],
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'          => esc_html__( 'Columnas', 'consis-core' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
				'selectors'      => [ '{{WRAPPER}} .c-cases__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h4' ] );

		$this->start_controls_section( 'section_style_cards', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'eyebrow_typography', 'label' => esc_html__( 'Cliente · país', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-cases__eyebrow', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'card_title_typography', 'label' => esc_html__( 'Titular', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-cases__title', 'global' => [ 'default' => 'globals/typography?id=text' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'card_text_typography', 'label' => esc_html__( 'Texto', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-cases__text', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );

		$this->add_responsive_control(
			'card_min_height',
			[
				'label'      => esc_html__( 'Altura mínima', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 100, 'max' => 600 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-cases__card' => 'min-height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_motion_section();
	}

	/**
	 * Tarjetas normalizadas (manuales o desde el CPT).
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$cards = [];

		if ( 'query' === ( $settings['source'] ?? 'manual' ) && post_type_exists( self::CPT ) ) {
			$ids   = array_map( 'intval', (array) ( $settings['query_ids'] ?? [] ) );
			$cases = \Consis\Core\Content\Repository::cases( $ids );
			if ( ! $ids ) {
				$cases = array_slice( $cases, 0, max( 1, (int) ( $settings['query_count'] ?? 3 ) ) );
			}
			$page = get_page_by_path( 'plataforma/casos-de-exito' );
			$over = [];
			foreach ( (array) ( $settings['color_overrides'] ?? [] ) as $o ) {
				if ( ! empty( $o['case_id'] ) && sanitize_hex_color( (string) ( $o['color_1'] ?? '' ) ) && sanitize_hex_color( (string) ( $o['color_2'] ?? '' ) ) ) {
					$over[ (int) $o['case_id'] ] = [ $o['color_1'], $o['color_2'] ];
				}
			}
			foreach ( $cases as $case ) {
				$cards[] = [
					'_id'     => 'p' . $case['id'],
					'eyebrow' => trim( $case['name'] . ( '' !== $case['country_label'] ? ' · ' . $case['country_label'] : '' ) ),
					'title'   => $case['card_title'] ?: $case['headline'],
					'text'    => $case['summary'],
					'url'     => $page ? get_permalink( $page ) . '#case-' . $case['slug'] : $case['url'],
					'c1'      => $over[ $case['id'] ][0] ?? $case['color_1'],
					'c2'      => $over[ $case['id'] ][1] ?? $case['color_2'],
				];
			}
		} else {
			foreach ( (array) ( $settings['cards'] ?? [] ) as $card ) {
				$cards[] = [
					'_id'     => (string) ( $card['_id'] ?? '' ),
					'eyebrow' => (string) ( $card['eyebrow'] ?? '' ),
					'title'   => (string) ( $card['title'] ?? '' ),
					'text'    => (string) ( $card['text'] ?? '' ),
					'url'     => (string) ( $card['link']['url'] ?? '' ),
					'c1'      => (string) ( $card['color_1'] ?? '#1f7436' ),
					'c2'      => (string) ( $card['color_2'] ?? '#3fb456' ),
				];
			}
		}

		return [ 'cards' => $cards ];
	}
}
