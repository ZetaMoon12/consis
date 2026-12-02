<?php
/**
 * Endpoint REST del paginador del blog: GET /wp-json/consis/v1/blog.
 *
 * Recibe la configuración firmada del widget (cfg + sig) y el número de
 * página; devuelve el HTML de la rejilla y el paginador. Solo entradas
 * publicadas; la firma (HMAC) impide pedir consultas arbitrarias.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Blog_Grid;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Rest implements Service {

	public function register(): void {
		add_action( 'rest_api_init', [ $this, 'routes' ] );
	}

	public function routes(): void {
		register_rest_route(
			'consis/v1',
			'/blog',
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'handle' ],
				'permission_callback' => '__return_true',
				'args'                => [
					Blog_Grid::PAGE_VAR => [ 'type' => 'integer', 'default' => 1, 'sanitize_callback' => 'absint' ],
					'cfg'               => [ 'type' => 'string', 'required' => true, 'sanitize_callback' => 'wp_unslash' ],
					'sig'               => [ 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ],
				],
			]
		);
	}

	public function handle( \WP_REST_Request $request ) {
		$cfg = Blog_Grid::verify_config( (string) $request->get_param( 'cfg' ), (string) $request->get_param( 'sig' ) );
		if ( null === $cfg ) {
			return new \WP_Error( 'consis_blog_cfg', __( 'Solicitud no válida.', 'consis-core' ), [ 'status' => 400 ] );
		}

		$data = Blog_Grid::fetch( $cfg, max( 1, (int) $request->get_param( Blog_Grid::PAGE_VAR ) ) );

		return new \WP_REST_Response(
			[
				'html'  => Blog_Grid::results_html( $data['posts'], $data['page'], $data['pages'], $cfg ),
				'page'  => $data['page'],
				'pages' => $data['pages'],
				/* translators: 1: página actual, 2: total de páginas */
				'label' => sprintf( __( 'Página %1$d de %2$d', 'consis-core' ), $data['page'], $data['pages'] ),
			]
		);
	}
}
