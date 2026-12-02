<?php
/**
 * Widget Listado del blog: artículo destacado + rejilla de tarjetas con
 * imagen, conectado a las entradas (posts). Paginador por AJAX (REST, ver
 * Rest.php) con respaldo de enlaces normales (?pag=N) cuando no hay JS.
 *
 * Los editores pueden previsualizar borradores añadiendo ?consis_borradores=1
 * a la URL (solo con sesión iniciada y permiso de edición).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Blog_Grid;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

final class Blog_Grid extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	public const PAGE_VAR    = 'pag';
	public const PREVIEW_VAR = 'consis_borradores';

	protected function slug(): string {
		return 'blog-grid';
	}

	public function get_title(): string {
		return esc_html__( 'Listado del blog', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-posts-masonry';
	}

	protected function motion_children(): string {
		return '.c-blog__item';
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'button' => 'Suscríbete al blog', 'align' => 'center' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_query', [ 'label' => esc_html__( 'Artículos', 'consis-core' ) ] );

		$this->add_control( 'per_page', [ 'label' => esc_html__( 'Tarjetas por página (sin contar el destacado)', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 6, 'min' => 1, 'max' => 24 ] );

		$categories = [ '' => esc_html__( 'Todas', 'consis-core' ) ];
		foreach ( get_categories( [ 'hide_empty' => false ] ) as $cat ) {
			$categories[ (string) $cat->term_id ] = $cat->name;
		}
		$this->add_control( 'category', [ 'label' => esc_html__( 'Categoría', 'consis-core' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => $categories ] );

		$this->add_control( 'featured', [ 'label' => esc_html__( 'Primer artículo destacado', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'show_excerpt', [ 'label' => esc_html__( 'Mostrar extracto', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ] );
		$this->add_control( 'show_meta', [ 'label' => esc_html__( 'Mostrar fecha y categoría', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'pagination', [ 'label' => esc_html__( 'Paginación', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ] );

		$this->add_responsive_control(
			'columns',
			[
				'label'          => esc_html__( 'Columnas', 'consis-core' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
				'selectors'      => [ '{{WRAPPER}} .c-blog__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
			]
		);

		$this->add_control( 'empty_text', [ 'label' => esc_html__( 'Texto sin artículos', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Pronto publicaremos el primer artículo. Suscríbete para recibirlo.' ] );

		$this->end_controls_section();

		$this->register_section_style();
		$this->register_motion_section();
	}


	/**
	 * Configuración que viaja al navegador (firmada) para pedir páginas por REST.
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	private function build_config( array $settings, bool $preview ): array {
		$base = get_permalink( (int) get_queried_object_id() );
		$base = is_string( $base ) && '' !== $base ? $base : home_url( '/' );
		$base = remove_query_arg( self::PAGE_VAR, $base );
		if ( $preview ) {
			$base = add_query_arg( self::PREVIEW_VAR, '1', $base );
		}

		return [
			'per_page'     => max( 1, min( 24, (int) ( $settings['per_page'] ?? 6 ) ) ),
			'category'     => (int) ( $settings['category'] ?? 0 ),
			'featured'     => 'yes' === ( $settings['featured'] ?? '' ),
			'show_meta'    => 'yes' === ( $settings['show_meta'] ?? '' ),
			'show_excerpt' => 'yes' === ( $settings['show_excerpt'] ?? '' ),
			'paginate'     => 'yes' === ( $settings['pagination'] ?? '' ),
			'base'         => $base,
		];
	}

	/**
	 * @param array<string, mixed> $cfg Configuración.
	 */
	public static function sign( array $cfg ): string {
		return hash_hmac( 'sha256', (string) wp_json_encode( $cfg ), wp_salt( 'auth' ) );
	}

	/**
	 * Valida y normaliza una configuración recibida del cliente.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function verify_config( string $json, string $sig ): ?array {
		$cfg = json_decode( $json, true );
		if ( ! is_array( $cfg ) || ! hash_equals( self::sign( $cfg ), $sig ) ) {
			return null;
		}

		return [
			'per_page'     => max( 1, min( 24, (int) ( $cfg['per_page'] ?? 6 ) ) ),
			'category'     => (int) ( $cfg['category'] ?? 0 ),
			'featured'     => ! empty( $cfg['featured'] ),
			'show_meta'    => ! empty( $cfg['show_meta'] ),
			'show_excerpt' => ! empty( $cfg['show_excerpt'] ),
			'paginate'     => ! empty( $cfg['paginate'] ),
			'base'         => esc_url_raw( (string) ( $cfg['base'] ?? '' ) ),
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function shape( \WP_Post $post, bool $preview ): array {
		$cats = get_the_category( $post->ID );

		return [
			'id'      => $post->ID,
			'title'   => get_the_title( $post ),
			'url'     => $preview && 'publish' !== $post->post_status ? (string) get_preview_post_link( $post ) : (string) get_permalink( $post ),
			'image'   => (int) get_post_thumbnail_id( $post ),
			'excerpt' => get_the_excerpt( $post ),
			'date'    => get_the_date( '', $post ),
			'cat'     => $cats ? $cats[0]->name : '',
			'draft'   => 'publish' !== $post->post_status,
		];
	}

	/**
	 * Destacado (la entrada más reciente, siempre visible) y tarjetas de la
	 * página pedida (el destacado no se repite en la rejilla).
	 *
	 * @param array<string, mixed> $cfg Configuración.
	 * @return array{feat: array<string, mixed>|null, posts: array<int, array<string, mixed>>, page: int, pages: int}
	 */
	public static function fetch( array $cfg, int $page, bool $preview = false ): array {
		$args = [
			'post_type'           => 'post',
			'post_status'         => $preview ? [ 'publish', 'draft', 'pending', 'future' ] : 'publish',
			'ignore_sticky_posts' => true,
		];
		if ( ! empty( $cfg['category'] ) ) {
			$args['cat'] = (int) $cfg['category'];
		}

		$feat = null;
		if ( ! empty( $cfg['featured'] ) ) {
			$first = new \WP_Query( $args + [ 'posts_per_page' => 1, 'no_found_rows' => true ] );
			if ( $first->posts ) {
				$feat                 = self::shape( $first->posts[0], $preview );
				$args['post__not_in'] = [ $first->posts[0]->ID ];
			}
		}

		$per   = max( 1, (int) $cfg['per_page'] );
		$page  = max( 1, $page );
		$query = new \WP_Query( $args + [ 'posts_per_page' => $per, 'paged' => $page ] );
		$pages = max( 1, (int) $query->max_num_pages );
		if ( $page > $pages ) {
			$page  = $pages;
			$query = new \WP_Query( $args + [ 'posts_per_page' => $per, 'paged' => $page ] );
		}

		$posts = [];
		foreach ( $query->posts as $post ) {
			$posts[] = self::shape( $post, $preview );
		}

		return [ 'feat' => $feat, 'posts' => $posts, 'page' => $page, 'pages' => $pages ];
	}

	private static function page_url( string $base, int $n ): string {
		return $n > 1 ? add_query_arg( self::PAGE_VAR, $n, $base ) : remove_query_arg( self::PAGE_VAR, $base );
	}

	/**
	 * Paginador con enlaces normales (funciona sin JS; el JS los intercepta).
	 */
	public static function pager( int $page, int $pages, string $base ): string {
		if ( $pages < 2 ) {
			return '';
		}

		$items = [];
		$link  = static function ( int $n, string $label, string $class, string $aria, string $rel = '' ) use ( $base ): string {
			return sprintf(
				'<li><a class="c-blog__pg %1$s" href="%2$s" aria-label="%3$s"%4$s data-pag="%5$d">%6$s</a></li>',
				esc_attr( $class ),
				esc_url( self::page_url( $base, $n ) ),
				esc_attr( $aria ),
				'' !== $rel ? ' rel="' . esc_attr( $rel ) . '"' : '',
				$n,
				$label
			);
		};

		if ( $page > 1 ) {
			$items[] = $link( $page - 1, '<span aria-hidden="true">‹</span> ' . esc_html__( 'Anterior', 'consis-core' ), 'c-blog__pg--prev', __( 'Página anterior', 'consis-core' ), 'prev' );
		}

		$shown = array_unique( array_filter( [ 1, $page - 1, $page, $page + 1, $pages ], static fn( $n ) => $n >= 1 && $n <= $pages ) );
		sort( $shown );
		$last = 0;
		foreach ( $shown as $n ) {
			if ( $n - $last > 1 ) {
				$items[] = '<li><span class="c-blog__pg c-blog__pg--gap" aria-hidden="true">…</span></li>';
			}
			if ( $n === $page ) {
				/* translators: %d: número de página */
				$items[] = sprintf( '<li><span class="c-blog__pg is-current" aria-current="page" aria-label="%s">%d</span></li>', esc_attr( sprintf( __( 'Página %d, actual', 'consis-core' ), $n ) ), $n );
			} else {
				/* translators: %d: número de página */
				$items[] = $link( $n, (string) $n, '', sprintf( __( 'Ir a la página %d', 'consis-core' ), $n ) );
			}
			$last = $n;
		}

		if ( $page < $pages ) {
			$items[] = $link( $page + 1, esc_html__( 'Siguiente', 'consis-core' ) . ' <span aria-hidden="true">›</span>', 'c-blog__pg--next', __( 'Página siguiente', 'consis-core' ), 'next' );
		}

		return '<nav class="c-blog__pages" aria-label="' . esc_attr__( 'Páginas del blog', 'consis-core' ) . '"><ul>' . implode( '', $items ) . '</ul></nav>';
	}

	/**
	 * Tarjeta (enlace) de una entrada.
	 *
	 * @param array<string, mixed> $post Datos de la entrada.
	 * @param array<string, mixed> $cfg  Configuración.
	 */
	public static function render_card( array $post, bool $big, array $cfg ): void {
		$classes = 'c-blog__card' . ( $big ? ' c-blog__card--feat' : '' ) . ( $post['image'] ? '' : ' is-noimage' );
		?>
		<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( (string) $post['url'] ); ?>">
			<span class="c-blog__media">
				<?php
				if ( $post['image'] ) {
					echo wp_get_attachment_image(
						(int) $post['image'],
						$big ? 'consis-hero' : 'consis-card',
						false,
						[
							'class'    => 'c-blog__img',
							'loading'  => $big ? 'eager' : 'lazy',
							'decoding' => 'async',
							'alt'      => '',
							'sizes'    => $big ? '(max-width: 767px) 92vw, 1200px' : '(max-width: 767px) 92vw, 400px',
						]
					);
				}
				?>
			</span>
			<span class="c-blog__body">
				<?php if ( ! empty( $cfg['show_meta'] ) && ( $post['cat'] || $post['date'] ) ) : ?>
					<span class="c-blog__meta">
						<?php if ( $post['draft'] ) : ?><span class="c-blog__draft"><?php esc_html_e( 'Borrador', 'consis-core' ); ?></span><?php endif; ?>
						<?php echo esc_html( implode( ' · ', array_filter( [ $post['cat'], $post['date'] ] ) ) ); ?>
					</span>
				<?php endif; ?>
				<span class="c-blog__title"><?php echo esc_html( (string) $post['title'] ); ?></span>
				<?php if ( ! empty( $cfg['show_excerpt'] ) && '' !== $post['excerpt'] ) : ?>
					<span class="c-blog__excerpt"><?php echo esc_html( wp_trim_words( (string) $post['excerpt'], $big ? 32 : 20 ) ); ?></span>
				<?php endif; ?>
			</span>
		</a>
		<?php
	}

	/**
	 * HTML de la zona que se reemplaza por AJAX: rejilla + paginador.
	 *
	 * @param array<int, array<string, mixed>> $posts Tarjetas.
	 * @param array<string, mixed>             $cfg   Configuración.
	 */
	public static function results_html( array $posts, int $page, int $pages, array $cfg, string $empty_text = '' ): string {
		ob_start();
		if ( $posts ) {
			echo '<ul class="c-blog__grid" role="list">';
			foreach ( $posts as $post ) {
				echo '<li class="c-blog__item">';
				self::render_card( $post, false, $cfg );
				echo '</li>';
			}
			echo '</ul>';
			if ( ! empty( $cfg['paginate'] ) ) {
				echo self::pager( $page, $pages, (string) $cfg['base'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en pager().
			}
		} elseif ( '' !== $empty_text ) {
			echo '<p class="c-blog__empty">' . esc_html( $empty_text ) . '</p>';
		}

		return (string) ob_get_clean();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$page    = max( 1, absint( $_GET[ self::PAGE_VAR ] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$preview = ! empty( $_GET[ self::PREVIEW_VAR ] ) && current_user_can( 'edit_posts' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$cfg     = $this->build_config( $settings, $preview );
		$data    = self::fetch( $cfg, $page, $preview );

		return [
			'cfg'     => $cfg,
			'sig'     => self::sign( $cfg ),
			'feat'    => $data['feat'],
			'page'    => $data['page'],
			'pages'   => $data['pages'],
			'preview' => $preview,
			'has'     => (bool) ( $data['feat'] || $data['posts'] ),
			'results' => self::results_html( $data['posts'], $data['page'], $data['pages'], $cfg, '' ),
		];
	}
}
