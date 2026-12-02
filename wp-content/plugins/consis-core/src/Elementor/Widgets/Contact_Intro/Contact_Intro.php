<?php
/**
 * Widget Intro de contacto: breadcrumb, etiqueta, imagen apaisada, título y
 * texto (columna izquierda de la página Contacto).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Contact_Intro;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Media;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Contact_Intro extends Widget_Base {

	use Has_Heading;
	use Has_Media;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'contact-intro';
	}

	public function get_title(): string {
		return esc_html__( 'Intro de contacto', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-header';
	}

	protected function media_prefixes(): array {
		return [ 'media' ];
	}

	protected function default_motion(): string {
		return 'none';
	}

	protected function motion_children(): string {
		return '.c-contact-intro > *';
	}

	protected function is_dynamic_content(): bool {
		$mode = $this->raw_settings()['breadcrumb'] ?? 'auto';

		return 'auto' === ( $mode ?: 'auto' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_breadcrumb', [ 'label' => esc_html__( 'Breadcrumb', 'consis-core' ) ] );

		$this->add_control(
			'breadcrumb',
			[
				'label'   => esc_html__( 'Breadcrumb', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => [
					'auto'   => esc_html__( 'Automático (jerarquía de páginas)', 'consis-core' ),
					'manual' => esc_html__( 'Manual', 'consis-core' ),
					'none'   => esc_html__( 'Ocultar', 'consis-core' ),
				],
			]
		);

		$repeater = new Repeater();
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Página', 'consis-core' ) ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace (vacío en el último)', 'consis-core' ), 'type' => Controls_Manager::URL, 'dynamic' => [ 'active' => true ] ] );

		$this->add_control(
			'breadcrumb_items',
			[
				'label'       => esc_html__( 'Elementos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ text }}}',
				'default'     => [
					[ 'text' => esc_html__( 'Inicio', 'consis-core' ), 'link' => [ 'url' => home_url( '/' ) ] ],
					[ 'text' => esc_html__( 'Página actual', 'consis-core' ) ],
				],
				'condition'   => [ 'breadcrumb' => 'manual' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Contenido', 'consis-core' ) ] );

		$this->add_control(
			'label',
			[
				'label'   => esc_html__( 'Etiqueta', 'consis-core' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Contacto', 'consis-core' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->register_heading_content( 'title', [ 'default' => esc_html__( 'Hablemos de tu core', 'consis-core' ), 'tag' => 'h1' ] );

		$this->add_control(
			'text',
			[
				'label'   => esc_html__( 'Texto', 'consis-core' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'default' => esc_html__( 'Cuéntanos tu desafío y uno de nuestros consultores te contactará para entender cómo podemos ayudarte.', 'consis-core' ),
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_media', [ 'label' => esc_html__( 'Imagen', 'consis-core' ) ] );
		$this->register_media_content( 'media', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'priority' => true ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Textos', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'breadcrumb_typography', 'label' => esc_html__( 'Breadcrumb', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-contact-intro__breadcrumb' ]
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'label_typography', 'label' => esc_html__( 'Etiqueta', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-contact-intro__label' ]
		);
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-contact-intro__title', [ 'typography' => 'h1' ] );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'text_typography', 'label' => esc_html__( 'Texto', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-contact-intro__text' ]
		);
		$this->add_control( 'text_color', [ 'label' => esc_html__( 'Color del texto', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-contact-intro__text' => 'color: {{VALUE}};' ] ] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_style_media', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => [ 'media_type!' => 'none' ] ] );
		$this->register_media_style( 'media', '{{WRAPPER}} .c-contact-intro__media' );
		$this->end_controls_section();

		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		return [ 'crumbs' => $this->crumbs( $settings ) ];
	}

	/**
	 * Elementos del breadcrumb: [texto, url|null].
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<int, array{0: string, 1: ?string}>
	 */
	private function crumbs( array $settings ): array {
		$mode = (string) ( $settings['breadcrumb'] ?? 'auto' );

		if ( 'none' === $mode ) {
			return [];
		}

		if ( 'manual' === $mode ) {
			$items = [];
			foreach ( (array) ( $settings['breadcrumb_items'] ?? [] ) as $item ) {
				$text = trim( (string) ( $item['text'] ?? '' ) );
				if ( '' !== $text ) {
					$url     = (string) ( $item['link']['url'] ?? '' );
					$items[] = [ $text, '' !== $url ? $url : null ];
				}
			}
			return $items;
		}

		$items   = [ [ __( 'Inicio', 'consis-core' ), home_url( '/' ) ] ];
		$post_id = (int) get_queried_object_id();
		if ( ! $post_id ) {
			$post_id = (int) get_the_ID();
		}

		if ( $post_id && (int) get_option( 'page_on_front' ) !== $post_id ) {
			foreach ( array_reverse( get_post_ancestors( $post_id ) ) as $ancestor ) {
				$items[] = [ get_the_title( $ancestor ), (string) get_permalink( $ancestor ) ];
			}
			$items[] = [ get_the_title( $post_id ), null ];
		}

		return $items;
	}
}
