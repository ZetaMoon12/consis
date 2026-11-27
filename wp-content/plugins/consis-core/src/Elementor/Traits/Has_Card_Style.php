<?php
/**
 * Controles compartidos de una tarjeta/caja: fondo, borde, radio, sombra
 * y relleno (responsive), con pestañas normal y hover.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Traits;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

defined( 'ABSPATH' ) || exit;

trait Has_Card_Style {

	/**
	 * @param array{label?: string, hover?: bool, padding?: bool, condition?: array<string,mixed>} $args Opciones.
	 */
	protected function register_card_style( string $prefix, string $selector, array $args = [] ): void {
		$args += [
			'label'     => esc_html__( 'Tarjeta', 'consis-core' ),
			'hover'     => true,
			'padding'   => true,
			'condition' => [],
		];

		$this->add_control(
			"{$prefix}_card_heading",
			[
				'label'     => $args['label'],
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $args['condition'],
			]
		);

		$states = $args['hover'] ? [ 'normal', 'hover' ] : [ 'normal' ];

		if ( $args['hover'] ) {
			$this->start_controls_tabs( "{$prefix}_card_tabs", [ 'condition' => $args['condition'] ] );
		}

		foreach ( $states as $state ) {
			$target = 'hover' === $state ? $selector . ':hover' : $selector;

			if ( $args['hover'] ) {
				$this->start_controls_tab(
					"{$prefix}_card_tab_{$state}",
					[ 'label' => 'normal' === $state ? esc_html__( 'Normal', 'consis-core' ) : esc_html__( 'Hover', 'consis-core' ) ]
				);
			}

			$this->add_group_control(
				Group_Control_Background::get_type(),
				[
					'name'      => "{$prefix}_card_{$state}_bg",
					'types'     => [ 'classic', 'gradient' ],
					'exclude'   => [ 'image' ],
					'selector'  => $target,
					'condition' => $args['hover'] ? [] : $args['condition'],
				]
			);

			$this->add_group_control(
				Group_Control_Border::get_type(),
				[
					'name'      => "{$prefix}_card_{$state}_border",
					'selector'  => $target,
					'condition' => $args['hover'] ? [] : $args['condition'],
				]
			);

			$this->add_group_control(
				Group_Control_Box_Shadow::get_type(),
				[
					'name'      => "{$prefix}_card_{$state}_shadow",
					'selector'  => $target,
					'condition' => $args['hover'] ? [] : $args['condition'],
				]
			);

			if ( $args['hover'] ) {
				$this->end_controls_tab();
			}
		}

		if ( $args['hover'] ) {
			$this->end_controls_tabs();
		}

		$this->add_responsive_control(
			"{$prefix}_card_radius",
			[
				'label'      => esc_html__( 'Radio', 'consis-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'custom' ],
				'selectors'  => [ $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
				'condition'  => $args['condition'],
			]
		);

		if ( $args['padding'] ) {
			$this->add_responsive_control(
				"{$prefix}_card_padding",
				[
					'label'      => esc_html__( 'Relleno', 'consis-core' ),
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => [ 'px', 'em', 'rem', '%', 'custom' ],
					'selectors'  => [ $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
					'condition'  => $args['condition'],
				]
			);
		}
	}
}
