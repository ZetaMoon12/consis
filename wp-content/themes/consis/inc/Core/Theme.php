<?php
/**
 * Soportes del tema, menús, tamaños de imagen y jerarquía de plantillas.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

namespace Consis\Theme\Core;

defined( 'ABSPATH' ) || exit;

final class Theme implements Service {

	/**
	 * Tipos de plantilla que se buscan primero en templates/.
	 */
	private const TEMPLATE_TYPES = [
		'404', 'archive', 'attachment', 'author', 'category', 'date', 'embed',
		'frontpage', 'home', 'index', 'page', 'paged', 'privacypolicy', 'search',
		'single', 'singular', 'tag', 'taxonomy',
	];

	public function register(): void {
		add_action( 'after_setup_theme', [ $this, 'setup' ] );

		foreach ( self::TEMPLATE_TYPES as $type ) {
			add_filter( "{$type}_template_hierarchy", [ $this, 'prefer_templates_dir' ] );
		}
	}

	public function setup(): void {
		$GLOBALS['content_width'] = 1200;

		load_theme_textdomain( 'consis', get_template_directory() . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support(
			'html5',
			[ 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ]
		);
		add_theme_support(
			'custom-logo',
			[
				'height'      => 64,
				'width'       => 240,
				'flex-height' => true,
				'flex-width'  => true,
			]
		);

		register_nav_menus(
			[
				'primary'      => __( 'Menú principal', 'consis' ),
				'footer_col_1' => __( 'Footer · columna 1', 'consis' ),
				'footer_col_2' => __( 'Footer · columna 2', 'consis' ),
				'footer_col_3' => __( 'Footer · columna 3', 'consis' ),
				'footer_col_4' => __( 'Footer · columna 4', 'consis' ),
				'footer_legal' => __( 'Footer · legales', 'consis' ),
			]
		);

		// Tamaños propios (1x y 2x de tarjetas y hero).
		add_image_size( 'consis-card', 640, 420, true );
		add_image_size( 'consis-card-2x', 1280, 840, true );
		add_image_size( 'consis-hero', 1200, 0, false );
		add_image_size( 'consis-hero-2x', 2400, 0, false );
		add_image_size( 'consis-logo', 320, 160, false );
	}

	/**
	 * Antepone templates/ a cada candidato de la jerarquía, de modo que las
	 * plantillas vivan en templates/ y la raíz quede como respaldo.
	 *
	 * @param mixed $templates Candidatos de la jerarquía.
	 * @return mixed
	 */
	public function prefer_templates_dir( $templates ) {
		if ( ! is_array( $templates ) ) {
			return $templates;
		}

		$prefixed = [];
		foreach ( $templates as $template ) {
			if ( is_string( $template ) && ! str_starts_with( $template, 'templates/' ) ) {
				$prefixed[] = 'templates/' . $template;
			}
			$prefixed[] = $template;
		}

		return $prefixed;
	}
}
