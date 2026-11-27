<?php
/**
 * Widget Grid de artículos / recursos: tarjetas con categoría y título
 * (manuales o últimas entradas) y una tarjeta destacada ancha (University).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Posts_Grid;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Posts_Grid extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'posts-grid';
	}

	public function get_title(): string {
		return esc_html__( 'Grid de artículos / recursos', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	protected function motion_children(): string {
		return '.c-posts__card';
	}

	protected function is_dynamic_content(): bool {
		return 'latest' === ( $this->raw_settings()['source'] ?? 'manual' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'title' => 'Ideas para modernizar tu core sin reemplazarlo todo', 'button' => 'Ver todos los artículos' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_cards', [ 'label' => esc_html__( 'Artículos', 'consis-core' ) ] );

		$this->add_control(
			'source',
			[
				'label'   => esc_html__( 'Origen', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'manual',
				'options' => [
					'manual' => esc_html__( 'Manual', 'consis-core' ),
					'latest' => esc_html__( 'Últimas entradas del blog', 'consis-core' ),
				],
			]
		);

		$this->add_control( 'count', [ 'label' => esc_html__( 'Cantidad', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 3, 'min' => 1, 'max' => 12, 'condition' => [ 'source' => 'latest' ] ] );

		$repeater = new Repeater();
		$repeater->add_control( 'category', [ 'label' => esc_html__( 'Categoría', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2 ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL ] );

		$this->add_control(
			'cards',
			[
				'label'       => esc_html__( 'Tarjetas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ category }}} · {{{ title }}}',
				'default'     => [ [ 'category' => 'Categoría', 'title' => 'Título del artículo' ] ],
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
				'selectors'      => [ '{{WRAPPER}} .c-posts__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_featured', [ 'label' => esc_html__( 'Tarjeta destacada', 'consis-core' ) ] );
		$this->add_control( 'featured', [ 'label' => esc_html__( 'Mostrar', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'featured_title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Consis University', 'condition' => [ 'featured' => 'yes' ] ] );
		$this->add_control( 'featured_text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2, 'condition' => [ 'featured' => 'yes' ] ] );
		$this->add_control( 'featured_link_text', [ 'label' => esc_html__( 'Texto del enlace', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Conoce Consis University', 'condition' => [ 'featured' => 'yes' ] ] );
		$this->add_control( 'featured_link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL, 'condition' => [ 'featured' => 'yes' ] ] );
		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h4' ] );

		$this->start_controls_section( 'section_style_cards', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'card_typography', 'label' => esc_html__( 'Texto de las tarjetas', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-posts__card', 'global' => [ 'default' => 'globals/typography?id=text' ] ] );
		$this->add_control( 'card_color', [ 'label' => esc_html__( 'Color del texto', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-posts' => '--posts-text: {{VALUE}};' ] ] );
		$this->add_control( 'card_border', [ 'label' => esc_html__( 'Color del borde', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-posts' => '--posts-border: {{VALUE}};' ] ] );
		$this->add_responsive_control(
			'card_min_height',
			[
				'label'      => esc_html__( 'Altura mínima', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 60, 'max' => 400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-posts__grid .c-posts__card' => 'min-height: {{SIZE}}{{UNIT}};' ],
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

		if ( 'latest' === ( $settings['source'] ?? 'manual' ) ) {
			foreach ( get_posts( [ 'posts_per_page' => max( 1, (int) ( $settings['count'] ?? 3 ) ), 'no_found_rows' => true ] ) as $post ) {
				$cats    = get_the_category( $post->ID );
				$cards[] = [
					'_id'      => 'p' . $post->ID,
					'category' => $cats ? $cats[0]->name : '',
					'title'    => get_the_title( $post ),
					'url'      => (string) get_permalink( $post ),
				];
			}
		} else {
			foreach ( (array) ( $settings['cards'] ?? [] ) as $card ) {
				$cards[] = [
					'_id'      => (string) ( $card['_id'] ?? '' ),
					'category' => (string) ( $card['category'] ?? '' ),
					'title'    => (string) ( $card['title'] ?? '' ),
					'url'      => (string) ( $card['link']['url'] ?? '' ),
				];
			}
		}

		return [ 'cards' => $cards ];
	}
}
