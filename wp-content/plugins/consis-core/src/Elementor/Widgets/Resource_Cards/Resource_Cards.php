<?php
/**
 * Widget Tarjetas de recursos: eventos (CPT), reportes (CPT) o tarjetas
 * manuales (Consis University, accesos de Recursos), en tres disposiciones:
 *  - feature: imagen grande con botón superpuesto y texto debajo.
 *  - cards:   tarjetas blancas con título, texto y enlace con flecha.
 *  - tiles:   mosaicos de color (degradado por tarjeta).
 *  - folder:  tarjetas tipo carpeta: cuerpo blanco y pestaña de color (Color 1) arriba a la izquierda.
 *  - stack3d: carrusel apilado en 3D (Reportes): la activa al frente y las vecinas detrás; al
 *             pasar, la siguiente se coloca encima de la anterior. Sin Swiper (JS propio, ~3 KB).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Resource_Cards;

use Consis\Core\Content\Post_Types;
use Consis\Core\Content\Repository;
use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Resource_Cards extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'resource-cards';
	}

	public function get_title(): string {
		return esc_html__( 'Tarjetas de recursos', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	protected function motion_children(): string {
		return '.c-res__item';
	}

	/**
	 * El JS propio solo hace falta con el resaltado secuencial de mosaicos (o en el editor).
	 *
	 * @param array<string, mixed> $settings Ajustes guardados.
	 */
	protected function needs_own_script( array $settings, bool $editor ): bool {
		return $editor
			|| 'stack3d' === ( $settings['layout'] ?? '' )
			|| ( 'yes' === ( $settings['tiles_cycle'] ?? '' ) && 'tiles' === ( $settings['layout'] ?? '' ) );
	}

	protected function is_dynamic_content(): bool {
		return 'manual' !== ( $this->raw_settings()['source'] ?? 'manual' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'align' => 'center' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_items', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ) ] );

		$this->add_control(
			'source',
			[
				'label'   => esc_html__( 'Origen', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'manual',
				'options' => [
					'manual'  => esc_html__( 'Manual', 'consis-core' ),
					'events'  => esc_html__( 'Eventos (próximos)', 'consis-core' ),
					'past'    => esc_html__( 'Eventos (pasados)', 'consis-core' ),
					'reports' => esc_html__( 'Reportes', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'layout',
			[
				'label'   => esc_html__( 'Disposición', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cards',
				'options' => [
					'feature' => esc_html__( 'Destacado (imagen grande)', 'consis-core' ),
					'cards'   => esc_html__( 'Tarjetas', 'consis-core' ),
					'tiles'   => esc_html__( 'Mosaicos de color', 'consis-core' ),
					'folder'  => esc_html__( 'Carpetas (pestaña de color)', 'consis-core' ),
					'stack3d' => esc_html__( 'Apilado 3D (carrusel)', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'tiles_cycle',
			[
				'label'       => esc_html__( 'Resaltar los mosaicos de uno en uno', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => esc_html__( 'Diseño AE: los mosaicos son blancos y cada uno se tiñe con su color (fundido 0,57 s, se mantiene 1 s, se apaga en 0,6 s) en orden y en bucle. Se detiene fuera de pantalla, con "reducir movimiento" y, si la animación móvil está desactivada, en móvil. En reposo (y sin movimiento) quedan blancos.', 'consis-core' ),
				'condition'   => [ 'layout' => 'tiles' ],
			]
		);

		$this->add_control(
			'tiles_cycle_step',
			[
				'label'       => esc_html__( 'Intervalo entre mosaicos (ms)', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 1767,
				'min'         => 700,
				'max'         => 5000,
				'step'        => 50,
				'description' => esc_html__( 'AE: 1767 ms.', 'consis-core' ),
				'condition'   => [ 'layout' => 'tiles', 'tiles_cycle' => 'yes' ],
			]
		);

		$this->add_control(
			'stack_start',
			[
				'label'       => esc_html__( 'Tarjeta inicial', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 2,
				'min'         => 1,
				'max'         => 24,
				'description' => esc_html__( 'Posición de la tarjeta que arranca al frente (en el diseño, la 2.ª).', 'consis-core' ),
				'condition'   => [ 'layout' => 'stack3d' ],
			]
		);

		$this->add_control(
			'stack_label',
			[
				'label'     => esc_html__( 'Nombre accesible del carrusel', 'consis-core' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => 'Reportes',
				'condition' => [ 'layout' => 'stack3d' ],
			]
		);

		$stack_colors = [
			'stack_color_side' => [ esc_html__( 'Color de las tarjetas de fondo', 'consis-core' ), '--stk-side' ],
			'stack_color_from' => [ esc_html__( 'Degradado de la activa: inicio', 'consis-core' ), '--stk-from' ],
			'stack_color_to'   => [ esc_html__( 'Degradado de la activa: final', 'consis-core' ), '--stk-to' ],
		];
		foreach ( $stack_colors as $id => [ $label, $var ] ) {
			$this->add_control(
				$id,
				[
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => [ '{{WRAPPER}} .c-res--stack3d' => $var . ': {{VALUE}};' ],
					'condition' => [ 'layout' => 'stack3d' ],
				]
			);
		}

		$this->add_control( 'tiles_flat', [ 'label' => esc_html__( 'Mosaicos planos (diseño de Servicios)', 'consis-core' ), 'type' => Controls_Manager::SWITCHER, 'default' => '', 'description' => esc_html__( 'Sin sombra, degradado horizontal, título y texto del mismo tamaño (SemiBold 17 / Regular 17), enlace al pie y esquinas de 20 px.', 'consis-core' ), 'condition' => [ 'layout' => 'tiles' ] ] );

		$this->add_control( 'limit',[ 'label' => esc_html__( 'Máximo', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'default' => 6, 'min' => 1, 'max' => 24, 'condition' => [ 'source!' => 'manual' ] ] );
		$this->add_control( 'link_text', [ 'label' => esc_html__( 'Texto del enlace', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'description' => esc_html__( 'Vacío: “Descargar reporte” / botón del evento.', 'consis-core' ), 'condition' => [ 'source!' => 'manual' ] ] );
		$this->add_control( 'empty_text', [ 'label' => esc_html__( 'Texto sin elementos', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Muy pronto anunciaremos nuevas fechas.', 'condition' => [ 'source!' => 'manual' ] ] );

		$repeater = new Repeater();
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'type' => Controls_Manager::MEDIA ] );
		$repeater->add_control( 'eyebrow', [ 'label' => esc_html__( 'Antetítulo', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Título' ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );
		$repeater->add_control( 'link_text', [ 'label' => esc_html__( 'Texto del enlace', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Ver más' ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL ] );
		$repeater->add_control( 'color_1', [ 'label' => esc_html__( 'Color 1 (mosaicos / pestaña de la carpeta)', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#1f7436' ] );
		$repeater->add_control( 'color_2', [ 'label' => esc_html__( 'Color 2 (mosaicos)', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#3fb456' ] );

		$this->add_control(
			'items',
			[
				'label'       => esc_html__( 'Tarjetas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [ [ 'title' => 'Título', 'text' => 'Texto de la tarjeta.' ] ],
				'condition'   => [ 'source' => 'manual' ],
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'          => esc_html__( 'Columnas', 'consis-core' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
				'selectors'      => [ '{{WRAPPER}} .c-res__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
				'condition'      => [ 'layout!' => [ 'feature', 'stack3d' ] ],
			]
		);

		$this->add_responsive_control(
			'focal_y',
			[
				'label'       => esc_html__( 'Encuadre vertical de la imagen', 'consis-core' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ '%' ],
				'range'       => [ '%' => [ 'min' => 0, 'max' => 100 ] ],
				'default'     => [ 'unit' => '%', 'size' => 50 ],
				'description' => esc_html__( '0% muestra la parte superior; 100%, la inferior.', 'consis-core' ),
				'selectors'   => [ '{{WRAPPER}} .c-res__img, {{WRAPPER}} .c-res__thumb' => 'object-position: 50% {{SIZE}}%;' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-res' => 'max-width: {{SIZE}}{{UNIT}};' ],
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
		$source = (string) ( $settings['source'] ?? 'manual' );
		$limit  = max( 1, (int) ( $settings['limit'] ?? 6 ) );
		$link   = trim( (string) ( $settings['link_text'] ?? '' ) );
		$items  = [];

		if ( in_array( $source, [ 'events', 'past' ], true ) && post_type_exists( Post_Types::EVENT ) ) {
			foreach ( array_slice( Repository::events( 'past' === $source ? 'past' : 'upcoming' ), 0, $limit ) as $e ) {
				$items[] = [
					'_id'       => 'e' . $e['id'],
					'image'     => $e['image'],
					'eyebrow'   => implode( ' · ', array_filter( [ $e['dates'], $e['place'] ] ) ),
					'title'     => $e['title'],
					'text'      => implode( ' ', array_filter( [ $e['summary'], $e['stand'] ? $e['stand'] . '.' : '' ] ) ),
					'link_text' => $e['past'] ? '' : ( $link ?: $e['cta_text'] ),
					'url'       => $e['cta_url'],
					'c1'        => '',
					'c2'        => '',
				];
			}
		} elseif ( 'reports' === $source && post_type_exists( Post_Types::REPORT ) ) {
			foreach ( array_slice( Repository::reports(), 0, $limit ) as $r ) {
				$items[] = [
					'_id'       => 'r' . $r['id'],
					'image'     => $r['image'],
					'eyebrow'   => '',
					'title'     => $r['title'],
					'text'      => $r['description'],
					'link_text' => $link ?: ( $r['is_free'] ? __( 'Descargar reporte', 'consis-core' ) : __( 'Solicitar reporte', 'consis-core' ) ),
					'url'       => $r['download'],
					'c1'        => '',
					'c2'        => '',
				];
			}
		} else {
			foreach ( (array) ( $settings['items'] ?? [] ) as $i ) {
				$items[] = [
					'_id'       => (string) ( $i['_id'] ?? '' ),
					'image'     => (int) ( $i['image']['id'] ?? 0 ),
					'eyebrow'   => (string) ( $i['eyebrow'] ?? '' ),
					'title'     => (string) ( $i['title'] ?? '' ),
					'text'      => (string) ( $i['text'] ?? '' ),
					'link_text' => (string) ( $i['link_text'] ?? '' ),
					'url'       => (string) ( $i['link']['url'] ?? '' ),
					'c1'        => sanitize_hex_color( (string) ( $i['color_1'] ?? '' ) ) ?: '',
					'c2'        => sanitize_hex_color( (string) ( $i['color_2'] ?? '' ) ) ?: '',
				];
			}
		}

		return [
			'items'  => $items,
			'layout' => in_array( $settings['layout'] ?? '', [ 'feature', 'cards', 'tiles', 'folder', 'stack3d' ], true ) ? $settings['layout'] : 'cards',
			'start'  => max( 1, (int) ( $settings['stack_start'] ?? 2 ) ),
			'label'  => trim( (string) ( $settings['stack_label'] ?? '' ) ) ?: __( 'Reportes', 'consis-core' ),
			'cycle'  => 'yes' === ( $settings['tiles_cycle'] ?? '' ) && 'tiles' === ( $settings['layout'] ?? '' ) ? max( 700, min( 5000, (int) ( $settings['tiles_cycle_step'] ?? 1767 ) ) ) : 0,
			'empty'  => 'manual' !== $source ? (string) ( $settings['empty_text'] ?? '' ) : '',
		];
	}
}
