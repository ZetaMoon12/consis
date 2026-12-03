<?php
/**
 * Ajuste de página "Tarjeta flotante de solución" (Ajustes de página de Elementor).
 *
 * Al activarlo, el <body> recibe la clase consis-float-card: en escritorio
 * (> 1024 px) el contenido de todas las secciones se limita a la columna
 * izquierda del contenedor y el widget Problema muestra su tarjeta lateral
 * (sectores, proof points y botón) fija a la derecha, desde la sección
 * "Problema" hasta justo antes del footer. Ver widgets/Problem/problem.js.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\PageSettings;

use Elementor\Controls_Manager;
use Elementor\Core\Base\Document;

defined( 'ABSPATH' ) || exit;

final class FloatCard {

	public const CONTROL    = 'consis_float_card';
	public const BODY_CLASS = 'consis-float-card';

	/** Internas de Soluciones (hijas de /soluciones/): textos alineados a la izquierda por decisión del cliente. */
	public const INNER_CLASS = 'consis-solution-inner';

	/** Internas de Plataforma (hijas de /plataforma/): mismas reglas móviles que Soluciones. */
	public const PLATFORM_CLASS = 'consis-platform-inner';

	/** @var array<int, bool> */
	private static array $cache = [];

	public function register(): void {
		add_action( 'elementor/documents/register_controls', [ $this, 'register_controls' ] );
		add_filter( 'body_class', [ $this, 'body_class' ] );
	}

	/**
	 * ¿La página actual tiene activada la tarjeta flotante? Se usa en el
	 * frontend y en el editor (documento que se está editando o mostrando).
	 */
	public static function is_active( int $post_id = 0 ): bool {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}

		if ( $post_id <= 0 ) {
			$post_id = (int) get_queried_object_id();
		}
		if ( $post_id <= 0 ) {
			$post_id = (int) get_the_ID();
		}
		if ( $post_id <= 0 ) {
			return false;
		}

		if ( ! isset( self::$cache[ $post_id ] ) ) {
			$document = \Elementor\Plugin::$instance->documents->get( $post_id );

			self::$cache[ $post_id ] = $document instanceof Document && 'yes' === $document->get_settings( self::CONTROL );
		}

		return self::$cache[ $post_id ];
	}

	public function register_controls( Document $document ): void {
		if ( 'kit' === $document::get_type() ) {
			return;
		}

		$document->start_controls_section(
			'consis_float_card_section',
			[
				'label' => esc_html__( 'Consis · Tarjeta flotante de solución', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			]
		);

		$document->add_control(
			self::CONTROL,
			[
				'label'        => esc_html__( 'Tarjeta flotante a la derecha', 'consis-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => esc_html__( 'Solo escritorio. El contenido de las secciones queda a la izquierda y la tarjeta del widget "Problema" (sectores, proof points y botón) se fija a la derecha desde esa sección hasta el footer. En móvil y tablet se oculta.', 'consis-core' ),
			]
		);

		$document->end_controls_section();
	}

	/**
	 * @param mixed $classes Clases del body.
	 * @return mixed
	 */
	public function body_class( $classes ) {
		// Raíz de Plataforma y Acsel Suite: mismo diseño de hero (texto ancho, globo grande). Se identifica por slug, no por ID.
		if ( is_array( $classes ) && is_singular( 'page' ) ) {
			$consis_post = (int) get_queried_object_id();
			$consis_slug = (string) get_post_field( 'post_name', $consis_post );
			$consis_par  = (int) get_post_field( 'post_parent', $consis_post );
			if ( ( 'plataforma' === $consis_slug && ! $consis_par ) || ( 'acsel-suite' === $consis_slug && $consis_par && 'plataforma' === get_post_field( 'post_name', $consis_par ) ) ) {
				$classes[] = 'consis-platform-suite';
			}
		}

		if ( is_array( $classes ) && is_singular() && self::is_active( (int) get_queried_object_id() ) ) {
			$classes[] = self::BODY_CLASS;

			$parent = get_post_field( 'post_parent', (int) get_queried_object_id() );
			if ( $parent && 'soluciones' === get_post_field( 'post_name', (int) $parent ) ) {
				$classes[] = self::INNER_CLASS;
			} elseif ( $parent && 'plataforma' === get_post_field( 'post_name', (int) $parent ) ) {
				$classes[] = self::PLATFORM_CLASS;
			}
		}

		return $classes;
	}
}
