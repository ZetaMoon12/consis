<?php
/**
 * Widget Listado de casos: acordeón con los casos del CPT consis_case
 * (cabecera de color con logo y etiquetas; reto, implementación, antes y
 * después, resultados, video y botones) y filtros opcionales por país y ramo.
 *
 * Los colores de cada caso se editan en el propio caso (Color 1 y 2).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Case_List;

use Consis\Core\Content\Case_View;
use Consis\Core\Content\Post_Types;
use Consis\Core\Content\Repository;
use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Consis\Core\Support\Assets;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

final class Case_List extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'case-list';
	}

	public function get_title(): string {
		return esc_html__( 'Listado de casos', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-accordion';
	}

	protected function motion_children(): string {
		return '.c-case';
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function needs_own_script( array $settings, bool $editor ): bool {
		return true;
	}

	protected function runtime_depends( array $settings, bool $editor ): array {
		// Ilustraciones animadas de los resultados (video con alfa): el cargador solo
		// se encola si algún caso mostrado tiene video (en el editor, siempre).
		if ( $editor ) {
			return [ Assets::HANDLE_LOTTIE ];
		}
		$ids   = 'selected' === ( $settings['selection'] ?? 'all' ) ? array_map( 'intval', (array) ( $settings['case_ids'] ?? [] ) ) : [];
		$cases = post_type_exists( Post_Types::CASE ) ? Repository::cases( $ids ) : [];
		foreach ( $cases as $case ) {
			foreach ( (array) ( $case['results'] ?? [] ) as $result ) {
				if ( ! empty( $result['video_webm'] ) || ! empty( $result['video_alpha'] ) ) {
					return [ Assets::HANDLE_LOTTIE ];
				}
			}
		}
		return [];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado', 'consis-core' ) ] );
		$this->register_section_content( [ 'title' => '', 'align' => 'center' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_cases', [ 'label' => esc_html__( 'Casos', 'consis-core' ) ] );

		$this->add_control(
			'selection',
			[
				'label'   => esc_html__( 'Mostrar', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => [
					'all'      => esc_html__( 'Todos los casos publicados', 'consis-core' ),
					'selected' => esc_html__( 'Casos seleccionados', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'case_ids',
			[
				'label'       => esc_html__( 'Casos', 'consis-core' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => Repository::case_options(),
				'condition'   => [ 'selection' => 'selected' ],
			]
		);

		$this->add_control(
			'open_first',
			[
				'label'   => esc_html__( 'Primer caso abierto', 'consis-core' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'single_open',
			[
				'label'   => esc_html__( 'Solo un caso abierto a la vez', 'consis-core' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'filters',
			[
				'label'       => esc_html__( 'Filtros por país y ramo', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => esc_html__( 'Usa las taxonomías País y Ramo de cada caso.', 'consis-core' ),
			]
		);

		$this->add_control(
			'consult_text',
			[
				'label'     => esc_html__( 'Botón de consultoría', 'consis-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => 'Agenda una consultoría',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'consult_link',
			[
				'label'   => esc_html__( 'Enlace de consultoría', 'consis-core' ),
				'type'    => Controls_Manager::URL,
				'default' => [ 'url' => '/contacto/#agenda' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style();
		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$ids   = 'selected' === ( $settings['selection'] ?? 'all' ) ? array_map( 'intval', (array) ( $settings['case_ids'] ?? [] ) ) : [];
		$cases = post_type_exists( Post_Types::CASE ) ? Repository::cases( $ids ) : [];

		$filters = [];
		if ( 'yes' === ( $settings['filters'] ?? '' ) ) {
			foreach ( [ 'country' => 'countries', 'line' => 'lines' ] as $key => $field ) {
				$terms = [];
				foreach ( $cases as $case ) {
					foreach ( $case[ $field ] as $term ) {
						$terms[ $term['slug'] ] = $term['name'];
					}
				}
				asort( $terms );
				if ( $terms ) {
					$filters[ $key ] = $terms;
				}
			}
		}

		$url = (string) ( $settings['consult_link']['url'] ?? '' );

		return [
			'cases'   => $cases,
			'filters' => $filters,
			'opts'    => [
				'consult_url'  => '' !== $url ? ( str_starts_with( $url, '/' ) ? home_url( $url ) : $url ) : home_url( '/contacto/#agenda' ),
				'consult_text' => (string) ( $settings['consult_text'] ?? '' ),
			],
		];
	}

	/**
	 * Lo usa la vista para pintar cada caso.
	 *
	 * @param array<string, mixed> $case Caso.
	 * @param array<string, mixed> $opts Opciones.
	 */
	public function render_case( array $case, array $opts ): void {
		Case_View::render( $case, $opts );
	}
}
