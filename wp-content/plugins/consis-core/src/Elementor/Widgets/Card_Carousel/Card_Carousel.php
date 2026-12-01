<?php
/**
 * Widget Carrusel de tarjetas ("Un core, cinco módulos", Funcionalidades):
 * tarjetas con logo o título, texto, degradado propio y enlace. Swiper se
 * empaqueta dentro del JS de este widget: solo carga donde se usa.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Card_Carousel;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Section;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Card_Carousel extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Section;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'card-carousel';
	}

	public function get_title(): string {
		return esc_html__( 'Carrusel de tarjetas', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-slider-push';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_head', [ 'label' => esc_html__( 'Encabezado y botón', 'consis-core' ) ] );
		$this->register_section_content( [ 'title' => 'Un core, cinco módulos', 'button' => 'Ver módulos' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_cards', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'logo', [ 'label' => esc_html__( 'Logo (opcional)', 'consis-core' ), 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image', 'svg' ] ] );
		$repeater->add_control( 'title', [ 'label' => esc_html__( 'Título (si no hay logo)', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );
		$repeater->add_control( 'subtitle', [ 'label' => esc_html__( 'Subtítulo del título', 'consis-core' ), 'type' => Controls_Manager::TEXT ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );
		$repeater->add_control( 'link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL ] );
		$repeater->add_control( 'color_1', [ 'label' => esc_html__( 'Color 1 del degradado', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#203669' ] );
		$repeater->add_control( 'color_2', [ 'label' => esc_html__( 'Color 2 del degradado', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'default' => '#3f70dd' ] );

		$this->add_control(
			'cards',
			[
				'label'       => esc_html__( 'Tarjetas', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title || text.slice(0, 40) }}}',
				'default'     => [
					[ 'title' => 'Tarjeta 1', 'text' => 'Texto de la tarjeta.' ],
					[ 'title' => 'Tarjeta 2', 'text' => 'Texto de la tarjeta.' ],
				],
			]
		);

		$this->add_responsive_control(
			'per_view',
			[
				'label'          => esc_html__( 'Tarjetas visibles', 'consis-core' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'step'           => 0.05,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'description'    => esc_html__( 'Número entero = tarjetas completas; avanza de una en una. Un decimal (p. ej. 3.6) deja asomar la siguiente.', 'consis-core' ),
			]
		);

		$this->add_control(
			'space',
			[
				'label'   => esc_html__( 'Separación (px)', 'consis-core' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 20,
			]
		);

		$this->add_control(
			'bleed',
			[
				'label'       => esc_html__( 'Sangrar hasta el borde', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => esc_html__( 'Si se activa, la pista llega hasta el borde derecho de la ventana. Desactivado: queda dentro del contenedor del sitio.', 'consis-core' ),
			]
		);

		$this->add_control(
			'arrows',
			[
				'label'   => esc_html__( 'Flechas', 'consis-core' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'       => esc_html__( 'Avance automático', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => esc_html__( 'La tira avanza sola (AE "CAJAS ACSEL": paso de 0.9 s y pausa de 1.2 s). Se detiene al pasar el cursor, con el foco, al tocar, fuera de pantalla y con "reducir movimiento".', 'consis-core' ),
			]
		);

		$this->add_control(
			'autoplay_speed',
			[
				'label'     => esc_html__( 'Duración del paso (ms)', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 300,
				'max'       => 2000,
				'step'      => 50,
				'default'   => 900,
				'condition' => [ 'autoplay' => 'yes' ],
			]
		);

		$this->add_control(
			'autoplay_pause',
			[
				'label'     => esc_html__( 'Pausa entre pasos (ms)', 'consis-core' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 300,
				'max'       => 5000,
				'step'      => 50,
				'default'   => 1200,
				'condition' => [ 'autoplay' => 'yes' ],
			]
		);

		$this->end_controls_section();

		$this->register_section_style( [ 'title' => 'h2', 'subtitle' => 'small' ] );

		$this->start_controls_section( 'section_style_cards', [ 'label' => esc_html__( 'Tarjetas', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_responsive_control(
			'card_min_height',
			[
				'label'      => esc_html__( 'Altura mínima', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 80, 'max' => 600 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-carousel__card' => 'min-height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'logo_width',
			[
				'label'      => esc_html__( 'Ancho del logo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 40, 'max' => 400 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-carousel__logo' => 'width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'card_title_typography',
				'label'    => esc_html__( 'Título', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-carousel__title',
				'global'   => [ 'default' => 'globals/typography?id=h4' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'card_text_typography',
				'label'    => esc_html__( 'Texto', 'consis-core' ),
				'selector' => '{{WRAPPER}} .c-carousel__text',
				'global'   => [ 'default' => 'globals/typography?id=small' ],
			]
		);

		$this->add_control(
			'card_color',
			[
				'label'     => esc_html__( 'Color del texto', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-carousel__card' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'card_radius',
			[
				'label'      => esc_html__( 'Radio', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'selectors'  => [ '{{WRAPPER}} .c-carousel__card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'arrow_color',
			[
				'label'     => esc_html__( 'Color de las flechas', 'consis-core' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .c-carousel__arrow' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();

		$this->register_motion_section();
	}

	/**
	 * Configuración que lee carousel.js.
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$num = static fn( $v, float $d ): float => is_numeric( $v ) ? max( 1.0, (float) $v ) : $d;

		$config = [
			'desktop' => $num( $settings['per_view'] ?? null, 3.0 ),
			'tablet'  => $num( $settings['per_view_tablet'] ?? null, 2.0 ),
			'mobile'  => $num( $settings['per_view_mobile'] ?? null, 1.0 ),
			'space'   => (int) ( $settings['space'] ?? 20 ),
		];
		if ( 'yes' === ( $settings['autoplay'] ?? '' ) ) {
			$config['autoplay'] = [
				'speed' => max( 300, (int) ( $settings['autoplay_speed'] ?? 900 ) ),
				'pause' => max( 300, (int) ( $settings['autoplay_pause'] ?? 1200 ) ),
			];
		}

		return [ 'config' => $config ];
	}
}
