<?php
/**
 * Sobrescribe el tema de color de la página solo para este widget.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Traits;

use Consis\Core\Elementor\PageSettings\ThemeColor;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

trait Has_Theme_Color {

	protected function register_theme_color_section(): void {
		$this->start_controls_section(
			'consis_widget_theme_section',
			[
				'label' => esc_html__( 'Tema de color', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'consis_widget_theme',
			[
				'label'                => esc_html__( 'Tema de color', 'consis-core' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '',
				'options'              => [ '' => esc_html__( 'Heredar de la página', 'consis-core' ) ] + ThemeColor::options(),
				'selectors_dictionary' => ThemeColor::dictionary(),
				'selectors'            => [ '{{WRAPPER}}' => '{{VALUE}}' ],
			]
		);

		$vars = [
			'consis_widget_accent'      => [ esc_html__( 'Acento', 'consis-core' ), '--c-accent' ],
			'consis_widget_accent_2'    => [ esc_html__( 'Acento claro', 'consis-core' ), '--c-accent-2' ],
			'consis_widget_accent_deep' => [ esc_html__( 'Acento oscuro', 'consis-core' ), '--c-accent-deep' ],
			'consis_widget_glow'        => [ esc_html__( 'Brillo', 'consis-core' ), '--c-glow' ],
		];

		foreach ( $vars as $id => [ $label, $var ] ) {
			$this->add_control(
				$id,
				[
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'alpha'     => true,
					'condition' => [ 'consis_widget_theme' => 'custom' ],
					'selectors' => [ '{{WRAPPER}}' => $var . ': {{VALUE}};' ],
				]
			);
		}

		$this->end_controls_section();
	}
}
