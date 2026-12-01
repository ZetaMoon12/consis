<?php
/**
 * Comandos WP-CLI de sincronización de contenido.
 *
 * Esta clase NO es un servicio: WP-CLI convierte sus métodos públicos en
 * subcomandos de `wp consis content`.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Content\Sync;

defined( 'ABSPATH' ) || exit;

final class Cli {

	/**
	 * Exporta el contenido a content/snapshot.json.php y content/snapshot.hash.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Permite exportar desde un entorno que no es `local`.
	 *
	 * ## EXAMPLES
	 *
	 *     wp consis content export
	 *
	 * @param array<int, string>    $args       Argumentos.
	 * @param array<string, string> $assoc_args Opciones.
	 */
	public function export( array $args = [], array $assoc_args = [] ): void {
		if ( 'local' !== wp_get_environment_type() && empty( $assoc_args['force'] ) ) {
			\WP_CLI::error( 'Solo se exporta desde el entorno local (usa --force para saltarlo).' );
		}

		$tmp = Snapshot::snapshot_file() . '.tmp';
		try {
			$data = Snapshot::build();
			$raw  = Snapshot::encode( $data );
			// Se valida lo que realmente se escribiría (tras el ciclo JSON).
			Snapshot::validate( Snapshot::decode( $raw ) );
		} catch ( \Throwable $e ) {
			\WP_CLI::error( 'Exportación fallida: ' . $e->getMessage() );
		}

		foreach ( array_slice( Snapshot::$warnings, 0, 20 ) as $where ) {
			\WP_CLI::warning( 'URL local sin convertir en ' . $where );
		}

		$dir = Snapshot::content_dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			\WP_CLI::error( 'No se puede crear ' . $dir );
		}

		$hash = Snapshot::hash_of( $raw );
		// Escritura atómica: el snapshot primero y el hash al final.
		if ( false === file_put_contents( $tmp, $raw ) || ! rename( $tmp, Snapshot::snapshot_file() ) ) {
			if ( file_exists( $tmp ) ) {
				unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
			\WP_CLI::error( 'No se pudo escribir el snapshot.' );
		}
		if ( false === file_put_contents( Snapshot::hash_file(), $hash ) ) {
			\WP_CLI::error( 'No se pudo escribir el hash.' );
		}
		update_option( Snapshot::OPT_HASH, $hash, false );

		foreach ( $data['tables'] as $key => $rows ) {
			\WP_CLI::log( sprintf( '  %-22s %d filas', $key, count( $rows ) ) );
		}
		\WP_CLI::log( sprintf( '  %-22s %d', 'options', count( $data['options'] ) ) );
		\WP_CLI::success( sprintf( 'Exportado (%s KB), hash %s', number_format( strlen( $raw ) / 1024, 1 ), $hash ) );
	}

	/**
	 * Importa content/snapshot.json.php, REEMPLAZANDO el contenido del sitio.
	 *
	 * ## OPTIONS
	 *
	 * [--file=<ruta>]
	 * : Importa otro archivo (p. ej. un respaldo) en lugar del snapshot del repo.
	 *
	 * [--force]
	 * : Importa aunque el hash ya sea el actual o no coincida con snapshot.hash.
	 *
	 * [--allow-local]
	 * : Permite importar en el entorno `local`.
	 *
	 * [--yes]
	 * : No pide confirmación.
	 *
	 * ## EXAMPLES
	 *
	 *     wp consis content import --yes
	 *     wp consis content import --file=/ruta/backup-20261201-101010.json.php --yes
	 *
	 * @param array<int, string>    $args       Argumentos.
	 * @param array<string, string> $assoc_args Opciones.
	 */
	public function import( array $args = [], array $assoc_args = [] ): void {
		if ( 'local' === wp_get_environment_type() && empty( $assoc_args['allow-local'] ) ) {
			\WP_CLI::error( 'Entorno local: la importación reemplaza tu contenido real. Usa --allow-local si es lo que quieres.' );
		}

		$force  = ! empty( $assoc_args['force'] );
		$custom = ! empty( $assoc_args['file'] );
		$file   = $custom ? (string) $assoc_args['file'] : Snapshot::snapshot_file();
		$raw    = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
		if ( '' === $raw ) {
			\WP_CLI::error( 'No existe o no se puede leer ' . $file );
		}

		try {
			Snapshot::validate( Snapshot::decode( $raw ), $custom );
		} catch ( \Throwable $e ) {
			\WP_CLI::error( 'Snapshot no válido, no se toca nada: ' . $e->getMessage() );
		}

		$hash = Snapshot::hash_of( $raw );
		if ( ! $custom && ! $force ) {
			$expected = is_readable( Snapshot::hash_file() ) ? trim( (string) file_get_contents( Snapshot::hash_file() ) ) : '';
			if ( $expected !== $hash ) {
				\WP_CLI::error( 'snapshot.hash no coincide con el snapshot. Usa --force si es intencionado.' );
			}
			if ( $hash === (string) get_option( Snapshot::OPT_HASH, '' ) ) {
				\WP_CLI::success( 'El contenido ya está al día (mismo hash). Usa --force para reimportar.' );
				return;
			}
		}

		\WP_CLI::confirm( 'Esto REEMPLAZA entradas, términos, formularios y opciones de este sitio. ¿Continuar?', $assoc_args );

		try {
			$counts = Importer::import_file( $file, $custom );
		} catch ( \Throwable $e ) {
			\WP_CLI::error( 'Importación fallida (se hizo rollback): ' . $e->getMessage() );
		}

		foreach ( $counts as $key => $n ) {
			\WP_CLI::log( sprintf( '  %-22s %d', $key, $n ) );
		}
		\WP_CLI::success( 'Importado. Hash ' . $hash );
	}
}
