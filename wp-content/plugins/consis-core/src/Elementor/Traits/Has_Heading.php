<?php
/**
 * Controles compartidos de un texto/título: contenido, etiqueta HTML,
 * tipografía y color (con globales por defecto), todo responsive.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Traits;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

trait Has_Heading {

	/**
	 * Controles de contenido.
	 *
	 * @param array{label?: string, default?: string, tag?: string, rows?: int, wysiwyg?: bool, tags?: array<string,string>} $args Opciones.
	 */
	protected function register_heading_content( string $prefix, array $args = [] ): void {
		$args += [
			'label'   => esc_html__( 'Título', 'consis-core' ),
			'default' => '',
			'tag'     => 'h2',
			'rows'    => 2,
			'wysiwyg' => false,
			'tags'    => [],
		];

		$this->add_control(
			"{$prefix}_text",
			[
				'label'       => $args['label'],
				'type'        => $args['wysiwyg'] ? Controls_Manager::WYSIWYG : Controls_Manager::TEXTAREA,
				'rows'        => $args['rows'],
				'default'     => $args['default'],
				'dynamic'     => [ 'active' => true ],
				'label_block' => true,
				'description' => $args['wysiwyg'] ? '' : esc_html__( 'Admite <br>, <strong>, <em> y <span class="text-gradient">.', 'consis-core' ),
			]
		);

		$tags = $args['tags'] ?: [
			'h1'   => 'H1',
			'h2'   => 'H2',
			'h3'   => 'H3',
			'h4'   => 'H4',
			'h5'   => 'H5',
			'h6'   => 'H6',
			'p'    => 'p',
			'div'  => 'div',
			'span' => 'span',
		];

		$this->add_control(
			"{$prefix}_tag",
			[
				'label'   => esc_html__( 'Etiqueta HTML', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $args['tag'],
				'options' => $tags,
			]
		);
	}

	/**
	 * Controles de estilo.
	 *
	 * @param array{label?: string, typography?: string, color?: string, spacing?: bool, align?: bool} $args
	 *        typography: id de tipografía global (h1, h2, text, lead…); color: id de color global.
	 */
	protected function register_heading_style( string $prefix, string $selector, array $args = [] ): void {
		$args += [
			'label'      => esc_html__( 'Título', 'consis-core' ),
			'typography' => 'primary',
			'color'      => '',
			'spacing'    => true,
			'align'      => false,
		];

		$this->add_control(
			"{$prefix}_style_heading",
			[
				'label'     => $args['label'],
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => "{$prefix}_typography",
				'selector' => $selector,
				'global'   => [ 'default' => 'globals/typography?id=' . $args['typography'] ],
			]
		);

		$color = [
			'label'     => esc_html__( 'Color', 'consis-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $selector => 'color: {{VALUE}};' ],
		];
		if ( '' !== $args['color'] ) {
			$color['global'] = [ 'default' => 'globals/colors?id=' . $args['color'] ];
		}
		$this->add_control( "{$prefix}_color", $color );

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			[
				'name'     => "{$prefix}_text_shadow",
				'selector' => $selector,
			]
		);

		if ( $args['align'] ) {
			$this->add_responsive_control(
				"{$prefix}_align",
				[
					'label'     => esc_html__( 'Alineación', 'consis-core' ),
					'type'      => Controls_Manager::CHOOSE,
					'options'   => self::align_options(),
					'selectors' => [ $selector => 'text-align: {{VALUE}};' ],
				]
			);
		}

		$this->add_responsive_control(
			"{$prefix}_max_width",
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'ch', 'custom' ],
				'range'      => [
					'px' => [ 'min' => 100, 'max' => 1600 ],
					'ch' => [ 'min' => 10, 'max' => 120 ],
				],
				'selectors'  => [ $selector => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		if ( $args['spacing'] ) {
			$this->add_responsive_control(
				"{$prefix}_spacing",
				[
					'label'      => esc_html__( 'Espacio inferior', 'consis-core' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'px', 'em', 'rem', 'custom' ],
					'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
					'selectors'  => [ $selector => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
				]
			);
		}
	}

	/**
	 * Imprime el texto con su etiqueta. No imprime nada si está vacío.
	 *
	 * @param array<string, mixed> $settings Ajustes del widget.
	 */
	protected function render_heading( string $prefix, string $class, array $settings ): void {
		$text = (string) ( $settings[ "{$prefix}_text" ] ?? '' );
		if ( '' === trim( $text ) ) {
			return;
		}

		$tag = self::safe_tag( (string) ( $settings[ "{$prefix}_tag" ] ?? 'h2' ) );

		printf(
			'<%1$s class="%2$s">%3$s</%1$s>',
			tag_escape( $tag ),
			esc_attr( $class ),
			wp_kses( $text, self::inline_html() )
		);
	}

	/**
	 * Etiquetas permitidas para el título.
	 */
	protected static function safe_tag( string $tag ): string {
		return in_array( $tag, [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ], true ) ? $tag : 'div';
	}

	/**
	 * HTML en línea permitido en títulos y textos cortos.
	 *
	 * @return array<string, array<string, bool>>
	 */
	protected static function inline_html(): array {
		return [
			'br'     => [],
			'strong' => [],
			'b'      => [],
			'em'     => [],
			'i'      => [],
			'span'   => [ 'class' => true ],
			'a'      => [
				'href'   => true,
				'target' => true,
				'rel'    => true,
			],
		];
	}

	/**
	 * Opciones de alineación de texto.
	 *
	 * @return array<string, array{title: string, icon: string}>
	 */
	protected static function align_options(): array {
		return [
			'left'   => [
				'title' => esc_html__( 'Izquierda', 'consis-core' ),
				'icon'  => 'eicon-text-align-left',
			],
			'center' => [
				'title' => esc_html__( 'Centro', 'consis-core' ),
				'icon'  => 'eicon-text-align-center',
			],
			'right'  => [
				'title' => esc_html__( 'Derecha', 'consis-core' ),
				'icon'  => 'eicon-text-align-right',
			],
		];
	}
}
