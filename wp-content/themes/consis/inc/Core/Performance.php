<?php
/**
 * Limpieza de wp_head, emojis, embeds y CSS innecesario en el frontend.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

namespace Consis\Theme\Core;

use function Consis\Theme\is_built_with_elementor;
use function Consis\Theme\is_elementor_editing;

defined( 'ABSPATH' ) || exit;

final class Performance implements Service {

	public function register(): void {
		add_action( 'init', [ $this, 'clean_head' ] );
		add_action( 'init', [ $this, 'disable_emojis' ] );
		add_action( 'init', [ $this, 'disable_embeds' ], 9999 );
		add_action( 'wp_enqueue_scripts', [ $this, 'dequeue_unused' ], 100 );
		add_action( 'wp_enqueue_scripts', [ $this, 'jquery_to_footer' ], 1 );
		add_filter( 'emoji_svg_url', '__return_false' );
		// CSS pequeño (base del tema y widgets Consis) incrustado en <head>: menos
		// peticiones que bloquean el renderizado.
		add_filter( 'styles_inline_size_limit', static fn(): int => 60000 );
	}

	public function clean_head(): void {
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		add_filter( 'the_generator', '__return_empty_string' );
	}

	public function disable_emojis(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'tiny_mce_plugins', [ $this, 'remove_tinymce_emoji' ] );
	}

	/**
	 * @param mixed $plugins Plugins de TinyMCE.
	 * @return mixed
	 */
	public function remove_tinymce_emoji( $plugins ) {
		return is_array( $plugins ) ? array_values( array_diff( $plugins, [ 'wpemoji' ] ) ) : $plugins;
	}

	public function disable_embeds(): void {
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		// La ruta REST de oEmbed se mantiene: el editor de bloques la usa
		// como proxy para incrustar YouTube y similares en las entradas.
	}

	/**
	 * jQuery (lo exige el frontend de Elementor) va al footer y sin
	 * jquery-migrate en el frontend público: deja de bloquear el renderizado.
	 */
	public function jquery_to_footer(): void {
		$scripts = wp_scripts();
		if ( is_admin() || wp_doing_ajax() || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		foreach ( [ 'jquery', 'jquery-core', 'jquery-migrate' ] as $handle ) {
			if ( isset( $scripts->registered[ $handle ] ) ) {
				$scripts->add_data( $handle, 'group', 1 );
			}
		}

		if ( isset( $scripts->registered['jquery'] ) ) {
			$scripts->registered['jquery']->deps = array_values( array_diff( $scripts->registered['jquery']->deps, [ 'jquery-migrate' ] ) );
		}
	}

	/**
	 * Quita el JS del frontend de Elementor (~140 KB con jQuery y jQuery UI).
	 * jQuery solo se imprime si otro script lo requiere (p. ej. Fluent Forms).
	 */
	public function dequeue_elementor_js(): void {
		foreach ( [ 'elementor-frontend', 'elementor-frontend-modules', 'elementor-webpack-runtime', 'elementor-waypoints', 'jquery-ui-core', 'elementor-dialog', 'share-link', 'swiper', 'e-sticky' ] as $handle ) {
			wp_dequeue_script( $handle );
		}
	}

	public function dequeue_fluentform_editor_js(): void {
		wp_dequeue_script( 'fluentform-elementor' );
		wp_dequeue_style( 'fluentform-elementor-widget' );
	}

	/**
	 * En páginas construidas con Elementor no se usan los estilos de bloques.
	 */
	public function dequeue_unused(): void {
		wp_dequeue_script( 'wp-embed' );

		// CSS del widget nativo de Fluent Forms para Elementor: solo hace falta
		// en el editor (el formulario carga sus propios estilos al renderizarse).
		if ( ! is_elementor_editing() ) {
			wp_dequeue_style( 'fluentform-elementor-widget' );
			// Fluent Forms lo encola al registrar widgets (a veces después de este hook).
			add_action( 'wp_print_footer_scripts', [ $this, 'dequeue_fluentform_editor_js' ], 9 );
		}

		// JS del frontend de Elementor: los widgets Consis no lo necesitan (su JS
		// es propio y no depende de jQuery). Solo hace falta en el editor y en la
		// vista previa. Filtro para reactivarlo si se usa un widget nativo con JS.
		if ( ! is_elementor_editing() && ! isset( $_GET['elementor-preview'] ) && ! apply_filters( 'consis_keep_elementor_frontend_js', false ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			add_action( 'wp_print_footer_scripts', [ $this, 'dequeue_elementor_js' ], 1 );
		}

		if ( ! is_singular() || ! is_built_with_elementor( (int) get_queried_object_id() ) ) {
			return;
		}

		foreach ( [ 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles' ] as $handle ) {
			wp_dequeue_style( $handle );
		}
	}
}
