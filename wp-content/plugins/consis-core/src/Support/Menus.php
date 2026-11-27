<?php
/**
 * Utilidades de menús de WordPress para los widgets (header, footer).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Support;

defined( 'ABSPATH' ) || exit;

final class Menus {

	/**
	 * Menús disponibles para un control SELECT (id => nombre).
	 *
	 * @return array<string, string>
	 */
	public static function options(): array {
		$options = [ '' => esc_html__( '— Elegir menú —', 'consis-core' ) ];
		foreach ( wp_get_nav_menus() as $menu ) {
			$options[ (string) $menu->term_id ] = $menu->name;
		}

		return $options;
	}

	/**
	 * Árbol de un menú: lista de nodos con hijos.
	 *
	 * @return array<int, array{id:int,title:string,url:string,desc:string,classes:string[],object_id:int,target:string,children:array}>
	 */
	public static function tree( int $menu_id ): array {
		if ( ! $menu_id ) {
			return [];
		}

		$items = wp_get_nav_menu_items( $menu_id, [ 'update_post_term_cache' => false ] );
		if ( ! is_array( $items ) ) {
			return [];
		}

		$nodes = [];
		foreach ( $items as $item ) {
			$nodes[ (int) $item->ID ] = [
				'id'        => (int) $item->ID,
				'parent'    => (int) $item->menu_item_parent,
				'title'     => (string) $item->title,
				'url'       => (string) $item->url,
				'desc'      => trim( (string) $item->description ),
				'classes'   => array_values( array_filter( (array) $item->classes ) ),
				'object_id' => 'post_type' === $item->type ? (int) $item->object_id : 0,
				'target'    => (string) $item->target,
				'children'  => [],
			];
		}

		$tree = [];
		foreach ( array_reverse( array_keys( $nodes ), true ) as $id ) {
			$parent = $nodes[ $id ]['parent'];
			if ( $parent && isset( $nodes[ $parent ] ) ) {
				array_unshift( $nodes[ $parent ]['children'], $nodes[ $id ] );
				unset( $nodes[ $id ] );
			}
		}
		foreach ( $nodes as $node ) {
			$tree[] = $node;
		}

		return $tree;
	}

	/**
	 * IDs de la página actual y sus ancestros (para marcar el ítem activo).
	 *
	 * @return int[]
	 */
	public static function current_ids(): array {
		$id = (int) get_queried_object_id();
		if ( ! $id ) {
			return [];
		}

		return array_merge( [ $id ], array_map( 'intval', get_post_ancestors( $id ) ) );
	}

	/**
	 * ¿Algún nodo del árbol apunta a la página actual o a un ancestro?
	 *
	 * @param array<int, array<string, mixed>> $tree    Árbol.
	 * @param int[]                            $current IDs actuales.
	 */
	public static function tree_has_current( array $tree, array $current ): bool {
		foreach ( $tree as $node ) {
			if ( ( $node['object_id'] && in_array( $node['object_id'], $current, true ) ) || self::tree_has_current( $node['children'], $current ) ) {
				return true;
			}
		}

		return false;
	}
}
