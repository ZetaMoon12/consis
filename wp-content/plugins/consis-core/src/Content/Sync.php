<?php
/**
 * Sincronización del contenido local a producción.
 *
 * Este servicio solo engancha hooks: la importación automática al desplegar
 * (entornos distintos de `local`) y los comandos `wp consis content ...`.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Content;

use Consis\Core\Contracts\Service;
use Consis\Core\Content\Sync\Cli;
use Consis\Core\Content\Sync\Importer;
use Consis\Core\Content\Sync\Snapshot;

defined( 'ABSPATH' ) || exit;

final class Sync implements Service {

	/** Evita programar la importación dos veces en la misma petición. */
	private static bool $scheduled = false;

	public function register(): void {
		add_action( 'wp_loaded', [ $this, 'maybe_import' ], 1 );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'consis content', Cli::class );
		}
	}

	/**
	 * Importa el snapshot si su hash difiere del último aplicado.
	 */
	public function maybe_import(): void {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_installing() ) {
			return;
		}
		if ( 'local' === wp_get_environment_type() || ( defined( 'CONSIS_SYNC_DISABLE' ) && CONSIS_SYNC_DISABLE ) ) {
			return;
		}

		$hash_file = Snapshot::hash_file();
		if ( ! is_readable( $hash_file ) ) {
			return;
		}
		$wanted = trim( (string) file_get_contents( $hash_file ) );
		if ( '' === $wanted || $wanted === (string) get_option( Snapshot::OPT_HASH, '' ) ) {
			return;
		}
		if ( $wanted === (string) get_option( Snapshot::OPT_FAILED, '' ) ) {
			return; // Ya falló con este snapshot: no se reintenta solo.
		}

		$file = Snapshot::snapshot_file();
		$raw  = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
		if ( '' === $raw || Snapshot::hash_of( $raw ) !== $wanted ) {
			// Despliegue a medias o archivo alterado: se reintenta en la siguiente petición.
			return;
		}

		// No bloquear al visitante: con fastcgi se importa tras enviar la respuesta;
		// sin él, solo en peticiones de cron o de administración (nunca en el front).
		if ( ! function_exists( 'fastcgi_finish_request' ) && ! wp_doing_cron() && ! is_admin() ) {
			return;
		}
		if ( self::$scheduled ) {
			return;
		}
		self::$scheduled = true;
		add_action( 'shutdown', [ $this, 'run_import' ], 0 );
	}

	/**
	 * Ejecuta la importación (en `shutdown`).
	 */
	public function run_import(): void {
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		}
		$wanted = trim( (string) file_get_contents( Snapshot::hash_file() ) );
		wp_cache_delete( Snapshot::OPT_HASH, 'options' );
		if ( $wanted === (string) get_option( Snapshot::OPT_HASH, '' ) ) {
			return; // Otra petición ya lo importó.
		}
		try {
			Importer::import_file( Snapshot::snapshot_file() );
		} catch ( \Throwable $e ) {
			if ( Importer::LOCKED === $e->getCode() ) {
				return;
			}
			error_log( '[consis-sync] Importación fallida: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			update_option( Snapshot::OPT_FAILED, $wanted, false );
		}
	}
}
