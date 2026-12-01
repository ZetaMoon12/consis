<?php
/**
 * Ilustración animada pequeña (video con alfa) fuera de Has_Media: tarjetas,
 * resultados de casos, etc. Genera el mismo marcado que el trait, de modo que
 * el cargador consis-lottie (lottie-loader.js) lo reproduce al entrar en
 * pantalla, lo pausa fuera de ella, usa el MP4 de alfa apilado en Safari y
 * deja solo el póster con prefers-reduced-motion o ahorro de datos.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Support;

defined( 'ABSPATH' ) || exit;

final class Inline_Video {

	/**
	 * Adjuntos (id) del video, el MP4 alfa y el póster de un ítem, o null si no hay video.
	 *
	 * @return array{webm:string,alpha:string,poster:string,ratio:float}|null
	 */
	public static function from_ids( int $webm, int $alpha, int $poster ): ?array {
		$webm_url  = $webm ? (string) wp_get_attachment_url( $webm ) : '';
		$alpha_url = $alpha ? (string) wp_get_attachment_url( $alpha ) : '';
		if ( '' === $webm_url && '' === $alpha_url ) {
			return null;
		}
		$ratio = 1.0;
		$meta  = $poster ? wp_get_attachment_metadata( $poster ) : [];
		if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			$ratio = (float) $meta['width'] / (float) $meta['height'];
		}

		return [
			'webm'   => $webm_url,
			'alpha'  => $alpha_url,
			'poster' => $poster ? (string) wp_get_attachment_url( $poster ) : '',
			'ratio'  => $ratio,
		];
	}

	/**
	 * Imprime el video.
	 *
	 * @param array{webm:string,alpha:string,poster:string,ratio:float} $v     Datos de from_ids().
	 * @param string                                                    $class Clases extra del contenedor.
	 * @param string                                                    $style Estilo en línea (ya sin escapar).
	 * @param bool                                                      $still_mobile Solo póster en móvil.
	 */
	public static function render( array $v, string $class = '', string $style = '', bool $still_mobile = false ): void {
		$sources = '';
		if ( '' !== $v['webm'] ) {
			$sources .= '<source data-src="' . esc_url( $v['webm'] ) . '" type="video/webm">';
		}
		printf(
			'<span class="c-media c-media--video c-inline-video %1$s"%2$s%3$s><video data-consis-video muted loop playsinline preload="none" aria-hidden="true" tabindex="-1"%4$s%5$s>%6$s</video></span>',
			esc_attr( $class ),
			'' !== $style ? ' style="' . esc_attr( $style ) . '"' : '',
			$still_mobile ? ' data-still-mobile="1"' : '',
			'' !== $v['poster'] ? ' poster="' . esc_url( $v['poster'] ) . '"' : '',
			'' !== $v['alpha'] ? ' data-alpha-mp4="' . esc_url( $v['alpha'] ) . '"' : '',
			$sources // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con esc_url.
		);
	}
}
