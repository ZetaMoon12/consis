<?php
/**
 * Widget Grid de funcionalidades: tarjetas con imagen (3D), título, texto y
 * enlace, en grid de columnas responsive o en carrusel (Swiper compartido,
 * solo se carga en modo carrusel).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Features;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Card_Style;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Consis\Core\Support\Assets;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Features extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Card_Style;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'features';
	}

	public function get_title(): string {
		return esc_html__( 'Grid de funcionalidades', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	protected function motion_children(): string {
		return 'grid' === ( $this->raw_settings()['layout'] ?? 'grid' ) ? '.c-features__item' : '';
	}

	protected function needs_own_script( array $settings, bool $editor ): bool {
		return $editor || 'carousel' === ( $settings['layout'] ?? 'grid' );
	}

	protected function runtime_depends( array $settings, bool $editor ): array {
		// Ilustraciones animadas por tarjeta (video con alfa): cargador de video.
		if ( ! $editor ) {
			$has = false;
			foreach ( (array) ( $settings['items'] ?? [] ) as $item ) {
				if ( ! empty( $item['anim_webm']['url'] ) || ! empty( $item['anim_alpha_mp4']['url'] ) ) {
					$has = true;
					break;
				}
			}
			if ( ! $has ) {
				return [];
			}
		}

		return [ Assets::HANDLE_LOTTIE ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'title' => 'Funcionalidades' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_items', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'image', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$repeater->add_control( 'anim_webm', [ 'label' => esc_html__( 'Ilustración animada: WebM (con alfa)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'video' ], 'description' => esc_html__( 'Opcional. Sustituye a la imagen; se reproduce en bucle al entrar en pantalla.', 'consis-core' ) ] );
		$repeater->add_control( 'anim_alpha_mp4', [ 'label' => esc_html__( 'Ilustración animada: MP4 alfa apilado (Safari)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'video' ] ] );
		$repeater->add_control( 'anim_poster', [ 'label' => esc_html__( 'Ilustración animada: póster', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image' ], 'description' => esc_html__( 'Se ve mientras carga y con "reducir movimiento".', 'consis-core' ) ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => esc_html__( 'Funcionalidad', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto (opcional)', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace (opcional)', 'consis-core' ), 'type' => Controls_Manager::URL ] );

		$this->add_control(
			'items',
			[
				'label'       => esc_html__( 'Tarjetas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => [ [ 'title' => 'Funcionalidad 1' ], [ 'title' => 'Funcionalidad 2' ] ],
			]
		);

		$this->add_control(
			'layout',
			[
				'label'   => esc_html__( 'Disposición', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => [
					'grid'     => esc_html__( 'Grid', 'consis-core' ),
					'carousel' => esc_html__( 'Carrusel', 'consis-core' ),
				],
			]
		);

		$this->add_control(
			'variant',
			[
				'label'   => esc_html__( 'Estilo de tarjeta', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'illustration',
				'options' => [
					'illustration' => esc_html__( 'Ilustración arriba, título abajo', 'consis-core' ),
					'photo'        => esc_html__( 'Foto a sangre + título y texto', 'consis-core' ),
					'horizontal'   => esc_html__( 'Imagen a la izquierda, texto a la derecha', 'consis-core' ),
					'text'         => esc_html__( 'Solo texto (tarjeta con borde)', 'consis-core' ),
					'outline'      => esc_html__( 'Solo texto con borde en degradado azul y check (diseño de las internas de Servicios)', 'consis-core' ),
				],
			]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'          => esc_html__( 'Columnas (grid)', 'consis-core' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '2',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
				'selectors'      => [ '{{WRAPPER}} .c-features__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
				'condition'      => [ 'layout' => 'grid' ],
			]
		);

		$this->add_responsive_control(
			'per_view',
			[
				'label'          => esc_html__( 'Tarjetas visibles (carrusel)', 'consis-core' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'step'           => 0.1,
				'default'        => 3.6,
				'tablet_default' => 2.3,
				'mobile_default' => 1.2,
				'condition'      => [ 'layout' => 'carousel' ],
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'     => esc_html__( 'Avance automático', 'consis-core' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ 'layout' => 'carousel' ],
			]
		);

		$this->add_control(
			'autoplay_speed',
			[
				'label'       => esc_html__( 'Duración del paso (ms)', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 300,
				'max'         => 2000,
				'step'        => 50,
				'default'     => 800,
				'description' => esc_html__( 'AE: 530-1200 ms según la página.', 'consis-core' ),
				'condition'   => [ 'layout' => 'carousel', 'autoplay' => 'yes' ],
			]
		);

		$this->add_control(
			'autoplay_pause',
			[
				'label'       => esc_html__( 'Pausa entre pasos (ms)', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 300,
				'max'         => 5000,
				'step'        => 50,
				'default'     => 1400,
				'description' => esc_html__( 'AE: 600-2000 ms según la página. Se detiene al pasar el cursor, con el foco, fuera de pantalla y con "reducir movimiento".', 'consis-core' ),
				'condition'   => [ 'layout' => 'carousel', 'autoplay' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-features' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h3' ] );

		$this->start_controls_section( 'section_style_cards', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'item_title_typography', 'label' => esc_html__( 'Título', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-features__title', 'global' => [ 'default' => 'globals/typography?id=secondary' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'item_text_typography', 'label' => esc_html__( 'Texto', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-features__text', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );
		$this->add_control( 'item_color', [ 'label' => esc_html__( 'Color del texto', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-features__card' => 'color: {{VALUE}};' ] ] );
		$this->add_responsive_control(
			'image_height',
			[
				'label'      => esc_html__( 'Alto de la imagen', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 60, 'max' => 400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-features__media' => 'height: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->register_card_style( 'item', '{{WRAPPER}} .c-features__card', [ 'label' => esc_html__( 'Tarjeta', 'consis-core' ) ] );
		$this->end_controls_section();

		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$num = static fn( $v, float $d ): float => is_numeric( $v ) ? max( 1.0, (float) $v ) : $d;

		$config = [
			'desktop' => $num( $settings['per_view'] ?? null, 3.6 ),
			'tablet'  => $num( $settings['per_view_tablet'] ?? null, 2.3 ),
			'mobile'  => $num( $settings['per_view_mobile'] ?? null, 1.2 ),
			'space'   => 16,
		];

		// Avance automático (AE: una tarjeta por paso, mueve 0.55-1.2 s, pausa 0.6-2 s).
		if ( 'yes' === ( $settings['autoplay'] ?? 'yes' ) ) {
			$config['autoplay'] = [
				'speed' => max( 300, (int) ( $settings['autoplay_speed'] ?? 800 ) ),
				'pause' => max( 300, (int) ( $settings['autoplay_pause'] ?? 1400 ) ),
			];
		}

		return [ 'config' => $config ];
	}
}
