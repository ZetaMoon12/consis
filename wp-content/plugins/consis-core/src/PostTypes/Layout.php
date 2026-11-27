<?php
/**
 * CPT interno consis_layout: header, footer y bloques reutilizables
 * editados con Elementor. No es público: los visitantes reciben 404, pero
 * se puede previsualizar para que el editor de Elementor funcione.
 *
 * El tema lee la meta _consis_layout_location para elegir header y footer.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\PostTypes;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Layout implements Service {

	public const POST_TYPE = 'consis_layout';
	public const META_KEY  = '_consis_layout_location';

	private const NONCE = 'consis_layout_location_nonce';

	public function register(): void {
		add_action( 'init', [ $this, 'register_post_type' ] );
		add_action( 'init', [ $this, 'register_meta' ] );
		add_filter( 'option_elementor_cpt_support', [ $this, 'elementor_support' ] );
		add_filter( 'default_option_elementor_cpt_support', [ $this, 'elementor_support' ] );

		add_action( 'add_meta_boxes_' . self::POST_TYPE, [ $this, 'add_meta_box' ] );
		add_action( 'save_post_' . self::POST_TYPE, [ $this, 'save_meta_box' ], 10, 2 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ $this, 'columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ $this, 'column_content' ], 10, 2 );

		add_action( 'template_redirect', [ $this, 'restrict_frontend' ] );
		add_filter( 'template_include', [ $this, 'canvas_template' ], 99 );
		add_filter( 'wp_robots', [ $this, 'noindex' ] );
	}

	/**
	 * Ubicaciones disponibles.
	 *
	 * @return array<string, string>
	 */
	public static function locations(): array {
		return [
			'header' => __( 'Header', 'consis-core' ),
			'footer' => __( 'Footer', 'consis-core' ),
			'block'  => __( 'Bloque reutilizable', 'consis-core' ),
		];
	}

	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			[
				'labels'              => [
					'name'          => __( 'Layouts', 'consis-core' ),
					'singular_name' => __( 'Layout', 'consis-core' ),
					'add_new'       => __( 'Añadir layout', 'consis-core' ),
					'add_new_item'  => __( 'Añadir layout', 'consis-core' ),
					'edit_item'     => __( 'Editar layout', 'consis-core' ),
					'new_item'      => __( 'Nuevo layout', 'consis-core' ),
					'search_items'  => __( 'Buscar layouts', 'consis-core' ),
					'not_found'     => __( 'No hay layouts.', 'consis-core' ),
					'menu_name'     => __( 'Layouts Consis', 'consis-core' ),
				],
				'description'         => __( 'Header, footer y bloques reutilizables editados con Elementor.', 'consis-core' ),
				'public'              => false,
				// Necesario para la vista previa del editor de Elementor.
				'publicly_queryable'  => true,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => true,
				'hierarchical'        => false,
				'menu_position'       => 59,
				'menu_icon'           => 'dashicons-layout',
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'supports'            => [ 'title', 'editor', 'elementor', 'revisions', 'page-attributes' ],
			]
		);
	}

	public function register_meta(): void {
		register_post_meta(
			self::POST_TYPE,
			self::META_KEY,
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => 'block',
				'show_in_rest'      => false,
				'sanitize_callback' => [ self::class, 'sanitize_location' ],
				'auth_callback'     => static fn( $allowed, $meta_key, $post_id ): bool => current_user_can( 'edit_post', (int) $post_id ),
			]
		);
	}

	/**
	 * @param mixed $value Valor recibido.
	 */
	public static function sanitize_location( $value ): string {
		$value = is_string( $value ) ? sanitize_key( $value ) : '';

		return array_key_exists( $value, self::locations() ) ? $value : 'block';
	}

	/**
	 * Garantiza que Elementor esté habilitado para el CPT.
	 *
	 * @param mixed $post_types Tipos soportados.
	 * @return mixed
	 */
	public function elementor_support( $post_types ) {
		if ( ! is_array( $post_types ) ) {
			$post_types = [ 'page', 'post' ];
		}
		if ( ! in_array( self::POST_TYPE, $post_types, true ) ) {
			$post_types[] = self::POST_TYPE;
		}

		return $post_types;
	}

	public function add_meta_box(): void {
		add_meta_box(
			'consis-layout-location',
			__( 'Ubicación', 'consis-core' ),
			[ $this, 'render_meta_box' ],
			self::POST_TYPE,
			'side',
			'high'
		);
	}

	public function render_meta_box( \WP_Post $post ): void {
		$current = self::sanitize_location( get_post_meta( $post->ID, self::META_KEY, true ) );
		wp_nonce_field( self::NONCE, self::NONCE );
		?>
		<label class="screen-reader-text" for="consis-layout-location-field"><?php esc_html_e( 'Ubicación', 'consis-core' ); ?></label>
		<select id="consis-layout-location-field" name="consis_layout_location" class="widefat">
			<?php foreach ( self::locations() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Si hay varios publicados en la misma ubicación, se usa el de menor "Orden" (Atributos).', 'consis-core' ); ?></p>
		<?php
	}

	public function save_meta_box( int $post_id, \WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$nonce = isset( $_POST[ self::NONCE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$location = isset( $_POST['consis_layout_location'] ) ? sanitize_key( wp_unslash( $_POST['consis_layout_location'] ) ) : 'block';
		update_post_meta( $post_id, self::META_KEY, self::sanitize_location( $location ) );
	}

	/**
	 * @param mixed $columns Columnas del listado.
	 * @return mixed
	 */
	public function columns( $columns ) {
		if ( ! is_array( $columns ) ) {
			return $columns;
		}

		$out = [];
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['consis_location'] = __( 'Ubicación', 'consis-core' );
			}
		}

		return $out;
	}

	/**
	 * @param mixed $column  Columna.
	 * @param mixed $post_id ID del post.
	 */
	public function column_content( $column, $post_id ): void {
		if ( 'consis_location' !== $column ) {
			return;
		}

		$location = self::sanitize_location( get_post_meta( (int) $post_id, self::META_KEY, true ) );
		echo esc_html( self::locations()[ $location ] );
	}

	/**
	 * Solo quien puede editar el layout lo ve en el frontend (vista previa).
	 */
	public function restrict_frontend(): void {
		if ( ! is_singular( self::POST_TYPE ) ) {
			return;
		}

		if ( current_user_can( 'edit_post', (int) get_queried_object_id() ) ) {
			return;
		}

		global $wp_query;
		$wp_query->set_404();
		// Sin post global: el header/footer de Elementor no lo confunde con
		// una recursión al imprimir la página 404.
		$GLOBALS['post'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * El layout se ve y edita sobre la plantilla Canvas de Elementor
	 * (sin header ni footer del tema).
	 *
	 * @param mixed $template Ruta de la plantilla.
	 * @return mixed
	 */
	public function canvas_template( $template ) {
		if ( ! is_singular( self::POST_TYPE ) || ! did_action( 'elementor/loaded' ) ) {
			return $template;
		}

		$module = \Elementor\Plugin::$instance->modules_manager->get_modules( 'page-templates' );
		if ( ! $module instanceof \Elementor\Modules\PageTemplates\Module ) {
			return $template;
		}

		$canvas = $module->get_template_path( \Elementor\Modules\PageTemplates\Module::TEMPLATE_CANVAS );

		return ( $canvas && is_readable( $canvas ) ) ? $canvas : $template;
	}

	/**
	 * @param mixed $robots Directivas robots.
	 * @return mixed
	 */
	public function noindex( $robots ) {
		if ( is_array( $robots ) && is_singular( self::POST_TYPE ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}

		return $robots;
	}
}
