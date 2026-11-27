<?php
/**
 * Encabezado de sección (título + subtítulo) y botón inferior, comunes a
 * casi todos los bloques del Home. Requiere que el widget use también
 * Has_Heading y Has_Button.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Traits;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

trait Has_Section {

	/**
	 * @param array{title?: string, subtitle?: string, button?: string, align?: string, tag?: string} $defaults Textos por defecto.
	 */
	protected function register_section_content( array $defaults = [] ): void {
		$defaults += [
			'title'    => '',
			'subtitle' => '',
			'button'   => '',
			'align'    => 'left',
			'tag'      => 'h2',
		];

		$this->register_heading_content( 'title', [ 'label' => esc_html__( 'Título de la sección', 'consis-core' ), 'default' => $defaults['title'], 'tag' => $defaults['tag'] ] );
		$this->register_heading_content( 'subtitle', [ 'label' => esc_html__( 'Subtítulo', 'consis-core' ), 'default' => $defaults['subtitle'], 'tag' => 'p', 'rows' => 3 ] );

		$this->add_responsive_control(
			'head_align',
			[
				'label'     => esc_html__( 'Alineación del encabezado', 'consis-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'default'   => $defaults['align'],
				'selectors' => [ '{{WRAPPER}} .c-section__head' => 'text-align: {{VALUE}};' ],
			]
		);

		$this->register_button_content( 'btn', [ 'label' => esc_html__( 'Botón inferior', 'consis-core' ), 'text' => $defaults['button'] ] );

		$this->add_responsive_control(
			'btn_align',
			[
				'label'     => esc_html__( 'Alineación del botón', 'consis-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'flex-start' => [ 'title' => esc_html__( 'Izquierda', 'consis-core' ), 'icon' => 'eicon-h-align-left' ],
					'center'     => [ 'title' => esc_html__( 'Centro', 'consis-core' ), 'icon' => 'eicon-h-align-center' ],
					'flex-end'   => [ 'title' => esc_html__( 'Derecha', 'consis-core' ), 'icon' => 'eicon-h-align-right' ],
				],
				'default'   => 'center',
				'selectors' => [ '{{WRAPPER}} .c-section__foot' => 'justify-content: {{VALUE}};' ],
			]
		);
	}

	/**
	 * @param array{title?: string, subtitle?: string} $typo Tipografías globales por defecto.
	 */
	protected function register_section_style( array $typo = [] ): void {
		$typo += [
			'title'    => 'h2',
			'subtitle' => 'text',
		];

		$this->start_controls_section(
			'section_style_head',
			[
				'label' => esc_html__( 'Encabezado y botón', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->register_heading_style( 'title', '{{WRAPPER}} .c-section__title', [ 'typography' => $typo['title'] ] );
		$this->register_heading_style( 'subtitle', '{{WRAPPER}} .c-section__subtitle', [ 'label' => esc_html__( 'Subtítulo', 'consis-core' ), 'typography' => $typo['subtitle'] ] );

		$this->add_responsive_control(
			'head_spacing',
			[
				'label'      => esc_html__( 'Espacio bajo el encabezado', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 160 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-section__head' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->register_button_style( 'btn', '{{WRAPPER}} .c-section__btn' );

		$this->end_controls_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 */
	protected function render_section_head( array $settings, string $extra = '' ): void {
		$has = '' !== trim( (string) ( $settings['title_text'] ?? '' ) . (string) ( $settings['subtitle_text'] ?? '' ) );
		if ( ! $has && '' === $extra ) {
			return;
		}

		echo '<div class="c-section__head">';
		echo '<div class="c-section__head-text">';
		$this->render_heading( 'title', 'c-section__title', $settings );
		$this->render_heading( 'subtitle', 'c-section__subtitle', $settings );
		echo '</div>';
		echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML generado por el widget.
		echo '</div>';
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 */
	protected function render_section_foot( array $settings ): void {
		if ( '' === trim( (string) ( $settings['btn_text'] ?? '' ) ) ) {
			return;
		}

		echo '<div class="c-section__foot">';
		$this->render_button( 'btn', 'c-section__btn', $settings );
		echo '</div>';
	}
}
