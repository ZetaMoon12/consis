<?php
/**
 * Widget Grid de íconos circulares: círculos con imagen, icono o solo texto
 * (ramos de un core, etapas de un ciclo), con etiqueta dentro o debajo y
 * segunda fila desplazada opcional (tipo panal).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Icon_Circles;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Icon_Circles extends Widget_Base {

	use Has_Heading;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'icon-circles';
	}

	public function get_title(): string {
		return esc_html__( 'Grid de íconos circulares', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-circle-o';
	}

	protected function motion_children(): string {
		return '.c-circles__item';
	}

	/**
	 * El JS propio solo hace falta en el modo "moneda en video" (o en el editor).
	 *
	 * @param array<string, mixed> $settings Ajustes guardados.
	 */
	protected function needs_own_script( array $settings, bool $editor ): bool {
		return $editor || 'yes' === ( $settings['coin_mode'] ?? '' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Círculos', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'tag' => 'h3' ] );

		$repeater = new Repeater();
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Imagen (círculo ya dibujado)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$repeater->add_control( 'icon', [ 'label' => esc_html__( 'Icono (si no hay imagen)', 'consis-core' ), 'type' => Controls_Manager::ICONS ] );
		$repeater->add_control( 'coin_webm', [ 'label' => esc_html__( 'Moneda en video: WebM (con alfa)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'video' ], 'separator' => 'before' ] );
		$repeater->add_control( 'coin_alpha_mp4', [ 'label' => esc_html__( 'Moneda en video: MP4 alfa apilado (Safari)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'video' ] ] );
		$repeater->add_control( 'coin_poster', [ 'label' => esc_html__( 'Moneda en video: póster (primer fotograma)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image' ] ] );
		$repeater->add_control( 'coin_start', [ 'label' => esc_html__( 'Moneda en video: segundo de inicio de su giro', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'step' => 0.001, 'description' => esc_html__( 'Orden y cadencia de los giros (en After Effects: 0.733, 3.067…). Se normaliza al primero.', 'consis-core' ) ] );
		$repeater->add_control( 'label', [ 'label' => esc_html__( 'Etiqueta', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Etiqueta', 'consis-core' ) ] );

		$this->add_control(
			'items',
			[
				'label'       => esc_html__( 'Círculos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ label }}}',
				'default'     => [ [ 'label' => 'Uno' ], [ 'label' => 'Dos' ], [ 'label' => 'Tres' ] ],
			]
		);

		$this->add_control(
			'label_position',
			[
				'label'   => esc_html__( 'Etiqueta', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'below',
				'options' => [
					'below'  => esc_html__( 'Debajo del círculo', 'consis-core' ),
					'inside' => esc_html__( 'Dentro del círculo', 'consis-core' ),
					'hidden' => esc_html__( 'Solo texto accesible (oculta)', 'consis-core' ),
				],
			]
		);

		$this->add_responsive_control(
			'per_row',
			[
				'label'          => esc_html__( 'Círculos por fila', 'consis-core' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 4,
				'tablet_default' => 4,
				'mobile_default' => 2,
				'selectors'      => [ '{{WRAPPER}} .c-circles' => '--circles-per-row: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'coin_mode',
			[
				'label'       => esc_html__( 'Moneda en video (giran de una en una)', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => esc_html__( 'Cada círculo usa su video; el JS los reproduce uno a uno en bucle al entrar en pantalla. La etiqueta se conserva como texto accesible.', 'consis-core' ),
			]
		);
		$this->add_control( 'coin_mobile', [ 'label' => esc_html__( 'Animar monedas en móvil', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => [ 'coin_mode' => 'yes' ] ] );
		$this->add_control( 'stagger_rows', [ 'label' => esc_html__( 'Segunda fila desplazada (panal)', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );

		$this->add_responsive_control(
			'size',
			[
				'label'      => esc_html__( 'Diámetro', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 60, 'max' => 260 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-circles' => '--circle-size: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 280, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-circles' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Estilo', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-circles__title', [ 'typography' => 'secondary' ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'label_typography', 'label' => esc_html__( 'Etiquetas', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-circles__label', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );
		$this->add_control( 'label_color', [ 'label' => esc_html__( 'Color de las etiquetas', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-circles__label' => 'color: {{VALUE}};' ] ] );
		$this->add_control( 'circle_c1', [ 'label' => esc_html__( 'Color 1 del círculo (sin imagen)', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-circles' => '--circle-c1: {{VALUE}};' ] ] );
		$this->add_control( 'circle_c2', [ 'label' => esc_html__( 'Color 2 del círculo', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-circles' => '--circle-c2: {{VALUE}};' ] ] );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
