<?php
/**
 * Fuente Outfit local (WOFF2): @font-face, preload y registro en Elementor.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

namespace Consis\Theme\Core;

use function Consis\Theme\uri;

defined( 'ABSPATH' ) || exit;

final class Fonts implements Service {

	public const FAMILY = 'Outfit';

	/** Grupo propio en el selector de fuentes de Elementor. */
	public const ELEMENTOR_GROUP = 'consis';

	/**
	 * Pesos disponibles => archivo.
	 */
	private const WEIGHTS = [
		400 => 'assets/fonts/outfit/outfit-400.woff2',
		600 => 'assets/fonts/outfit/outfit-600.woff2',
		700 => 'assets/fonts/outfit/outfit-700.woff2',
		800 => 'assets/fonts/outfit/outfit-800.woff2',
	];

	/**
	 * Pesos que se precargan (los del primer pantallazo: texto y títulos).
	 */
	private const PRELOAD = [ 400, 700 ];

	public function register(): void {
		add_action( 'wp_head', [ $this, 'preload' ], 2 );
		add_action( 'wp_head', [ $this, 'print_font_face' ], 3 );
		add_action( 'admin_head', [ $this, 'print_font_face' ] );

		add_filter( 'elementor/fonts/groups', [ $this, 'elementor_groups' ] );
		add_filter( 'elementor/fonts/additional_fonts', [ $this, 'elementor_fonts' ] );
	}

	public function preload(): void {
		foreach ( self::PRELOAD as $weight ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( uri( self::WEIGHTS[ $weight ] ) )
			);
		}
	}

	public function print_font_face(): void {
		echo "<style id=\"consis-fonts\">\n" . self::font_face_css() . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generado con URLs escapadas.
	}

	/**
	 * Reglas @font-face con font-display: swap.
	 */
	public static function font_face_css(): string {
		$css = '';
		foreach ( self::WEIGHTS as $weight => $file ) {
			$css .= sprintf(
				"@font-face{font-family:'%s';font-style:normal;font-weight:%d;font-display:swap;src:url('%s') format('woff2');}\n",
				self::FAMILY,
				$weight,
				esc_url( uri( $file ) )
			);
		}

		return $css;
	}

	/**
	 * @param mixed $groups Grupos de fuentes de Elementor.
	 * @return mixed
	 */
	public function elementor_groups( $groups ) {
		if ( ! is_array( $groups ) ) {
			return $groups;
		}

		return [ self::ELEMENTOR_GROUP => __( 'Consis (local)', 'consis' ) ] + $groups;
	}

	/**
	 * @param mixed $fonts Fuentes adicionales (familia => grupo).
	 * @return mixed
	 */
	public function elementor_fonts( $fonts ) {
		if ( ! is_array( $fonts ) ) {
			$fonts = [];
		}

		$fonts[ self::FAMILY ] = self::ELEMENTOR_GROUP;

		return $fonts;
	}
}
