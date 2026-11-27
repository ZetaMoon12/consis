<?php
/**
 * Funciones puras reutilizables del tema (sin efectos al cargar).
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

namespace Consis\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Ruta absoluta dentro del tema.
 */
function path( string $relative = '' ): string {
	return CONSIS_THEME_DIR . '/' . ltrim( $relative, '/' );
}

/**
 * URL pública dentro del tema.
 */
function uri( string $relative = '' ): string {
	return CONSIS_THEME_URI . '/' . ltrim( $relative, '/' );
}

/**
 * ¿Está Elementor cargado?
 */
function elementor_loaded(): bool {
	return did_action( 'elementor/loaded' ) > 0 && class_exists( '\Elementor\Plugin' );
}

/**
 * ¿La petición actual es el editor o la vista previa de Elementor?
 */
function is_elementor_editing(): bool {
	if ( ! elementor_loaded() ) {
		return false;
	}

	$plugin = \Elementor\Plugin::$instance;

	return ( isset( $plugin->editor ) && $plugin->editor->is_edit_mode() )
		|| ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() );
}

/**
 * ¿El post está construido con Elementor?
 */
function is_built_with_elementor( int $post_id ): bool {
	if ( ! $post_id || ! elementor_loaded() ) {
		return false;
	}

	$document = \Elementor\Plugin::$instance->documents->get( $post_id );

	return $document instanceof \Elementor\Core\Base\Document && $document->is_built_with_elementor();
}
