<?php
/**
 * Tipos de contenido públicos: Casos de éxito, Eventos y Reportes, con las
 * taxonomías País y Ramo para los casos.
 *
 * Las plantillas single/archive viven en el tema (templates/single-*.php).
 * Los listados principales son páginas de Elementor con los widgets Listado
 * de casos y Tarjetas de recursos.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Content;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Post_Types implements Service {

	public const CASE     = 'consis_case';
	public const EVENT    = 'consis_event';
	public const REPORT   = 'consis_report';
	public const COUNTRY  = 'consis_country';
	public const LINE     = 'consis_line';

	public function register(): void {
		add_action( 'init', [ $this, 'register_taxonomies' ], 4 );
		add_action( 'init', [ $this, 'register_types' ], 5 );
		add_filter( 'enter_title_here', [ $this, 'title_placeholder' ], 10, 2 );
	}

	public function register_types(): void {
		register_post_type(
			self::CASE,
			[
				'labels'        => self::labels( __( 'Casos de éxito', 'consis-core' ), __( 'Caso de éxito', 'consis-core' ), __( 'caso', 'consis-core' ) ),
				'public'        => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-awards',
				'menu_position' => 21,
				'supports'      => [ 'title', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ],
				'has_archive'   => 'casos',
				'rewrite'       => [ 'slug' => 'casos', 'with_front' => false ],
			]
		);

		register_post_type(
			self::EVENT,
			[
				'labels'        => self::labels( __( 'Eventos', 'consis-core' ), __( 'Evento', 'consis-core' ), __( 'evento', 'consis-core' ) ),
				'public'        => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-calendar-alt',
				'menu_position' => 22,
				'supports'      => [ 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ],
				'has_archive'   => false,
				'rewrite'       => [ 'slug' => 'evento', 'with_front' => false ],
			]
		);

		register_post_type(
			self::REPORT,
			[
				'labels'        => self::labels( __( 'Reportes', 'consis-core' ), __( 'Reporte', 'consis-core' ), __( 'reporte', 'consis-core' ) ),
				'public'        => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-media-document',
				'menu_position' => 23,
				'supports'      => [ 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ],
				'has_archive'   => false,
				'rewrite'       => [ 'slug' => 'reporte', 'with_front' => false ],
			]
		);

	}

	/**
	 * Las taxonomías se registran antes que el CPT: sus reglas (casos/pais/…)
	 * deben preceder a las del tipo casos/{slug}.
	 */
	public function register_taxonomies(): void {
		register_taxonomy(
			self::COUNTRY,
			[ self::CASE ],
			[
				'labels'            => [
					'name'          => __( 'Países', 'consis-core' ),
					'singular_name' => __( 'País', 'consis-core' ),
					'add_new_item'  => __( 'Añadir país', 'consis-core' ),
				],
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => [ 'slug' => 'casos/pais', 'with_front' => false ],
			]
		);

		register_taxonomy(
			self::LINE,
			[ self::CASE ],
			[
				'labels'            => [
					'name'          => __( 'Ramos', 'consis-core' ),
					'singular_name' => __( 'Ramo', 'consis-core' ),
					'add_new_item'  => __( 'Añadir ramo', 'consis-core' ),
				],
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => [ 'slug' => 'casos/ramo', 'with_front' => false ],
			]
		);
	}

	/**
	 * @return array<string, string>
	 */
	private static function labels( string $plural, string $singular, string $noun ): array {
		return [
			'name'               => $plural,
			'singular_name'      => $singular,
			/* translators: %s: nombre del tipo en minúscula. */
			'add_new'            => sprintf( __( 'Añadir %s', 'consis-core' ), $noun ),
			/* translators: %s: nombre del tipo en minúscula. */
			'add_new_item'       => sprintf( __( 'Añadir %s', 'consis-core' ), $noun ),
			/* translators: %s: nombre del tipo en minúscula. */
			'edit_item'          => sprintf( __( 'Editar %s', 'consis-core' ), $noun ),
			/* translators: %s: nombre del tipo en minúscula. */
			'view_item'          => sprintf( __( 'Ver %s', 'consis-core' ), $noun ),
			/* translators: %s: nombre del tipo en plural. */
			'search_items'       => sprintf( __( 'Buscar %s', 'consis-core' ), strtolower( $plural ) ),
			'not_found'          => __( 'No hay elementos.', 'consis-core' ),
			'all_items'          => $plural,
			'menu_name'          => $plural,
		];
	}

	/**
	 * @param string   $text Texto por defecto.
	 * @param \WP_Post $post Entrada.
	 */
	public function title_placeholder( $text, $post ) {
		if ( self::CASE === $post->post_type ) {
			return __( 'Nombre del cliente (p. ej. Interseguro)', 'consis-core' );
		}

		return $text;
	}
}
