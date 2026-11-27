<?php
/**
 * Controles compartidos de un botón píldora: texto, enlace, estilo
 * (relleno degradado / contorno / texto), tipografía, colores normal y
 * hover, radio y padding responsive.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Traits;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

trait Has_Button {

	/**
	 * @param array{label?: string, text?: string, style?: string, url?: string, condition?: array<string,mixed>} $args Opciones.
	 */
	protected function register_button_content( string $prefix, array $args = [] ): void {
		$args += [
			'label'     => esc_html__( 'Botón', 'consis-core' ),
			'text'      => '',
			'style'     => 'fill',
			'url'       => '',
			'condition' => [],
		];

		$this->add_control(
			"{$prefix}_heading",
			[
				'label'     => $args['label'],
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $args['condition'],
			]
		);

		$this->add_control(
			"{$prefix}_text",
			[
				'label'       => esc_html__( 'Texto', 'consis-core' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $args['text'],
				'dynamic'     => [ 'active' => true ],
				'description' => esc_html__( 'Déjalo vacío para ocultar el botón.', 'consis-core' ),
				'condition'   => $args['condition'],
			]
		);

		$this->add_control(
			"{$prefix}_link",
			[
				'label'     => esc_html__( 'Enlace', 'consis-core' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => [ 'active' => true ],
				'default'   => [ 'url' => $args['url'] ],
				'condition' => $args['condition'],
			]
		);

		$this->add_control(
			"{$prefix}_style",
			[
				'label'     => esc_html__( 'Estilo', 'consis-core' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => $args['style'],
				'options'   => [
					'fill'    => esc_html__( 'Relleno (degradado del tema)', 'consis-core' ),
					'outline' => esc_html__( 'Contorno', 'consis-core' ),
					'light'   => esc_html__( 'Claro (fondo blanco)', 'consis-core' ),
					'text'    => esc_html__( 'Solo texto', 'consis-core' ),
				],
				'condition' => $args['condition'],
			]
		);
	}

	/**
	 * @param array{label?: string, condition?: array<string,mixed>} $args Opciones.
	 */
	protected function register_button_style( string $prefix, string $selector, array $args = [] ): void {
		$args += [
			'label'     => esc_html__( 'Botón', 'consis-core' ),
			'condition' => [],
		];

		$this->add_control(
			"{$prefix}_style_heading",
			[
				'label'     => $args['label'],
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $args['condition'],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => "{$prefix}_typography",
				'selector'  => $selector,
				'global'    => [ 'default' => 'globals/typography?id=accent' ],
				'condition' => $args['condition'],
			]
		);

		$this->start_controls_tabs( "{$prefix}_tabs", [ 'condition' => $args['condition'] ] );

		foreach ( [ 'normal' => '', 'hover' => ':hover, ' . $selector . ':focus-visible' ] as $state => $pseudo ) {
			$this->start_controls_tab(
				"{$prefix}_tab_{$state}",
				[ 'label' => 'normal' === $state ? esc_html__( 'Normal', 'consis-core' ) : esc_html__( 'Hover', 'consis-core' ) ]
			);

			$target = $selector . $pseudo;

			$this->add_control(
				"{$prefix}_{$state}_color",
				[
					'label'     => esc_html__( 'Color del texto', 'consis-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $target => 'color: {{VALUE}};' ],
				]
			);

			$this->add_control(
				"{$prefix}_{$state}_bg",
				[
					'label'       => esc_html__( 'Fondo', 'consis-core' ),
					'type'        => Controls_Manager::COLOR,
					'description' => 'normal' === $state ? esc_html__( 'Vacío: usa el degradado del tema de color.', 'consis-core' ) : '',
					'selectors'   => [ $target => 'background: {{VALUE}};' ],
				]
			);

			$this->add_control(
				"{$prefix}_{$state}_border_color",
				[
					'label'     => esc_html__( 'Color del borde', 'consis-core' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ $target => 'border-color: {{VALUE}};' ],
				]
			);

			$this->add_group_control(
				Group_Control_Box_Shadow::get_type(),
				[
					'name'     => "{$prefix}_{$state}_shadow",
					'selector' => $target,
				]
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_responsive_control(
			"{$prefix}_radius",
			[
				'label'      => esc_html__( 'Radio', 'consis-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'custom' ],
				'selectors'  => [ $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
				'separator'  => 'before',
				'condition'  => $args['condition'],
			]
		);

		$this->add_responsive_control(
			"{$prefix}_padding",
			[
				'label'      => esc_html__( 'Relleno', 'consis-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem', 'custom' ],
				'selectors'  => [ $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
				'condition'  => $args['condition'],
			]
		);
	}

	/**
	 * Imprime el botón. No imprime nada si no tiene texto.
	 *
	 * @param array<string, mixed> $settings Ajustes del widget.
	 */
	protected function render_button( string $prefix, string $class, array $settings ): void {
		$text = trim( (string) ( $settings[ "{$prefix}_text" ] ?? '' ) );
		if ( '' === $text ) {
			return;
		}

		$style = (string) ( $settings[ "{$prefix}_style" ] ?? 'fill' );
		$style = in_array( $style, [ 'fill', 'outline', 'light', 'text' ], true ) ? $style : 'fill';
		$key   = "{$prefix}_attr";

		$this->add_render_attribute( $key, 'class', [ 'c-btn', 'c-btn--' . $style, $class ] );

		$link = $settings[ "{$prefix}_link" ] ?? [];
		if ( is_array( $link ) && ! empty( $link['url'] ) ) {
			$this->add_link_attributes( $key, $link );
			$tag = 'a';
		} else {
			$this->add_render_attribute( $key, 'type', 'button' );
			$tag = 'button';
		}

		printf(
			'<%1$s %2$s>%3$s</%1$s>',
			tag_escape( $tag ),
			$this->get_render_attribute_string( $key ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado por Elementor.
			esc_html( $text )
		);
	}
}
