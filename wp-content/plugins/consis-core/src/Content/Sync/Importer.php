<?php
/**
 * Importación de la instantánea: respaldo, reemplazo transaccional y limpieza.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Content\Sync;

defined( 'ABSPATH' ) || exit;

final class Importer {

	/** Código de excepción cuando otra importación tiene el candado. */
	public const LOCKED = 423;

	/**
	 * Lee, valida e importa el archivo de instantánea, con candado.
	 *
	 * @param string $file   Ruta del snapshot (o de un respaldo).
	 * @param bool   $custom true si no es el snapshot del repo (p. ej. restaurar un respaldo).
	 * @return array<string, int> Filas importadas por tabla.
	 */
	public static function import_file( string $file, bool $custom = false ): array {
		$raw = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
		if ( '' === $raw ) {
			throw new \RuntimeException( 'No se puede leer ' . $file );
		}
		$data = Snapshot::decode( $raw );
		Snapshot::validate( $data, $custom );
		$hash = Snapshot::hash_of( $raw );

		$options = array_filter(
			$data['options'],
			static fn( $name ): bool => Snapshot::option_included( (string) $name ),
			ARRAY_FILTER_USE_KEY
		);
		$absent  = array_values( array_filter( (array) ( $data['options_absent'] ?? [] ), [ Snapshot::class, 'option_included' ] ) );

		$counts = self::with_lock(
			static function () use ( $data, $options, $absent, $hash ): array {
				self::backup( array_keys( $options ) );
				$counts = self::replace( $data, $options, $absent );
				wp_cache_flush();
				self::finish( $hash );
				return $counts;
			}
		);

		if ( $custom && is_readable( Snapshot::hash_file() ) ) {
			// Tras restaurar un respaldo, el auto-import no debe reaplicar el snapshot del repo.
			update_option( Snapshot::OPT_FAILED, trim( (string) file_get_contents( Snapshot::hash_file() ) ), false );
		}
		return $counts;
	}

	/**
	 * Ejecuta $fn con el candado atómico de MySQL. Lanza LOCKED si está tomado.
	 *
	 * @param callable $fn Tarea.
	 * @return mixed
	 */
	public static function with_lock( callable $fn ) {
		global $wpdb;

		$name = $wpdb->prefix . 'consis_sync';
		if ( 1 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $name ) ) ) {
			throw new \RuntimeException( 'Hay otra importación en curso.', self::LOCKED );
		}

		$prev_abort = ignore_user_abort( true );
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		try {
			return $fn();
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
			ignore_user_abort( (bool) $prev_abort );
		}
	}

	/**
	 * Carpeta de respaldos: CONSIS_SYNC_BACKUP_DIR, o fuera de la raíz web, o uploads.
	 */
	public static function backup_dir(): string {
		if ( defined( 'CONSIS_SYNC_BACKUP_DIR' ) && is_string( CONSIS_SYNC_BACKUP_DIR ) && '' !== CONSIS_SYNC_BACKUP_DIR ) {
			$dir = rtrim( CONSIS_SYNC_BACKUP_DIR, '/\\' );
			if ( wp_mkdir_p( $dir ) && is_writable( $dir ) ) {
				return $dir;
			}
			throw new \RuntimeException( 'CONSIS_SYNC_BACKUP_DIR no es escribible: ' . $dir );
		}

		$outside = dirname( untrailingslashit( ABSPATH ) ) . '/consis-sync-backups';
		if ( ( is_dir( $outside ) || @mkdir( $outside, 0750, true ) ) && is_writable( $outside ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			return $outside;
		}

		$inside = wp_upload_dir( null, false )['basedir'] . '/consis-sync-backups';
		if ( ! wp_mkdir_p( $inside ) || ! is_writable( $inside ) ) {
			throw new \RuntimeException( 'No hay carpeta escribible para los respaldos.' );
		}
		if ( ! file_exists( $inside . '/index.php' ) ) {
			file_put_contents( $inside . '/index.php', "<?php\n// Silence is golden.\n" );
		}
		error_log( '[consis-sync] Respaldos dentro de uploads (no se pudo usar ' . $outside . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return $inside;
	}

	/**
	 * Respaldo real del estado actual (tablas completas + opciones que se van a
	 * escribir). Se conservan los 3 más recientes.
	 *
	 * @param array<int, string> $option_names Opciones que escribirá la importación.
	 */
	public static function backup( array $option_names ): string {
		$base = self::backup_dir();
		$name = 'backup-' . gmdate( 'Ymd-His' );
		$path = $base . '/' . $name . '.json.php';
		for ( $i = 2; file_exists( $path ); ++$i ) {
			$path = $base . '/' . $name . '-' . $i . '.json.php';
		}
		if ( false === file_put_contents( $path, Snapshot::encode( Snapshot::build( $option_names ) ) ) ) {
			throw new \RuntimeException( 'No se puede escribir el respaldo ' . $path );
		}

		$files = glob( $base . '/backup-*.json.php' ) ?: [];
		usort(
			$files,
			static fn( string $a, string $b ): int => [ filemtime( $b ), $b ] <=> [ filemtime( $a ), $a ]
		);
		foreach ( array_slice( $files, 3 ) as $old ) {
			@unlink( $old ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		}
		return $path;
	}

	/**
	 * Reemplaza tablas y opciones en una transacción.
	 *
	 * @param array<string, mixed> $data    Instantánea validada.
	 * @param array<string, mixed> $options Opciones a escribir (ya filtradas).
	 * @param array<int, string>   $absent  Opciones a borrar (restauración de respaldo).
	 * @return array<string, int>
	 */
	private static function replace( array $data, array $options, array $absent ): array {
		global $wpdb;

		$authors = self::author_map();
		$counts  = [];

		$wpdb->query( 'START TRANSACTION' );
		try {
			foreach ( Snapshot::table_defs() as $key => [ $table, , $optional ] ) {
				if ( $optional && ( ! isset( $data['tables'][ $key ] ) || ! Snapshot::table_exists( $table ) ) ) {
					continue;
				}

				// Se borra todo salvo las user_request (y su postmeta).
				if ( 'posts' === $key ) {
					$sql = "DELETE FROM `{$table}` WHERE post_type <> '" . Snapshot::KEEP_TYPE . "'";
				} elseif ( 'postmeta' === $key ) {
					$sql = "DELETE FROM `{$table}` WHERE post_id NOT IN ( SELECT ID FROM {$wpdb->posts} WHERE post_type = '" . Snapshot::KEEP_TYPE . "' )";
				} else {
					$sql = "DELETE FROM `{$table}`";
				}
				if ( false === $wpdb->query( $sql ) ) { // phpcs:ignore WordPress.DB.PreparedSQL
					throw new \RuntimeException( "No se pudo vaciar {$table}: " . $wpdb->last_error );
				}
				$kept = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL

				$n = 0;
				foreach ( $data['tables'][ $key ] as $row ) {
					foreach ( $row as $col => $value ) {
						if ( is_string( $value ) ) {
							$value = Snapshot::replace_deep( $value, [ Snapshot::class, 'from_markers' ] );
							if ( is_string( $value ) && str_contains( $value, Snapshot::MARK_PREFIX ) ) {
								throw new \RuntimeException( "Marcador sin resolver en {$key}.{$col}." );
							}
							$row[ $col ] = $value;
						}
					}
					if ( 'posts' === $key && isset( $row['post_author'] ) && '0' !== (string) $row['post_author'] && ! isset( $authors['valid'][ (string) $row['post_author'] ] ) && $authors['admin'] ) {
						$row['post_author'] = (string) $authors['admin'];
					}
					if ( false === $wpdb->insert( $table, $row ) ) {
						throw new \RuntimeException( "Error insertando en {$table}: " . $wpdb->last_error );
					}
					++$n;
				}

				$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL
				if ( $total !== $kept + $n ) {
					throw new \RuntimeException( "Recuento inesperado en {$table}: {$total} en vez de " . ( $kept + $n ) . '.' );
				}
				$counts[ $key ] = $n;
			}

			self::write_options( $options, $absent );
			$counts['options'] = count( $options );

			$wpdb->query( 'COMMIT' );
		} catch ( \Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			wp_cache_flush();
			throw $e;
		}
		return $counts;
	}

	/**
	 * Escribe opciones por SQL directo (dentro de la transacción).
	 *
	 * Conserva el autoload de las existentes; las nuevas usan off/auto
	 * (no/yes en WordPress < 6.6).
	 *
	 * @param array<string, mixed> $options Opciones.
	 * @param array<int, string>   $absent  Opciones a borrar.
	 */
	private static function write_options( array $options, array $absent ): void {
		global $wpdb;

		$modern = version_compare( get_bloginfo( 'version' ), '6.6', '>=' );
		foreach ( $options as $name => $value ) {
			$value = Snapshot::replace_deep( $value, [ Snapshot::class, 'from_markers' ] );
			if ( is_string( $value ) && ! is_serialized( $value, false ) ) {
				$ser = $value;
			} elseif ( is_int( $value ) || is_float( $value ) ) {
				$ser = (string) $value;
			} else {
				$ser = serialize( $value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			}
			if ( str_contains( $ser, Snapshot::MARK_PREFIX ) ) {
				throw new \RuntimeException( "Marcador sin resolver en la opción {$name}." );
			}
			if ( str_starts_with( (string) $name, 'elementor_' ) ) {
				$autoload = $modern ? 'off' : 'no';
			} else {
				$autoload = $modern ? 'auto' : 'yes';
			}
			$ok = $wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, %s) ON DUPLICATE KEY UPDATE option_value = VALUES(option_value)", // phpcs:ignore WordPress.DB.PreparedSQL
					(string) $name,
					$ser,
					$autoload
				)
			);
			if ( false === $ok || '' !== $wpdb->last_error ) {
				throw new \RuntimeException( "No se pudo escribir la opción {$name}: " . $wpdb->last_error );
			}
		}
		foreach ( $absent as $name ) {
			$wpdb->delete( $wpdb->options, [ 'option_name' => $name ] );
		}
	}

	/**
	 * Usuarios válidos del destino y primer administrador.
	 *
	 * @return array{valid: array<string, bool>, admin: int}
	 */
	private static function author_map(): array {
		global $wpdb;

		$valid = [];
		foreach ( (array) $wpdb->get_col( "SELECT ID FROM {$wpdb->users}" ) as $id ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$valid[ (string) $id ] = true;
		}
		$admins = get_users( [ 'role' => 'administrator', 'orderby' => 'ID', 'order' => 'ASC', 'number' => 1, 'fields' => 'ID' ] );
		return [ 'valid' => $valid, 'admin' => $admins ? (int) $admins[0] : 0 ];
	}

	/**
	 * Limpieza posterior: hash, transients, cachés y reglas de reescritura.
	 */
	private static function finish( string $hash ): void {
		global $wpdb, $wp_rewrite;

		update_option( Snapshot::OPT_HASH, $hash, false );
		delete_option( Snapshot::OPT_FAILED );

		$like1 = $wpdb->esc_like( '_transient_consis_' ) . '%';
		$like2 = $wpdb->esc_like( '_transient_timeout_consis_' ) . '%';
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like1, $like2 ) ); // phpcs:ignore WordPress.DB.PreparedSQL

		wp_cache_flush();

		if ( did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			try {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			} catch ( \Throwable $e ) {
				error_log( '[consis-sync] No se pudo limpiar la caché de Elementor: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
		}

		$flush = static function () use ( $wp_rewrite ): void {
			if ( $wp_rewrite ) {
				$wp_rewrite->init(); // Relee permalink_structure recién importado.
			}
			flush_rewrite_rules( false );
		};
		if ( did_action( 'init' ) ) {
			$flush();
		} else {
			add_action( 'init', $flush, PHP_INT_MAX );
		}

		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
	}
}
