<?php
/**
 * Pestaña "Animación": revelado al hacer scroll. Emite data-attributes que
 * lee el runtime consis-motion (GSAP + ScrollTrigger cargados bajo demanda).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Traits;

use Consis\Core\Elementor\Manager;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

trait Has_Reveal_Animation {

	/**
	 * Animación por defecto del widget (none en el hero para no retrasar el LCP).
	 */
	protected function default_motion(): string {
		return 'slide-up';
	}

	/**
	 * Duración por defecto (ms) de la animación de entrada.
	 */
	protected function default_motion_duration(): int {
		return 800;
	}

	/**
	 * Cascada por defecto (ms) entre los hijos animados.
	 */
	protected function default_motion_stagger(): int {
		return 90;
	}

	/**
	 * Selector CSS de los hijos que se animan en cascada ('' = sin cascada).
	 */
	protected function motion_children(): string {
		return '';
	}

	protected function register_motion_section(): void {
		$this->start_controls_section(
			'consis_motion_section',
			[
				'label' => esc_html__( 'Animación de entrada', 'consis-core' ),
				'tab'   => Manager::TAB_ANIMATION,
			]
		);

		$this->add_control(
			'consis_motion',
			[
				'label'   => esc_html__( 'Tipo', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $this->default_motion(),
				'options' => [
					'none'     => esc_html__( 'Ninguna', 'consis-core' ),
					'fade'     => esc_html__( 'Fundido', 'consis-core' ),
					'slide-up' => esc_html__( 'Deslizar hacia arriba', 'consis-core' ),
					'slide-left'  => esc_html__( 'Entrar desde la derecha', 'consis-core' ),
					'slide-right' => esc_html__( 'Entrar desde la izquierda', 'consis-core' ),
					'zoom'        => esc_html__( 'Acercar', 'consis-core' ),
					'blur'     => esc_html__( 'Desenfoque', 'consis-core' ),
					'assemble' => esc_html__( 'Armar (cada elemento desde una dirección)', 'consis-core' ),
				],
			]
		);

		$on = [ 'consis_motion!' => 'none' ];

		$this->add_control(
			'consis_motion_duration',
			[
				'label'      => esc_html__( 'Duración (ms)', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'ms' ],
				'range'      => [ 'ms' => [ 'min' => 100, 'max' => 3000, 'step' => 50 ] ],
				'default'    => [ 'unit' => 'ms', 'size' => $this->default_motion_duration() ],
				'condition'  => $on,
			]
		);

		$this->add_control(
			'consis_motion_delay',
			[
				'label'      => esc_html__( 'Retardo (ms)', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'ms' ],
				'range'      => [ 'ms' => [ 'min' => 0, 'max' => 3000, 'step' => 50 ] ],
				'default'    => [ 'unit' => 'ms', 'size' => 0 ],
				'condition'  => $on,
			]
		);

		if ( '' !== $this->motion_children() ) {
			$this->add_control(
				'consis_motion_stagger',
				[
					'label'      => esc_html__( 'Cascada entre elementos (ms)', 'consis-core' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'ms' ],
					'range'      => [ 'ms' => [ 'min' => 0, 'max' => 600, 'step' => 10 ] ],
					'default'    => [ 'unit' => 'ms', 'size' => $this->default_motion_stagger() ],
					'description' => esc_html__( '0 = el bloque entra completo.', 'consis-core' ),
					'condition'  => $on,
				]
			);
		}

		$this->add_control(
			'consis_motion_mobile',
			[
				'label'     => esc_html__( 'Animar en mobile', 'consis-core' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => $on,
			]
		);

		$this->add_control(
			'consis_motion_note',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Lo que ya se ve al cargar la página no se anima (protege el LCP). Con "reducir movimiento" activo en el sistema no hay animaciones.', 'consis-core' ),
				'content_classes' => 'elementor-descriptor',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 */
	protected function motion_is_active( array $settings ): bool {
		$type = (string) ( $settings['consis_motion'] ?? $this->default_motion() );

		return '' !== $type && 'none' !== $type;
	}

	/**
	 * Data-attributes de la animación (vacío si está desactivada).
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, string>
	 */
	protected function motion_attributes( array $settings ): array {
		if ( ! $this->motion_is_active( $settings ) ) {
			return [];
		}

		$type = (string) $settings['consis_motion'];
		$type = in_array( $type, [ 'fade', 'slide-up', 'slide-left', 'slide-right', 'zoom', 'blur', 'assemble' ], true ) ? $type : 'fade';

		$attrs = [
			'data-motion'          => $type,
			'data-motion-duration' => (string) (int) ( $settings['consis_motion_duration']['size'] ?? $this->default_motion_duration() ),
			'data-motion-delay'    => (string) (int) ( $settings['consis_motion_delay']['size'] ?? 0 ),
		];

		$stagger = (int) ( $settings['consis_motion_stagger']['size'] ?? 0 );
		if ( '' !== $this->motion_children() && $stagger > 0 ) {
			$attrs['data-motion-children'] = $this->motion_children();
			$attrs['data-motion-stagger']  = (string) $stagger;
		}

		if ( 'yes' !== ( $settings['consis_motion_mobile'] ?? 'yes' ) ) {
			$attrs['data-motion-mobile'] = 'off';
		}

		return $attrs;
	}
}
