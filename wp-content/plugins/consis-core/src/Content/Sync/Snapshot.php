<?php
/**
 * Instantánea del contenido: construcción, codificación, lectura y validación.
 *
 * El archivo de instantánea es un PHP que termina de inmediato (primera línea
 * `<?php exit; ?>`) seguido de JSON, para que el servidor no lo sirva como datos.
 * Las URLs del sitio se sustituyen por marcadores y se restauran al importar.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Content\Sync;

defined( 'ABSPATH' ) || exit;

final class Snapshot {

	public const SCHEMA     = 1;
	public const FIRST_LINE = '<?php exit; ?>';
	public const MARK_HOME  = '{{CONSIS_HOME}}';
	public const MARK_JSON  = '{{CONSIS_HOME_JSON}}';
	public const MARK_PREFIX = '{{CONSIS_';
	public const OPT_HASH   = 'consis_sync_hash';
	public const OPT_FAILED = 'consis_sync_failed';

	/** Tipo de entrada que el sync nunca borra ni exporta. */
	public const KEEP_TYPE = 'user_request';

	/** Tipos de entrada que no se exportan. */
	private const EXCLUDED_TYPES = [ 'revision', 'customize_changeset', 'oembed_cache', 'user_request' ];

	/** Metadatos que no se exportan (cachés y datos de edición). */
	private const EXCLUDED_META = [ '_edit_lock', '_edit_last', '_elementor_css', '_elementor_element_cache', '_elementor_page_assets', '_wp_old_slug' ];

	/** Opciones explícitas. */
	private const OPTIONS = [
		'show_on_front', 'page_on_front', 'page_for_posts', 'blogname', 'blogdescription', 'site_icon',
		'permalink_structure', 'category_base', 'tag_base', 'sidebars_widgets', 'nav_menu_options',
	];

	/** Patrones (fnmatch) de opciones de Elementor que NO viajan (cachés, estado de UI, migraciones). */
	private const ELEMENTOR_EXCLUDED = [
		'elementor_connect*', 'elementor_remote_info*', 'elementor_log', 'elementor_*_cache*',
		'elementor_version', 'elementor_install_history', 'elementor_events_db_version',
		'elementor_tracker*', 'elementor_onboarded', 'elementor_controls_usage',
		'elementor_*_assets_data*', 'elementor_onboarding*', 'elementor_pointer*', 'elementor_dismissed*',
		'elementor_notice*', 'elementor_scheme_*', 'elementor_*_db_version', 'elementor_angie_guide_auto_shown',
		'elementor_conversion_banner_unlocked',
	];

	/**
	 * Avisos de la última construcción (URL local que sobrevivió a la conversión).
	 *
	 * @var array<int, string>
	 */
	public static array $warnings = [];

	/**
	 * Tablas: clave lógica => [ tabla, orden, opcional ].
	 *
	 * @return array<string, array{0:string,1:string,2:bool}>
	 */
	public static function table_defs(): array {
		global $wpdb;
		return [
			'posts'                => [ $wpdb->posts, 'ID', false ],
			'postmeta'             => [ $wpdb->postmeta, 'meta_id', false ],
			'terms'                => [ $wpdb->terms, 'term_id', false ],
			'term_taxonomy'        => [ $wpdb->term_taxonomy, 'term_taxonomy_id', false ],
			'term_relationships'   => [ $wpdb->term_relationships, 'object_id, term_taxonomy_id', false ],
			'termmeta'             => [ $wpdb->termmeta, 'meta_id', false ],
			'fluentform_forms'     => [ $wpdb->prefix . 'fluentform_forms', 'id', true ],
			'fluentform_form_meta' => [ $wpdb->prefix . 'fluentform_form_meta', 'id', true ],
		];
	}

	public static function table_exists( string $table ): bool {
		global $wpdb;
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	public static function content_dir(): string {
		return dirname( __DIR__, 3 ) . '/content';
	}

	public static function snapshot_file(): string {
		return self::content_dir() . '/snapshot.json.php';
	}

	public static function hash_file(): string {
		return self::content_dir() . '/snapshot.hash';
	}

	/**
	 * Hash de un archivo de instantánea (finales de línea normalizados a LF).
	 */
	public static function hash_of( string $raw ): string {
		return sha1( str_replace( "\r\n", "\n", $raw ) );
	}

	// ---------------------------------------------------------------- Construcción

	/**
	 * Construye la instantánea del sitio actual (con marcadores de URL).
	 *
	 * Modo normal (export): filtros de exportación y opciones incluidas.
	 * Modo completo (respaldo): SELECT * de las tablas (salvo user_request, que el
	 * importador nunca toca) y las opciones $backup_options con su valor actual;
	 * las que no existen se listan en `options_absent`.
	 *
	 * @param array<int, string>|null $backup_options Nombres de opciones del respaldo; null = modo export.
	 * @return array<string, mixed>
	 */
	public static function build( ?array $backup_options = null ): array {
		global $wpdb;

		self::$warnings = [];
		$full           = null !== $backup_options;
		$tables         = [];

		foreach ( self::table_defs() as $key => [ $table, $order, $optional ] ) {
			if ( $optional && ! self::table_exists( $table ) ) {
				continue;
			}
			$rows = $wpdb->get_results( 'SELECT * FROM `' . $table . '` WHERE ' . self::where( $key, $full ) . ' ORDER BY ' . $order, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
			if ( ! is_array( $rows ) ) {
				throw new \RuntimeException( sprintf( 'Error leyendo la tabla %s: %s', $table, $wpdb->last_error ) );
			}
			$pk = explode( ',', $order )[0];
			foreach ( $rows as $i => $row ) {
				foreach ( $row as $col => $value ) {
					if ( is_string( $value ) ) {
						$rows[ $i ][ $col ] = self::convert( $value, "{$key}.{$col} ({$pk}={$row[$pk]})" );
					}
				}
			}
			$tables[ $key ] = $rows;
		}

		$data = [
			'schema'  => self::SCHEMA,
			'source'  => home_url(),
			'tables'  => $tables,
			'options' => [],
		];

		if ( $full ) {
			$names = array_values( array_unique( $backup_options ) );
			sort( $names, SORT_STRING );
			$absent = [];
			foreach ( $names as $name ) {
				$raw = $wpdb->get_row( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
				if ( null === $raw ) {
					$absent[] = $name;
				} else {
					$data['options'][ $name ] = self::convert( maybe_unserialize( $raw['option_value'] ), 'option ' . $name );
				}
			}
			$data['options_absent'] = $absent;
		} else {
			$names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options}" ); // phpcs:ignore WordPress.DB.PreparedSQL
			foreach ( (array) $names as $name ) {
				if ( ! self::option_included( (string) $name ) ) {
					continue;
				}
				$raw                      = $wpdb->get_row( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
				$data['options'][ $name ] = self::convert( maybe_unserialize( (string) ( $raw['option_value'] ?? '' ) ), 'option ' . $name );
			}
			ksort( $data['options'], SORT_STRING );
		}

		return $data;
	}

	/**
	 * Convierte URLs locales a marcadores y avisa si queda alguna.
	 *
	 * @param mixed  $value Valor.
	 * @param string $where Descripción del origen (para avisos).
	 * @return mixed
	 */
	private static function convert( $value, string $where ) {
		return self::replace_deep(
			$value,
			static function ( string $s ) use ( $where ): string {
				$s = self::to_markers( $s );
				if ( preg_match( self::local_pattern(), $s ) && count( self::$warnings ) < 200 ) {
					self::$warnings[] = $where;
				}
				return $s;
			}
		);
	}

	private static function where( string $key, bool $full ): string {
		global $wpdb;

		$keep = self::KEEP_TYPE;
		if ( $full ) {
			$posts = "post_type <> '{$keep}'";
		} else {
			$types = "'" . implode( "','", self::EXCLUDED_TYPES ) . "'";
			$posts = "post_type NOT IN ({$types}) AND post_status <> 'auto-draft'";
		}

		if ( 'posts' === $key ) {
			return $posts;
		}
		if ( 'postmeta' === $key ) {
			$in = "post_id IN ( SELECT ID FROM {$wpdb->posts} WHERE {$posts} )";
			if ( $full ) {
				return $in;
			}
			$meta  = "'" . implode( "','", self::EXCLUDED_META ) . "'";
			$trash = $wpdb->prepare( 'meta_key NOT LIKE %s', $wpdb->esc_like( '_wp_trash_meta_' ) . '%' );
			return "{$in} AND meta_key NOT IN ({$meta}) AND {$trash}";
		}
		return '1=1';
	}

	/**
	 * ¿Viaja esta opción en la instantánea?
	 */
	public static function option_included( string $name ): bool {
		if ( in_array( $name, self::OPTIONS, true ) || 'theme_mods_' . get_stylesheet() === $name ) {
			return true;
		}
		if ( str_starts_with( $name, 'widget_' ) ) {
			return true;
		}
		if ( str_starts_with( $name, 'consis_' ) ) {
			// consis_mail_*: destinatarios y claves de Mailjet, propios de cada entorno (no van a git).
			return ! str_starts_with( $name, 'consis_sync_' ) && ! str_starts_with( $name, 'consis_mail_' );
		}
		if ( str_starts_with( $name, 'elementor_' ) ) {
			foreach ( self::ELEMENTOR_EXCLUDED as $pattern ) {
				if ( fnmatch( $pattern, $name ) ) {
					return false;
				}
			}
			return true;
		}
		return false;
	}

	// ---------------------------------------------------------------- Codificación

	/**
	 * @param array<string, mixed> $data Instantánea.
	 */
	public static function encode( array $data ): string {
		$json = json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR );
		return self::FIRST_LINE . "\n" . $json . "\n";
	}

	/**
	 * Decodifica el contenido de un archivo de instantánea.
	 *
	 * @return array<string, mixed>
	 */
	public static function decode( string $raw ): array {
		$pos = strpos( $raw, "\n" );
		if ( false === $pos || self::FIRST_LINE !== rtrim( substr( $raw, 0, $pos ), "\r" ) ) {
			throw new \RuntimeException( 'El archivo no empieza por la cabecera esperada.' );
		}
		$data = json_decode( substr( $raw, $pos + 1 ), true );
		if ( ! is_array( $data ) ) {
			throw new \RuntimeException( 'JSON inválido: ' . json_last_error_msg() );
		}
		return $data;
	}

	/**
	 * Valida una instantánea. Lanza RuntimeException si no es segura de importar.
	 *
	 * En modo $relaxed (restaurar un respaldo real) no se exigen los mínimos de
	 * páginas ni la integridad referencial, porque el sitio real puede no cumplirlos.
	 *
	 * @param array<string, mixed> $data    Instantánea decodificada.
	 * @param bool                 $relaxed Validación reducida.
	 */
	public static function validate( array $data, bool $relaxed = false ): void {
		global $wpdb;

		if ( ( $data['schema'] ?? null ) !== self::SCHEMA ) {
			throw new \RuntimeException( 'Versión de esquema no soportada.' );
		}
		$tables = $data['tables'] ?? null;
		if ( ! is_array( $tables ) || empty( $tables['posts'] ) || ! is_array( $tables['posts'] ) ) {
			throw new \RuntimeException( 'La instantánea no contiene entradas.' );
		}
		foreach ( [ 'postmeta', 'terms', 'term_taxonomy', 'term_relationships', 'termmeta' ] as $key ) {
			if ( ! isset( $tables[ $key ] ) || ! is_array( $tables[ $key ] ) ) {
				throw new \RuntimeException( "Falta la tabla {$key} en la instantánea." );
			}
		}
		if ( empty( $tables['terms'] ) || empty( $tables['term_taxonomy'] ) ) {
			throw new \RuntimeException( 'terms y term_taxonomy no pueden estar vacíos.' );
		}
		if ( ! isset( $data['options'] ) || ! is_array( $data['options'] ) ) {
			throw new \RuntimeException( 'Faltan las opciones en la instantánea.' );
		}
		foreach ( array_keys( $data['options'] ) as $name ) {
			if ( ! is_string( $name ) || '' === trim( $name ) ) {
				throw new \RuntimeException( 'Nombre de opción no válido en la instantánea.' );
			}
		}
		foreach ( (array) ( $data['options_absent'] ?? [] ) as $name ) {
			if ( ! is_string( $name ) || '' === trim( $name ) ) {
				throw new \RuntimeException( 'Nombre de opción ausente no válido.' );
			}
		}

		// Columnas: solo las que existen en la tabla destino.
		foreach ( self::table_defs() as $key => [ $table, , $optional ] ) {
			if ( ! isset( $tables[ $key ] ) || ( $optional && ! self::table_exists( $table ) ) ) {
				continue;
			}
			$cols = array_flip( (array) $wpdb->get_col( 'DESCRIBE `' . $table . '`', 0 ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			foreach ( $tables[ $key ] as $row ) {
				if ( ! is_array( $row ) ) {
					throw new \RuntimeException( "Fila no válida en {$key}." );
				}
				$unknown = array_diff_key( $row, $cols );
				if ( $unknown ) {
					throw new \RuntimeException( sprintf( 'Columna desconocida en %s: %s', $key, (string) array_key_first( $unknown ) ) );
				}
			}
		}

		if ( $relaxed ) {
			return;
		}

		$ids   = [];
		$pages = 0;
		foreach ( $tables['posts'] as $row ) {
			$ids[ (string) ( $row['ID'] ?? '' ) ] = true;
			if ( 'page' === ( $row['post_type'] ?? '' ) && 'publish' === ( $row['post_status'] ?? '' ) ) {
				++$pages;
			}
		}
		if ( $pages < 10 ) {
			throw new \RuntimeException( "Solo hay {$pages} páginas publicadas (mínimo 10)." );
		}
		$front = (string) ( $data['options']['page_on_front'] ?? '' );
		if ( '' === $front || '0' === $front || ! isset( $ids[ $front ] ) ) {
			throw new \RuntimeException( 'page_on_front no existe entre las entradas exportadas.' );
		}

		// Integridad referencial.
		$term_ids = [];
		foreach ( $tables['terms'] as $row ) {
			$term_ids[ (string) ( $row['term_id'] ?? '' ) ] = true;
		}
		$tt_ids = [];
		foreach ( $tables['term_taxonomy'] as $row ) {
			$tt_ids[ (string) ( $row['term_taxonomy_id'] ?? '' ) ] = true;
			if ( ! isset( $term_ids[ (string) ( $row['term_id'] ?? '' ) ] ) ) {
				throw new \RuntimeException( 'term_taxonomy.term_id sin término: ' . ( $row['term_id'] ?? '?' ) );
			}
		}
		foreach ( $tables['postmeta'] as $row ) {
			if ( ! isset( $ids[ (string) ( $row['post_id'] ?? '' ) ] ) ) {
				throw new \RuntimeException( 'postmeta.post_id sin entrada: ' . ( $row['post_id'] ?? '?' ) );
			}
		}
		foreach ( $tables['term_relationships'] as $row ) {
			if ( ! isset( $ids[ (string) ( $row['object_id'] ?? '' ) ] ) ) {
				throw new \RuntimeException( 'term_relationships.object_id sin entrada: ' . ( $row['object_id'] ?? '?' ) );
			}
			if ( ! isset( $tt_ids[ (string) ( $row['term_taxonomy_id'] ?? '' ) ] ) ) {
				throw new \RuntimeException( 'term_relationships.term_taxonomy_id sin taxonomía: ' . ( $row['term_taxonomy_id'] ?? '?' ) );
			}
		}
	}

	// ---------------------------------------------------------------- URLs

	/**
	 * Host del sitio sin esquema ni barra final.
	 */
	private static function host_part(): string {
		return (string) preg_replace( '#^https?://#', '', untrailingslashit( home_url() ) );
	}

	/**
	 * Patrón de la URL local (http/https, también con barras escapadas), con límite
	 * de host para no coincidir con p. ej. consis.localhost.
	 */
	private static function local_pattern( bool $json = false ): string {
		$rest = preg_quote( self::host_part(), '#' );
		if ( $json ) {
			return '#https?:\\\\/\\\\/' . str_replace( '/', '\\\\/', $rest ) . '(?![\w.-])#';
		}
		return '#https?://' . $rest . '(?![\w.-])#';
	}

	/**
	 * Local a marcadores.
	 */
	public static function to_markers( string $s ): string {
		$s = (string) preg_replace( self::local_pattern( true ), self::MARK_JSON, $s );
		return (string) preg_replace( self::local_pattern(), self::MARK_HOME, $s );
	}

	/**
	 * Marcadores a home_url() del sitio actual.
	 */
	public static function from_markers( string $s ): string {
		$home = untrailingslashit( home_url() );
		return str_replace( [ self::MARK_JSON, self::MARK_HOME ], [ str_replace( '/', '\/', $home ), $home ], $s );
	}

	/**
	 * Aplica $fn a todos los strings de un valor, respetando datos serializados:
	 * se deserializan (sin clases), se recorren y se vuelven a serializar solo
	 * si cambiaron, de modo que las longitudes `s:N:` siguen siendo correctas.
	 *
	 * @param mixed    $value Valor.
	 * @param callable $fn    string => string.
	 * @return mixed
	 */
	public static function replace_deep( $value, callable $fn ) {
		if ( is_string( $value ) ) {
			if ( is_serialized( $value ) ) {
				$inner = @unserialize( $value, [ 'allowed_classes' => false ] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.DiscouragedPHPFunctions
				if ( false === $inner && 'b:0;' !== trim( $value ) ) {
					return $value; // No se puede interpretar: se deja intacto.
				}
				$new = self::replace_deep( $inner, $fn );
				return serialize( $new ) === serialize( $inner ) ? $value : serialize( $new ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			}
			return $fn( $value );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $k => $v ) {
				$value[ $k ] = self::replace_deep( $v, $fn );
			}
			return $value;
		}
		if ( is_object( $value ) && ! $value instanceof \__PHP_Incomplete_Class ) {
			$value = clone $value;
			foreach ( get_object_vars( $value ) as $k => $v ) {
				$value->$k = self::replace_deep( $v, $fn );
			}
		}
		return $value;
	}
}
