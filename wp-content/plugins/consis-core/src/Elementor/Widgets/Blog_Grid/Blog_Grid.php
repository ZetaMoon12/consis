<?php
/**
 * Widget Listado del blog: artículo destacado + rejilla de tarjetas con
 * imagen, conectado a las entradas (posts) y con paginación propia (?pg=N).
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

	public const PAGE_VAR    = 'pg';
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

		$this->add_control( 'per_page', [ 'label' => esc_html__( 'Artículos por página', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 7, 'min' => 1, 'max' => 24 ] );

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
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$page     = max( 1, absint( $_GET[ self::PAGE_VAR ] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per_page = max( 1, (int) ( $settings['per_page'] ?? 7 ) );
		$preview  = ! empty( $_GET[ self::PREVIEW_VAR ] ) && current_user_can( 'edit_posts' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$args = [
			'post_type'           => 'post',
			'post_status'         => $preview ? [ 'publish', 'draft', 'pending', 'future' ] : 'publish',
			'posts_per_page'      => $per_page,
			'paged'               => $page,
			'ignore_sticky_posts' => false,
		];
		if ( '' !== (string) ( $settings['category'] ?? '' ) ) {
			$args['cat'] = (int) $settings['category'];
		}

		$query = new \WP_Query( $args );
		$posts = [];
		foreach ( $query->posts as $post ) {
			$cats    = get_the_category( $post->ID );
			$posts[] = [
				'id'      => $post->ID,
				'title'   => get_the_title( $post ),
				'url'     => $preview && 'publish' !== $post->post_status ? (string) get_preview_post_link( $post ) : (string) get_permalink( $post ),
				'image'   => (int) get_post_thumbnail_id( $post ),
				'excerpt' => get_the_excerpt( $post ),
				'date'    => get_the_date( '', $post ),
				'iso'     => get_the_date( 'c', $post ),
				'cat'     => $cats ? $cats[0]->name : '',
				'draft'   => 'publish' !== $post->post_status,
			];
		}

		$links = '';
		if ( 'yes' === ( $settings['pagination'] ?? '' ) && $query->max_num_pages > 1 ) {
			$links = (string) paginate_links(
				[
					'base'      => esc_url_raw( add_query_arg( self::PAGE_VAR, '%#%' ) ),
					'format'    => '',
					'current'   => $page,
					'total'     => (int) $query->max_num_pages,
					'prev_text' => esc_html__( 'Anterior', 'consis-core' ),
					'next_text' => esc_html__( 'Siguiente', 'consis-core' ),
					'type'      => 'list',
				]
			);
		}

		return [
			'posts'    => $posts,
			'links'    => $links,
			'featured' => 'yes' === ( $settings['featured'] ?? '' ) && 1 === $page,
			'preview'  => $preview,
		];
	}
}
