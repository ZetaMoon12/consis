<?php
/**
 * Widget Métricas / Contadores: tarjetas con número (prefijo/sufijo) y
 * etiqueta, con animación de conteo al entrar en pantalla.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Stats;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Card_Style;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Consis\Core\Support\Assets;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Stats extends Widget_Base {

	use Has_Card_Style;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'stats';
	}

	public function get_title(): string {
		return esc_html__( 'Métricas / Contadores', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-counter';
	}

	protected function motion_children(): string {
		return '.c-stats__item';
	}

	// AE (CAJAS): las cajas aparecen a la vez con un fundido de ~0.6 s y el contador sube en 0.67 s.
	protected function default_motion(): string {
		return 'fade';
	}

	protected function default_motion_duration(): int {
		return 600;
	}

	protected function default_motion_stagger(): int {
		return 0;
	}

	protected function runtime_depends( array $settings, bool $editor ): array {
		return ( $editor || 'yes' === ( $settings['count'] ?? 'yes' ) ) ? [ Assets::HANDLE_COUNTER ] : [];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Métricas', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'prefix', [ 'label' => esc_html__( 'Prefijo', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );
		$repeater->add_control(
			'number',
			[
				'label'   => esc_html__( 'Número', 'consis-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 100,
				'step'    => 0.1,
			]
		);
		$repeater->add_control( 'suffix', [ 'label' => esc_html__( 'Sufijo', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => '+' ] );
		$repeater->add_control(
			'label',
			[
				'label'   => esc_html__( 'Etiqueta', 'consis-core' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'default' => esc_html__( 'Etiqueta', 'consis-core' ),
			]
		);

		$this->add_control(
			'items',
			[
				'label'       => esc_html__( 'Métricas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ prefix }}}{{{ number }}}{{{ suffix }}} · {{{ label }}}',
				'default'     => [
					[ 'number' => 39, 'suffix' => '+', 'label' => 'Años de trayectoria' ],
					[ 'number' => 20, 'suffix' => '+', 'label' => 'Países con presencia' ],
					[ 'number' => 160, 'suffix' => '+', 'label' => 'Implementaciones' ],
					[ 'number' => 3, 'suffix' => '', 'label' => 'Categorías Celent XCelent' ],
				],
			]
		);

		$this->add_control(
			'count',
			[
				'label'   => esc_html__( 'Animación de conteo', 'consis-core' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'duration',
			[
				'label'     => esc_html__( 'Duración del conteo (ms)', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 670,
				'min'       => 200,
				'max'       => 6000,
				'condition' => [ 'count' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'          => esc_html__( 'Columnas', 'consis-core' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '4',
				'tablet_default' => '4',
				'mobile_default' => '2',
				'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ],
				'selectors'      => [ '{{WRAPPER}} .c-stats' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'      => esc_html__( 'Separación', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-stats' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 200, 'max' => 1600 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-stats' => 'max-width: {{SIZE}}{{UNIT}}; margin-inline: auto;' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'number_typography',
				'label'    => esc_html__( 'Número', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-stats__number',
				'global'   => [ 'default' => 'globals/typography?id=h2' ],
			]
		);

		$this->add_control(
			'number_color',
			[
				'label'     => esc_html__( 'Color del número', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-stats__number' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'label_typography',
				'label'    => esc_html__( 'Etiqueta', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-stats__label',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		$this->add_control(
			'label_color',
			[
				'label'     => esc_html__( 'Color de la etiqueta', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-stats__label' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control( 'border_grad', [ 'label' => esc_html__( 'Borde con degradado (izquierda a derecha)', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'description' => esc_html__( 'Diseño de Servicios: borde de 2 px que va de azul oscuro a azul claro.', 'consis-core' ) ] );
		$this->add_control( 'border_grad_from', [ 'label' => esc_html__( 'Borde: color izquierdo', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-stats' => '--stats-bg-from: {{VALUE}};' ], 'condition' => [ 'border_grad' => 'yes' ] ] );
		$this->add_control( 'border_grad_to', [ 'label' => esc_html__( 'Borde: color derecho', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-stats' => '--stats-bg-to: {{VALUE}};' ], 'condition' => [ 'border_grad' => 'yes' ] ] );

		$this->register_card_style( 'item', '{{WRAPPER}} .c-stats__item', [ 'hover' => false ] );

		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
