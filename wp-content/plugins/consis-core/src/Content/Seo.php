<?php
/**
 * SEO ligero (sin plugin externo): título y descripción por entrada, imagen
 * para redes, noindex opcional, Open Graph / Twitter, y datos estructurados
 * Organization + WebSite en todo el sitio y BreadcrumbList en páginas internas.
 * FAQPage lo emite el widget FAQ. El sitemap y robots.txt son los nativos de WP.
 *
 * Los campos se editan en la caja "SEO" del editor de WordPress (páginas,
 * entradas, casos, eventos y reportes) y también desde Elementor (Ajustes de
 * página → SEO), que guarda en la misma meta.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Content;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Seo implements Service {

	public const TITLE   = '_consis_seo_title';
	public const DESC    = '_consis_seo_description';
	public const IMAGE   = '_consis_seo_image';
	public const NOINDEX = '_consis_seo_noindex';

	private const NONCE = 'consis_seo_nonce';

	/** Tipos con caja SEO. */
	private const TYPES = [ 'page', 'post', Post_Types::CASE, Post_Types::EVENT, Post_Types::REPORT ];

	public function register(): void {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
		add_action( 'save_post', [ $this, 'save_meta_box' ], 10, 2 );

		add_filter( 'pre_get_document_title', [ $this, 'document_title' ], 20 );
		add_filter( 'document_title_separator', static fn() => '|' );
		add_action( 'wp_head', [ $this, 'print_head' ], 1 );
		add_filter( 'wp_robots', [ $this, 'robots' ] );
		add_filter( 'wp_sitemaps_add_provider', [ $this, 'sitemap_providers' ], 10, 2 );
		add_filter( 'wp_sitemaps_post_types', [ $this, 'sitemap_post_types' ] );
		add_filter( 'wp_sitemaps_posts_query_args', [ $this, 'sitemap_exclude_noindex' ] );

		// Elementor: sección SEO en Ajustes de página (mismas metas).
		add_action( 'elementor/documents/register_controls', [ $this, 'elementor_controls' ] );
		add_action( 'elementor/document/after_save', [ $this, 'elementor_save' ], 10, 2 );
	}

	public function register_meta(): void {
		foreach ( self::TYPES as $type ) {
			foreach ( [ self::TITLE => 'string', self::DESC => 'string', self::IMAGE => 'integer', self::NOINDEX => 'boolean' ] as $key => $kind ) {
				register_post_meta( $type, $key, [ 'type' => $kind, 'single' => true, 'show_in_rest' => true, 'auth_callback' => static fn() => current_user_can( 'edit_posts' ) ] );
			}
		}
	}

	// ------------------------------------------------------------- Valores

	public static function title_for( int $id ): string {
		$custom = trim( (string) get_post_meta( $id, self::TITLE, true ) );
		if ( '' !== $custom ) {
			return $custom;
		}
		$name  = get_bloginfo( 'name' );
		$title = (int) get_option( 'page_on_front' ) === $id ? $name . ' | ' . get_bloginfo( 'description' ) : get_the_title( $id ) . ' | ' . $name;

		return trim( $title, ' |' );
	}

	public static function description_for( int $id ): string {
		$custom = trim( (string) get_post_meta( $id, self::DESC, true ) );
		if ( '' !== $custom ) {
			return $custom;
		}
		$text = has_excerpt( $id ) ? (string) get_post_field( 'post_excerpt', $id ) : '';
		if ( '' === $text && Post_Types::CASE === get_post_type( $id ) ) {
			$text = (string) get_post_meta( $id, 'headline', true );
		}
		if ( '' === $text ) {
			$text = wp_strip_all_tags( strip_shortcodes( (string) get_post_field( 'post_content', $id ) ) );
		}

		return self::trim( $text );
	}

	private static function trim( string $text, int $max = 158 ): string {
		$text = trim( preg_replace( '/\s+/', ' ', html_entity_decode( $text, ENT_QUOTES ) ) );
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut = mb_substr( $text, 0, $max );

		return rtrim( mb_substr( $cut, 0, (int) mb_strrpos( $cut, ' ' ) ), ' ,.;:' ) . '…';
	}

	private static function image_for( int $id ): string {
		$img = (int) get_post_meta( $id, self::IMAGE, true ) ?: (int) get_post_thumbnail_id( $id );
		if ( $img ) {
			$src = wp_get_attachment_image_src( $img, 'consis-hero' );
			if ( $src ) {
				return (string) $src[0];
			}
		}

		return (string) apply_filters( 'consis_seo_default_image', (string) wp_get_attachment_image_url( (int) get_option( 'consis_seo_default_image', 0 ), 'consis-hero' ) );
	}

	// ------------------------------------------------------------- Salida

	/**
	 * @param string $title Título calculado por WP.
	 */
	public function document_title( $title ) {
		if ( is_singular() ) {
			return self::title_for( (int) get_queried_object_id() );
		}

		return $title;
	}

	/**
	 * @param array<string, bool|string> $robots Directivas.
	 * @return array<string, bool|string>
	 */
	public function robots( array $robots ): array {
		if ( is_singular() && get_post_meta( (int) get_queried_object_id(), self::NOINDEX, true ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = false;
		}
		if ( is_search() || is_404() ) {
			$robots['noindex'] = true;
		}
		if ( ! isset( $robots['noindex'] ) ) {
			$robots['max-image-preview'] = 'large';
		}

		return $robots;
	}

	public function print_head(): void {
		if ( is_admin() || ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) ) {
			return;
		}

		$name = get_bloginfo( 'name' );
		if ( is_singular() ) {
			$id    = (int) get_queried_object_id();
			$title = self::title_for( $id );
			$desc  = self::description_for( $id );
			$url   = (string) get_permalink( $id );
			$image = self::image_for( $id );
			$type  = is_singular( 'post' ) ? 'article' : 'website';
		} else {
			$title = wp_get_document_title();
			$desc  = is_category() || is_tax() ? self::trim( wp_strip_all_tags( term_description() ) ) : '';
			$url   = is_front_page() ? home_url( '/' ) : (string) get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) );
			$image = (string) apply_filters( 'consis_seo_default_image', (string) wp_get_attachment_image_url( (int) get_option( 'consis_seo_default_image', 0 ), 'consis-hero' ) );
			$type  = 'website';
		}

		echo "\n<!-- SEO Consis -->\n";
		if ( '' !== $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		$og = [
			'og:locale'      => str_replace( '-', '_', get_bloginfo( 'language' ) ),
			'og:type'        => $type,
			'og:site_name'   => $name,
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:image'       => $image,
		];
		foreach ( array_filter( $og ) as $prop => $value ) {
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $prop ), esc_attr( $value ) );
		}
		printf( '<meta name="twitter:card" content="%s">' . "\n", '' !== $image ? 'summary_large_image' : 'summary' );
		if ( is_singular( 'post' ) ) {
			printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( get_the_date( 'c' ) ) );
			printf( '<meta property="article:modified_time" content="%s">' . "\n", esc_attr( get_the_modified_date( 'c' ) ) );
		}

		$graph = $this->graph( $title, $url );
		printf( '<script type="application/ld+json">%s</script>' . "\n", wp_json_encode( [ '@context' => 'https://schema.org', '@graph' => $graph ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo "<!-- /SEO Consis -->\n";
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function graph( string $title, string $url ): array {
		$home = home_url( '/' );
		$logo = (int) get_theme_mod( 'custom_logo' ) ?: (int) apply_filters( 'consis_seo_logo_id', 27 );
		$org  = [
			'@type' => 'Organization',
			'@id'   => $home . '#organization',
			'name'  => 'Consis International',
			'url'   => $home,
			'description' => 'Software core de seguros para aseguradoras en Latinoamérica desde 1987: Acsel Suite y sus módulos Claims, Reinsurance, Factory y Mobile.',
			'foundingDate' => '1987',
		];
		if ( $logo && wp_get_attachment_url( $logo ) ) {
			$org['logo'] = [ '@type' => 'ImageObject', 'url' => (string) wp_get_attachment_url( $logo ) ];
		}
		$same_as = array_filter( (array) apply_filters( 'consis_seo_same_as', [] ) );
		if ( $same_as ) {
			$org['sameAs'] = array_values( $same_as );
		}

		$graph = [
			$org,
			[
				'@type'     => 'WebSite',
				'@id'       => $home . '#website',
				'url'       => $home,
				'name'      => get_bloginfo( 'name' ),
				'inLanguage' => get_bloginfo( 'language' ),
				'publisher' => [ '@id' => $home . '#organization' ],
			],
		];

		$crumbs = $this->breadcrumbs();
		if ( count( $crumbs ) > 1 ) {
			$items = [];
			foreach ( $crumbs as $i => [ $name, $link ] ) {
				$items[] = [ '@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $link ];
			}
			$graph[] = [ '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items ];
		}

		if ( is_singular( 'post' ) ) {
			$graph[] = [
				'@type'         => 'BlogPosting',
				'headline'      => get_the_title(),
				'datePublished' => get_the_date( 'c' ),
				'dateModified'  => get_the_modified_date( 'c' ),
				'mainEntityOfPage' => $url,
				'publisher'     => [ '@id' => $home . '#organization' ],
				'author'        => [ '@id' => $home . '#organization' ],
			];
		}

		return $graph;
	}

	/**
	 * Migas: Inicio + ancestros (páginas) o página de listado (CPT/entradas).
	 *
	 * @return array<int, array{0: string, 1: string}>
	 */
	private function breadcrumbs(): array {
		if ( is_front_page() || ! is_singular() ) {
			return [];
		}
		$id     = (int) get_queried_object_id();
		$crumbs = [ [ __( 'Inicio', 'consis-core' ), home_url( '/' ) ] ];
		$parents = [
			'post'              => 'recursos/blog',
			Post_Types::CASE    => 'plataforma/casos-de-exito',
			Post_Types::EVENT   => 'recursos/eventos',
			Post_Types::REPORT  => 'recursos/reportes',
		];
		$type = get_post_type( $id );
		if ( isset( $parents[ $type ] ) ) {
			$page = get_page_by_path( $parents[ $type ] );
			if ( $page ) {
				foreach ( array_reverse( get_post_ancestors( $page ) ) as $anc ) {
					$crumbs[] = [ get_the_title( $anc ), (string) get_permalink( $anc ) ];
				}
				$crumbs[] = [ get_the_title( $page ), (string) get_permalink( $page ) ];
			}
		} else {
			foreach ( array_reverse( get_post_ancestors( $id ) ) as $anc ) {
				$crumbs[] = [ get_the_title( $anc ), (string) get_permalink( $anc ) ];
			}
		}
		$crumbs[] = [ get_the_title( $id ), (string) get_permalink( $id ) ];

		return $crumbs;
	}

	// ------------------------------------------------------------- Sitemap

	/**
	 * Sin sitemap de usuarios (autores) ni de etiquetas vacías.
	 *
	 * @param mixed  $provider Proveedor.
	 * @param string $name     Nombre.
	 */
	public function sitemap_providers( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	/**
	 * @param array<string, \WP_Post_Type> $types Tipos.
	 * @return array<string, \WP_Post_Type>
	 */
	public function sitemap_post_types( array $types ): array {
		unset( $types['consis_layout'], $types['elementor_library'], $types['attachment'] );

		return $types;
	}

	/**
	 * @param array<string, mixed> $args Argumentos de la consulta.
	 * @return array<string, mixed>
	 */
	public function sitemap_exclude_noindex( array $args ): array {
		$args['meta_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'relation' => 'OR',
			[ 'key' => self::NOINDEX, 'compare' => 'NOT EXISTS' ],
			[ 'key' => self::NOINDEX, 'value' => '1', 'compare' => '!=' ],
		];

		return $args;
	}

	// ------------------------------------------------------------- Caja de edición

	public function add_meta_box(): void {
		add_meta_box( 'consis-seo', __( 'SEO', 'consis-core' ), [ $this, 'render_meta_box' ], self::TYPES, 'normal', 'low' );
	}

	public function render_meta_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE );
		$title = (string) get_post_meta( $post->ID, self::TITLE, true );
		$desc  = (string) get_post_meta( $post->ID, self::DESC, true );
		$image = (int) get_post_meta( $post->ID, self::IMAGE, true );
		?>
		<p><label for="consis-seo-title"><strong><?php esc_html_e( 'Título SEO', 'consis-core' ); ?></strong> <span class="description"><?php esc_html_e( '(≈ 60 caracteres; vacío = "Título de la página | Consis International")', 'consis-core' ); ?></span></label><br>
			<input type="text" id="consis-seo-title" name="consis_seo_title" value="<?php echo esc_attr( $title ); ?>" class="widefat" maxlength="90" placeholder="<?php echo esc_attr( self::title_for( $post->ID ) ); ?>"></p>
		<p><label for="consis-seo-desc"><strong><?php esc_html_e( 'Meta descripción', 'consis-core' ); ?></strong> <span class="description"><?php esc_html_e( '(120–160 caracteres; aparece en Google y al compartir)', 'consis-core' ); ?></span></label><br>
			<textarea id="consis-seo-desc" name="consis_seo_description" rows="3" class="widefat" maxlength="320"><?php echo esc_textarea( $desc ); ?></textarea></p>
		<p><label for="consis-seo-image"><strong><?php esc_html_e( 'ID de imagen para redes (opcional)', 'consis-core' ); ?></strong> <span class="description"><?php esc_html_e( 'Vacío = imagen destacada.', 'consis-core' ); ?></span></label><br>
			<input type="number" id="consis-seo-image" name="consis_seo_image" value="<?php echo $image ? esc_attr( (string) $image ) : ''; ?>" min="0" style="width:10em"></p>
		<p><label><input type="checkbox" name="consis_seo_noindex" value="1" <?php checked( (bool) get_post_meta( $post->ID, self::NOINDEX, true ) ); ?>> <?php esc_html_e( 'Ocultar de buscadores (noindex) y del sitemap', 'consis-core' ); ?></label></p>
		<?php
	}

	/**
	 * @param int      $post_id ID.
	 * @param \WP_Post $post    Entrada.
	 */
	public function save_meta_box( $post_id, $post ): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) || ! in_array( $post->post_type, self::TYPES, true ) ) {
			return;
		}
		self::store(
			(int) $post_id,
			sanitize_text_field( wp_unslash( $_POST['consis_seo_title'] ?? '' ) ),
			sanitize_textarea_field( wp_unslash( $_POST['consis_seo_description'] ?? '' ) ),
			absint( $_POST['consis_seo_image'] ?? 0 ),
			! empty( $_POST['consis_seo_noindex'] )
		);
	}

	public static function store( int $id, string $title, string $desc, int $image, bool $noindex ): void {
		foreach ( [ self::TITLE => $title, self::DESC => $desc, self::IMAGE => $image ?: '', self::NOINDEX => $noindex ? '1' : '' ] as $key => $value ) {
			if ( '' === $value ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, $value );
			}
		}
	}

	// ------------------------------------------------------------- Elementor

	/**
	 * @param \Elementor\Core\Base\Document $document Documento.
	 */
	public function elementor_controls( $document ): void {
		if ( ! $document instanceof \Elementor\Core\DocumentTypes\PageBase && ! $document instanceof \Elementor\Core\DocumentTypes\Post ) {
			return;
		}
		$id = (int) $document->get_main_id();
		$document->start_controls_section( 'consis_seo_section', [ 'label' => esc_html__( 'SEO', 'consis-core' ), 'tab' => \Elementor\Controls_Manager::TAB_SETTINGS ] );
		$document->add_control( 'consis_seo_title', [ 'label' => esc_html__( 'Título SEO', 'consis-core' ), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => (string) get_post_meta( $id, self::TITLE, true ), 'label_block' => true ] );
		$document->add_control( 'consis_seo_description', [ 'label' => esc_html__( 'Meta descripción', 'consis-core' ), 'type' => \Elementor\Controls_Manager::TEXTAREA, 'rows' => 4, 'default' => (string) get_post_meta( $id, self::DESC, true ) ] );
		$document->add_control( 'consis_seo_noindex', [ 'label' => esc_html__( 'Ocultar de buscadores', 'consis-core' ), 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => get_post_meta( $id, self::NOINDEX, true ) ? 'yes' : '' ] );
		$document->end_controls_section();
	}

	/**
	 * @param \Elementor\Core\Base\Document $document Documento.
	 * @param array<string, mixed>          $data     Datos guardados.
	 */
	public function elementor_save( $document, $data ): void {
		$settings = $data['settings'] ?? null;
		if ( ! is_array( $settings ) || ! array_key_exists( 'consis_seo_description', $settings ) ) {
			return;
		}
		$id = (int) $document->get_main_id();
		self::store( $id, sanitize_text_field( (string) ( $settings['consis_seo_title'] ?? '' ) ), sanitize_textarea_field( (string) $settings['consis_seo_description'] ), (int) get_post_meta( $id, self::IMAGE, true ), 'yes' === ( $settings['consis_seo_noindex'] ?? '' ) );

		// La meta es la única fuente: no se guarda copia en los ajustes de
		// Elementor (si no, un guardado posterior pisaría lo editado en la caja SEO).
		$page = get_post_meta( $id, '_elementor_page_settings', true );
		if ( is_array( $page ) ) {
			unset( $page['consis_seo_title'], $page['consis_seo_description'], $page['consis_seo_noindex'] );
			update_post_meta( $id, '_elementor_page_settings', $page );
		}
	}
}
