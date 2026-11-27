<?php
/**
 * Global Colors y Global Fonts del sistema Consis para el Kit de Elementor
 * (Site Settings). Se aplican con: wp consis seed-kit
 *
 * La operación es idempotente: actualiza las entradas Consis por su _id y
 * conserva cualquier color o fuente que se haya añadido a mano.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Kit;

defined( 'ABSPATH' ) || exit;

final class Defaults {

	public const FONT = 'Outfit';

	/**
	 * Colores de sistema (ids fijos de Elementor).
	 *
	 * @return array<int, array{_id: string, title: string, color: string}>
	 */
	public static function system_colors(): array {
		return [
			[ '_id' => 'primary', 'title' => 'Azul marino', 'color' => '#203669' ],
			[ '_id' => 'secondary', 'title' => 'Azul CTA', 'color' => '#335DCB' ],
			[ '_id' => 'text', 'title' => 'Texto', 'color' => '#252321' ],
			[ '_id' => 'accent', 'title' => 'Azul CTA claro', 'color' => '#3F70DD' ],
		];
	}

	/**
	 * Colores personalizados (ids estables: no cambiarlos, los usan los widgets).
	 *
	 * @return array<int, array{_id: string, title: string, color: string}>
	 */
	public static function custom_colors(): array {
		return [
			[ '_id' => 'c_green', 'title' => 'Verde Claims / Salud', 'color' => '#3BA752' ],
			[ '_id' => 'c_red', 'title' => 'Rojo Reinsurance / Riesgos', 'color' => '#C10C25' ],
			[ '_id' => 'c_gold', 'title' => 'Dorado Factory / Protección', 'color' => '#F8DC65' ],
			[ '_id' => 'c_cyan', 'title' => 'Cian Mobile / Vida', 'color' => '#0CA8CC' ],
			[ '_id' => 'c_orange', 'title' => 'Naranja Consultoría', 'color' => '#EAA646' ],
			[ '_id' => 'c_black', 'title' => 'Negro', 'color' => '#050608' ],
			[ '_id' => 'c_white', 'title' => 'Blanco', 'color' => '#FFFFFF' ],
			[ '_id' => 'c_muted', 'title' => 'Texto secundario', 'color' => '#747F87' ],
			[ '_id' => 'c_border', 'title' => 'Bordes', 'color' => '#CEDAE2' ],
			[ '_id' => 'c_surface', 'title' => 'Superficie clara', 'color' => '#F6F7FD' ],
		];
	}

	/**
	 * Fuentes de sistema (ids fijos de Elementor).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function system_typography(): array {
		return [
			self::font( 'primary', 'Títulos', '700' ),
			self::font( 'secondary', 'Subtítulos', '600' ),
			self::font( 'text', 'Cuerpo', '400', [ 18, 17, 16 ], 1.55 ),
			self::font( 'accent', 'Botones', '600', [ 16, 16, 15 ], 1 ),
		];
	}

	/**
	 * Escala tipográfica (desktop, tablet, mobile en px).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function custom_typography(): array {
		return [
			self::font( 'h1', 'H1', '700', [ 64, 48, 34 ], 1.1 ),
			self::font( 'h2', 'H2', '700', [ 48, 38, 28 ], 1.2 ),
			self::font( 'h3', 'H3', '700', [ 38, 30, 24 ], 1.2 ),
			self::font( 'h4', 'H4', '600', [ 30, 24, 20 ], 1.25 ),
			self::font( 'h5', 'H5', '600', [ 24, 20, 18 ], 1.3 ),
			self::font( 'h6', 'H6', '600', [ 20, 18, 16 ], 1.3 ),
			self::font( 'display', 'Display (hero)', '800', [ 80, 56, 40 ], 1.05 ),
			self::font( 'lead', 'Párrafo destacado', '400', [ 22, 20, 18 ], 1.5 ),
			self::font( 'small', 'Texto pequeño', '400', [ 14, 14, 13 ], 1.5 ),
			self::font( 'eyebrow', 'Etiqueta (eyebrow)', '600', [ 14, 14, 12 ], 1.2 ),
		];
	}

	/**
	 * Ajustes generales del Kit (tema de estilo) que apuntan a los globales.
	 *
	 * @return array<string, mixed>
	 */
	public static function theme_style(): array {
		return [
			'container_width' => [ 'unit' => 'px', 'size' => 1200, 'sizes' => [] ],
			'__globals__'     => [
				'body_color'        => 'globals/colors?id=text',
				'body_typography'   => 'globals/typography?id=text',
				'h1_typography'     => 'globals/typography?id=h1',
				'h2_typography'     => 'globals/typography?id=h2',
				'h3_typography'     => 'globals/typography?id=h3',
				'h4_typography'     => 'globals/typography?id=h4',
				'h5_typography'     => 'globals/typography?id=h5',
				'h6_typography'     => 'globals/typography?id=h6',
				'button_typography' => 'globals/typography?id=accent',
			],
		];
	}

	/**
	 * Fusiona los globales Consis con los ajustes actuales del Kit.
	 *
	 * @param array<string, mixed> $settings Ajustes actuales.
	 * @return array<string, mixed>
	 */
	public static function merge( array $settings ): array {
		$settings['system_colors']     = self::merge_list( $settings['system_colors'] ?? [], self::system_colors() );
		$settings['custom_colors']     = self::merge_list( $settings['custom_colors'] ?? [], self::custom_colors() );
		$settings['system_typography'] = self::merge_list( $settings['system_typography'] ?? [], self::system_typography() );
		$settings['custom_typography'] = self::merge_list( $settings['custom_typography'] ?? [], self::custom_typography() );

		$style                   = self::theme_style();
		$current_globals         = is_array( $settings['__globals__'] ?? null ) ? $settings['__globals__'] : [];
		// Sin color de enlace ni estilos de botón globales: el Kit los aplica a
		// todos los <a> y <button> y pisa los componentes Consis (tarjetas,
		// acordeones). Los enlaces de texto los colorea el tema.
		foreach ( [ 'link_normal_color', 'link_hover_color', 'button_text_color', 'button_background_color' ] as $key ) {
			unset( $current_globals[ $key ], $settings[ $key ] );
		}
		unset( $settings['button_border_radius'] );

		$settings['__globals__'] = array_merge( $current_globals, $style['__globals__'] );
		unset( $style['__globals__'] );

		return array_merge( $settings, $style );
	}

	/**
	 * Reemplaza por _id y conserva el resto.
	 *
	 * @param mixed                            $current  Lista actual.
	 * @param array<int, array<string, mixed>> $defaults Lista Consis.
	 * @return array<int, array<string, mixed>>
	 */
	private static function merge_list( $current, array $defaults ): array {
		$by_id = [];
		foreach ( is_array( $current ) ? $current : [] as $item ) {
			if ( is_array( $item ) && isset( $item['_id'] ) ) {
				$by_id[ (string) $item['_id'] ] = $item;
			}
		}
		foreach ( $defaults as $item ) {
			$by_id[ $item['_id'] ] = $item;
		}

		return array_values( $by_id );
	}

	/**
	 * Entrada de tipografía global.
	 *
	 * @param int[]|null $sizes       Tamaños [desktop, tablet, mobile] en px.
	 * @param float|null $line_height Interlineado (em).
	 * @return array<string, mixed>
	 */
	private static function font( string $id, string $title, string $weight, ?array $sizes = null, ?float $line_height = null ): array {
		$font = [
			'_id'                    => $id,
			'title'                  => $title,
			'typography_typography'  => 'custom',
			'typography_font_family' => self::FONT,
			'typography_font_weight' => $weight,
		];

		if ( null !== $sizes ) {
			[ $desktop, $tablet, $mobile ] = $sizes;

			$font['typography_font_size']        = [ 'unit' => 'px', 'size' => $desktop, 'sizes' => [] ];
			$font['typography_font_size_tablet'] = [ 'unit' => 'px', 'size' => $tablet, 'sizes' => [] ];
			$font['typography_font_size_mobile'] = [ 'unit' => 'px', 'size' => $mobile, 'sizes' => [] ];
		}

		if ( null !== $line_height ) {
			$font['typography_line_height'] = [ 'unit' => 'em', 'size' => $line_height, 'sizes' => [] ];
		}

		return $font;
	}
}
