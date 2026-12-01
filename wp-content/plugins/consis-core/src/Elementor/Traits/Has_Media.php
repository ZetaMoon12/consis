<?php
/**
 * Medio animado compartido: imagen, Lottie (JSON o .lottie) o video en loop
 * (WebM + MP4 con poster). Tamaño y proporción responsive para evitar CLS.
 *
 * La imagen puede marcarse como prioritaria (hero: sin lazy y con
 * fetchpriority="high"). Lottie y video se cargan perezosamente con el
 * runtime consis-lottie (assets/src/runtime/lottie-loader.js).
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Traits;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Css_Filter;
use Elementor\Group_Control_Image_Size;
use Elementor\Utils;

defined( 'ABSPATH' ) || exit;

trait Has_Media {

	/**
	 * @param array{label?: string, default_type?: string, priority?: bool} $args Opciones.
	 */
	protected function register_media_content( string $prefix, array $args = [] ): void {
		$args += [
			'label'        => esc_html__( 'Medio', 'consis-core' ),
			'default_type' => 'image',
			'priority'     => false,
		];

		$this->add_control(
			"{$prefix}_type",
			[
				'label'   => $args['label'],
				'type'    => Controls_Manager::SELECT,
				'default' => $args['default_type'],
				'options' => [
					'none'    => esc_html__( 'Ninguno', 'consis-core' ),
					'image'   => esc_html__( 'Imagen', 'consis-core' ),
					'orbital' => esc_html__( 'Orbital (centro + nodos girando)', 'consis-core' ),
					'lottie'  => esc_html__( 'Animación Lottie', 'consis-core' ),
					'video'   => esc_html__( 'Video en loop', 'consis-core' ),
				],
			]
		);

		// Animación continua de la imagen (CSS, sin JavaScript).
		$this->add_control(
			"{$prefix}_idle",
			[
				'label'       => esc_html__( 'Animación de la imagen', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'none',
				'options'     => [
					'none'  => esc_html__( 'Ninguna', 'consis-core' ),
					'float' => esc_html__( 'Flotación suave', 'consis-core' ),
					'sway'  => esc_html__( 'Balanceo 3D suave', 'consis-core' ),
					'spin'  => esc_html__( 'Rotación lenta (aros, anillos)', 'consis-core' ),
					'rings' => esc_html__( 'Aros girando sobre la imagen (centrados)', 'consis-core' ),
					'flip'  => esc_html__( 'Giro 3D con volumen (frente y reverso)', 'consis-core' ),
				],
				'description' => esc_html__( 'Se desactiva con "reducir movimiento" del sistema. En el giro 3D la imagen gana grosor y brillo para no parecer una calcomanía.', 'consis-core' ),
				'condition'   => [ "{$prefix}_type" => 'image' ],
			]
		);

		$this->add_control(
			"{$prefix}_image_back",
			[
				'label'       => esc_html__( 'Imagen del reverso', 'consis-core' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => esc_html__( 'Opcional. Vacío: el reverso repite el frente.', 'consis-core' ),
				'condition'   => [ "{$prefix}_type" => 'image', "{$prefix}_idle" => 'flip' ],
			]
		);

		$this->add_control(
			"{$prefix}_idle_speed",
			[
				'label'      => esc_html__( 'Duración del ciclo (s)', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => [ 'px' => [ 'min' => 2, 'max' => 120 ] ],
				'default'    => [ 'size' => 0 ],
				'description' => esc_html__( '0 = valor recomendado para cada animación.', 'consis-core' ),
				'conditions' => [
					'relation' => 'or',
					'terms'    => [
						[ 'terms' => [ [ 'name' => "{$prefix}_type", 'value' => 'image' ], [ 'name' => "{$prefix}_idle", 'operator' => '!==', 'value' => 'none' ] ] ],
						[ 'name' => "{$prefix}_type", 'value' => 'orbital' ],
					],
				],
			]
		);

		// Orbital.
		$this->add_control(
			"{$prefix}_orbit_center",
			[
				'label'     => esc_html__( 'Imagen central', 'consis-core' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => [ "{$prefix}_type" => 'orbital' ],
			]
		);

		$orbit = new \Elementor\Repeater();
		$orbit->add_control( 'image', [ 'label' => esc_html__( 'Imagen', 'consis-core' ), 'type' => Controls_Manager::MEDIA ] );
		$orbit->add_control( 'label', [ 'label' => esc_html__( 'Nombre', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'Módulo' ] );
		$orbit->add_control( 'link', [ 'label' => esc_html__( 'Enlace', 'consis-core' ), 'type' => Controls_Manager::URL ] );
		$orbit->add_control( 'video_x', [ 'label' => esc_html__( 'Modo video: posición X (%)', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 100, 'step' => 0.1, 'default' => '', 'description' => esc_html__( 'Solo en "Animación en video". Vacío = posición por defecto (nodos 1-4: arriba, derecha, abajo, izquierda).', 'consis-core' ) ] );
		$orbit->add_control( 'video_y', [ 'label' => esc_html__( 'Modo video: posición Y (%)', 'consis-core' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 100, 'step' => 0.1, 'default' => '' ] );
		$this->add_control(
			"{$prefix}_orbit_nodes",
			[
				'label'       => esc_html__( 'Nodos', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $orbit->get_controls(),
				'title_field' => '{{{ label }}}',
				'default'     => [],
				'condition'   => [ "{$prefix}_type" => 'orbital' ],
			]
		);

		$this->add_control(
			"{$prefix}_orbital_video",
			[
				'label'        => esc_html__( 'Usar animación en video', 'consis-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'description'  => esc_html__( 'Sustituye imagen central y nodos por un video (WebM / MP4 alfa) con áreas de clic invisibles sobre cada nodo.', 'consis-core' ),
				'condition'    => [ "{$prefix}_type" => 'orbital' ],
			]
		);

		$this->add_control(
			"{$prefix}_orbital_hit",
			[
				'label'      => esc_html__( 'Tamaño del área de clic (%)', 'consis-core' ),
				'type'       => Controls_Manager::NUMBER,
				'min'        => 5,
				'max'        => 60,
				'step'       => 0.5,
				'default'    => 20,
				'description' => esc_html__( 'Diámetro de cada área de clic como % del ancho del video.', 'consis-core' ),
				'condition'  => [ "{$prefix}_type" => 'orbital', "{$prefix}_orbital_video" => 'yes' ],
			]
		);

		$this->add_control(
			"{$prefix}_orbital_pause_hover",
			[
				'label'       => esc_html__( 'Detener al interactuar', 'consis-core' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'El video se detiene mientras el cursor o el foco están sobre un nodo (y reanuda ~1 s después). En móvil, al tocar un nodo se detiene hasta tocar fuera.', 'consis-core' ),
				'condition'   => [ "{$prefix}_type" => 'orbital', "{$prefix}_orbital_video" => 'yes' ],
			]
		);

		// Condición de los controles de video: tipo video, u orbital en modo video.
		$video_terms = [
			'relation' => 'or',
			'terms'    => [
				[ 'name' => "{$prefix}_type", 'value' => 'video' ],
				[ 'terms' => [ [ 'name' => "{$prefix}_type", 'value' => 'orbital' ], [ 'name' => "{$prefix}_orbital_video", 'value' => 'yes' ] ] ],
			],
		];
		$video_loop_from_terms = [
			'relation' => 'or',
			'terms'    => [
				[ 'terms' => [ [ 'name' => "{$prefix}_type", 'value' => 'video' ], [ 'name' => "{$prefix}_video_loop", 'value' => 'yes' ] ] ],
				[ 'terms' => [ [ 'name' => "{$prefix}_type", 'value' => 'orbital' ], [ 'name' => "{$prefix}_orbital_video", 'value' => 'yes' ], [ 'name' => "{$prefix}_video_loop", 'value' => 'yes' ] ] ],
			],
		];
		$poster_terms = [
			'relation' => 'or',
			'terms'    => [
				[ 'name' => "{$prefix}_type", 'operator' => 'in', 'value' => [ 'video', 'lottie' ] ],
				[ 'terms' => [ [ 'name' => "{$prefix}_type", 'value' => 'orbital' ], [ 'name' => "{$prefix}_orbital_video", 'value' => 'yes' ] ] ],
			],
		];

		$this->add_control(
			"{$prefix}_idle_mobile",
			[
				'label'        => esc_html__( 'Animar en móvil', 'consis-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'description'  => esc_html__( 'Si lo desactivas (o el visitante tiene ahorro de datos) solo se muestra el póster, sin animar. Sube un póster para que no quede un hueco vacío.', 'consis-core' ),
				'conditions'   => [
					'relation' => 'or',
					'terms'    => [
						[ 'terms' => [ [ 'name' => "{$prefix}_type", 'value' => 'image' ], [ 'name' => "{$prefix}_idle", 'operator' => '!==', 'value' => 'none' ] ] ],
						[ 'name' => "{$prefix}_type", 'value' => 'orbital' ],
						[ 'name' => "{$prefix}_type", 'operator' => 'in', 'value' => [ 'lottie', 'video' ] ],
					],
				],
			]
		);

		// Imagen.
		$this->add_control(
			"{$prefix}_image",
			[
				'label'     => esc_html__( 'Imagen', 'consis-core' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => [ 'active' => true ],
				'default'   => [ 'url' => Utils::get_placeholder_image_src() ],
				'condition' => [ "{$prefix}_type" => 'image' ],
			]
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			[
				'name'      => "{$prefix}_image",
				'default'   => 'large',
				'condition' => [ "{$prefix}_type" => 'image' ],
			]
		);

		$this->add_control(
			"{$prefix}_priority",
			[
				'label'        => esc_html__( 'Carga prioritaria', 'consis-core' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => $args['priority'] ? 'yes' : '',
				'description'  => esc_html__( 'Actívalo solo en la imagen principal del primer pantallazo (mejora el LCP).', 'consis-core' ),
				'condition'    => [ "{$prefix}_type" => [ 'image', 'orbital' ] ],
			]
		);

		// Lottie.
		$this->add_control(
			"{$prefix}_lottie",
			[
				'label'       => esc_html__( 'Archivo Lottie (.json o .lottie)', 'consis-core' ),
				'type'        => Controls_Manager::URL,
				'options'     => false,
				'placeholder' => 'https://…/animacion.lottie',
				'description' => esc_html__( 'Sube el archivo a Medios y pega aquí su URL.', 'consis-core' ),
				'condition'   => [ "{$prefix}_type" => 'lottie' ],
			]
		);

		$this->add_control(
			"{$prefix}_lottie_loop",
			[
				'label'     => esc_html__( 'Repetir', 'consis-core' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ "{$prefix}_type" => 'lottie' ],
			]
		);

		// Video.
		$this->add_control(
			"{$prefix}_video_webm",
			[
				'label'      => esc_html__( 'Video WebM', 'consis-core' ),
				'type'       => Controls_Manager::MEDIA,
				'media_types' => [ 'video' ],
				'conditions'  => $video_terms,
			]
		);

		$this->add_control(
			"{$prefix}_video_mp4",
			[
				'label'       => esc_html__( 'Video MP4 (respaldo)', 'consis-core' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => [ 'video' ],
				'conditions'   => $video_terms,
			]
		);

		$this->add_control(
				"{$prefix}_video_alpha_mp4",
				[
					'label'       => esc_html__( 'Video MP4 con transparencia (Safari / iPhone)', 'consis-core' ),
					'type'        => Controls_Manager::MEDIA,
					'media_types' => [ 'video' ],
					'description' => esc_html__( 'Opcional. MP4 con el doble de alto: la mitad superior es la imagen a color y la inferior es la máscara de transparencia en blanco y negro (blanco = visible, negro = transparente). Solo lo usan Safari y los navegadores de iPhone/iPad; el resto usa el WebM.', 'consis-core' ),
					'conditions'   => $video_terms,
				]
			);

			$this->add_control(
				"{$prefix}_video_loop",
				[
					'label'     => esc_html__( 'Repetir en bucle', 'consis-core' ),
					'type'      => Controls_Manager::SWITCHER,
					'default'   => 'yes',
					'conditions' => $video_terms,
				]
			);

			$this->add_control(
				"{$prefix}_video_loop_from",
				[
					'label'       => esc_html__( 'Repetir desde (segundos)', 'consis-core' ),
					'type'        => Controls_Manager::NUMBER,
					'min'         => 0,
					'step'        => 0.001,
					'default'     => '',
					'description' => esc_html__( '0 repite el video completo. Si el video tiene una intro, indica el segundo donde empieza la parte que se repite.', 'consis-core' ),
					'conditions'   => $video_loop_from_terms,
				]
			);

			$this->add_control(
				"{$prefix}_poster",
			[
				'label'     => esc_html__( 'Poster (imagen mientras carga)', 'consis-core' ),
				'type'      => Controls_Manager::MEDIA,
				'conditions' => $poster_terms,
			]
		);

		$this->add_control(
			"{$prefix}_alt",
			[
				'label'       => esc_html__( 'Texto alternativo', 'consis-core' ),
				'type'        => Controls_Manager::TEXT,
				'description' => esc_html__( 'Vacío = decorativo (oculto a lectores de pantalla).', 'consis-core' ),
				'condition'   => [ "{$prefix}_type" => [ 'video', 'lottie' ] ],
			]
		);
	}

	protected function register_media_style( string $prefix, string $selector ): void {
		$not_none = [ "{$prefix}_type!" => 'none' ];

		$this->add_responsive_control(
			"{$prefix}_width",
			[
				'label'      => esc_html__( 'Ancho', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'vw', 'custom' ],
				'range'      => [
					'px' => [ 'min' => 40, 'max' => 1600 ],
					'%'  => [ 'min' => 5, 'max' => 100 ],
				],
				'selectors'  => [ $selector => 'width: {{SIZE}}{{UNIT}};' ],
				'condition'  => $not_none,
			]
		);

		$this->add_responsive_control(
			"{$prefix}_max_width",
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%', 'vw', 'custom' ],
				'range'      => [ 'px' => [ 'min' => 40, 'max' => 1600 ] ],
				'selectors'  => [ $selector => 'max-width: {{SIZE}}{{UNIT}};' ],
				'condition'  => $not_none,
			]
		);

		$this->add_responsive_control(
			"{$prefix}_ratio",
			[
				'label'       => esc_html__( 'Proporción', 'consis-core' ),
				// Texto libre (no SELECT): los videos de After Effects usan su proporción exacta, p. ej. 412/410.
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Original (ej. 1/1, 16/9)', 'consis-core' ),
				'description' => esc_html__( 'Ancho/alto, por ejemplo 1/1 o 16/9. Vacío = proporción original. Reserva el espacio antes de cargar (Lottie y video).', 'consis-core' ),
				'selectors'   => [ $selector => 'aspect-ratio: {{VALUE}};' ],
				'condition'   => $not_none,
			]
		);

		$this->add_responsive_control(
			"{$prefix}_align",
			[
				'label'     => esc_html__( 'Alineación', 'consis-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'start'  => [
						'title' => esc_html__( 'Inicio', 'consis-core' ),
						'icon'  => 'eicon-h-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Centro', 'consis-core' ),
						'icon'  => 'eicon-h-align-center',
					],
					'end'    => [
						'title' => esc_html__( 'Fin', 'consis-core' ),
						'icon'  => 'eicon-h-align-right',
					],
				],
				'selectors'            => [ $selector => '{{VALUE}}' ],
				'selectors_dictionary' => [
					'start'  => 'justify-self: start; margin-inline: 0 auto;',
					'center' => 'justify-self: center; margin-inline: auto;',
					'end'    => 'justify-self: end; margin-inline: auto 0;',
				],
				'condition' => $not_none,
			]
		);

		$this->add_responsive_control(
			"{$prefix}_radius",
			[
				'label'      => esc_html__( 'Radio', 'consis-core' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'custom' ],
				'selectors'  => [ $selector . ', ' . $selector . ' img, ' . $selector . ' video' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
				'condition'  => $not_none,
			]
		);

		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			[
				'name'      => "{$prefix}_filters",
				'selector'  => $selector,
				'condition' => $not_none,
			]
		);
	}

	/**
	 * ¿El medio necesita el cargador perezoso (Lottie o video)?
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 */
	protected function media_needs_loader( string $prefix, array $settings ): bool {
		$type = $settings[ "{$prefix}_type" ] ?? '';

		return in_array( $type, [ 'lottie', 'video' ], true )
			|| ( 'orbital' === $type && 'yes' === ( $settings[ "{$prefix}_orbital_video" ] ?? '' ) );
	}

	/**
	 * Variable CSS con la duración del ciclo, si se personalizó.
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 */
	private static function idle_style( string $prefix, array $settings ): string {
		$speed = (float) ( $settings[ "{$prefix}_idle_speed" ]['size'] ?? 0 );

		return $speed > 0 ? '--idle-speed:' . $speed . 's;' : '';
	}

	/**
	 * Imprime el medio.
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 */
	protected function render_media( string $prefix, string $class, array $settings ): void {
		$type = (string) ( $settings[ "{$prefix}_type" ] ?? 'none' );
		$alt  = trim( (string) ( $settings[ "{$prefix}_alt" ] ?? '' ) );
		$a11y = '' === $alt ? ' aria-hidden="true"' : ' role="img" aria-label="' . esc_attr( $alt ) . '"';

		switch ( $type ) {
			case 'image':
				$image = $settings[ "{$prefix}_image" ] ?? [];
				if ( empty( $image['id'] ) && empty( $image['url'] ) ) {
					return;
				}
				$priority = 'yes' === ( $settings[ "{$prefix}_priority" ] ?? '' );
				$filter   = static function ( $attr ) use ( $priority ) {
					if ( is_array( $attr ) ) {
						// El medio nunca ocupa todo el ancho en escritorio.
						$attr['sizes'] = '(max-width: 767px) 92vw, (max-width: 1024px) 70vw, 640px';
					}
					if ( $priority && is_array( $attr ) ) {
						$attr['loading']       = 'eager';
						$attr['fetchpriority'] = 'high';
						$attr['decoding']      = 'async';
					}
					return $attr;
				};
				add_filter( 'wp_get_attachment_image_attributes', $filter, 99 );
				$html = Group_Control_Image_Size::get_attachment_image_html( $settings, "{$prefix}_image", "{$prefix}_image" );
				remove_filter( 'wp_get_attachment_image_attributes', $filter, 99 );

				if ( $priority ) {
					$html = str_replace( ' loading="lazy"', ' loading="eager" fetchpriority="high"', $html );
				}

				$idle = (string) ( $settings[ "{$prefix}_idle" ] ?? 'none' );
				if ( ! in_array( $idle, [ 'float', 'sway', 'spin', 'flip', 'rings' ], true ) ) {
					printf( '<div class="%1$s %1$s--image c-media">%2$s</div>', esc_attr( $class ), wp_kses_post( $html ) );
					return;
				}

				$style = self::idle_style( $prefix, $settings );
				$cls   = 'c-media--idle c-media--' . $idle . ( 'yes' === ( $settings[ "{$prefix}_idle_mobile" ] ?? 'yes' ) ? '' : ' c-media--still-mobile' );

				if ( 'flip' === $idle ) {
					$back_id = (int) ( $settings[ "{$prefix}_image_back" ]['id'] ?? 0 );
					$back    = $back_id ? wp_get_attachment_image( $back_id, 'large', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '', 'class' => 'c-flip__img' ] ) : str_replace( [ ' fetchpriority="high"', 'loading="eager"' ], [ '', 'loading="lazy"' ], $html );
					$front   = (string) wp_get_attachment_url( (int) ( $image['id'] ?? 0 ) );
					$back_u  = $back_id ? (string) wp_get_attachment_url( $back_id ) : $front;
					// Capas intermedias (mismas imágenes, ya en caché) que dan grosor al girar.
					$edge = '';
					for ( $i = 1; $i <= 6; $i++ ) {
						$edge .= '<span class="c-flip__edge" style="--z:' . $i . ';" aria-hidden="true"></span><span class="c-flip__edge c-flip__edge--back" style="--z:' . $i . ';" aria-hidden="true"></span>';
					}
					printf(
						'<div class="%1$s %1$s--image c-media %2$s" style="%3$s"><div class="c-flip"><div class="c-flip__face c-flip__face--front">%4$s</div>%5$s<div class="c-flip__face c-flip__face--back" aria-hidden="true">%6$s</div></div></div>',
						esc_attr( $class ),
						esc_attr( $cls ),
						esc_attr( $style . '--flip-front:url(' . esc_url_raw( $front ) . ');--flip-back:url(' . esc_url_raw( $back_u ) . ');' ),
						wp_kses_post( $html ),
						$edge, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Marcado fijo.
						wp_kses_post( $back )
					);
					return;
				}

				$rings = 'rings' === $idle ? '<span class="c-media__ring c-media__ring--1" aria-hidden="true"></span><span class="c-media__ring c-media__ring--2" aria-hidden="true"></span><span class="c-media__ring c-media__ring--3" aria-hidden="true"></span>' : '';
				printf( '<div class="%1$s %1$s--image c-media %2$s" style="%3$s"><div class="c-media__idle">%4$s</div>%5$s</div>', esc_attr( $class ), esc_attr( $cls ), esc_attr( $style ), wp_kses_post( $html ), $rings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $rings es marcado fijo.
				return;

			case 'orbital':
				if ( 'yes' === ( $settings[ "{$prefix}_orbital_video" ] ?? '' ) ) {
					$this->render_orbital_video( $prefix, $class, $settings );
					return;
				}
				$center = (int) ( $settings[ "{$prefix}_orbit_center" ]['id'] ?? 0 );
				$nodes  = array_values( array_filter( (array) ( $settings[ "{$prefix}_orbit_nodes" ] ?? [] ), static fn( $n ) => ! empty( $n['image']['id'] ) ) );
				if ( ! $center && ! $nodes ) {
					return;
				}
				$priority = 'yes' === ( $settings[ "{$prefix}_priority" ] ?? '' );
				$img_attr = static fn( bool $main ) => [ 'decoding' => 'async', 'loading' => $priority ? 'eager' : 'lazy', 'alt' => '' ] + ( $main && $priority ? [ 'fetchpriority' => 'high' ] : [] );
				$items    = '';
				foreach ( $nodes as $i => $node ) {
					$tag    = ! empty( $node['link']['url'] ) ? 'a' : 'span';
					$label  = (string) ( $node['label'] ?? '' );
					$items .= sprintf(
						'<li class="c-orbit__item" style="--i:%1$d;"><%2$s class="c-orbit__node"%3$s><span class="c-orbit__bob">%4$s</span></%2$s></li>',
						$i,
						$tag,
						'a' === $tag ? ' href="' . esc_url( $node['link']['url'] ) . '" aria-label="' . esc_attr( $label ) . '"' : '',
						wp_get_attachment_image( (int) $node['image']['id'], 'medium', false, $img_attr( false ) + [ 'alt' => 'a' === $tag ? '' : $label ] )
					);
				}
				printf(
					'<div class="%1$s %1$s--orbital c-media c-orbit%2$s" style="%3$s"><span class="c-orbit__ring" aria-hidden="true"></span><ul class="c-orbit__nodes" role="list">%4$s</ul>%5$s</div>',
					esc_attr( $class ),
					'yes' === ( $settings[ "{$prefix}_idle_mobile" ] ?? 'yes' ) ? '' : ' c-media--still-mobile',
					esc_attr( '--orbit-n:' . max( 1, count( $nodes ) ) . ';' . self::idle_style( $prefix, $settings ) ),
					$items, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con funciones de escape.
					$center ? '<span class="c-orbit__center">' . wp_get_attachment_image( $center, 'medium_large', false, $img_attr( true ) ) . '</span>' : ''
				);
				return;

			case 'lottie':
				$src = (string) ( $settings[ "{$prefix}_lottie" ]['url'] ?? '' );
				if ( '' === $src ) {
					return;
				}
				$poster = (string) ( $settings[ "{$prefix}_poster" ]['url'] ?? '' );
				$still  = 'yes' === ( $settings[ "{$prefix}_idle_mobile" ] ?? 'yes' ) ? '' : ' data-still-mobile="1"';
				printf(
					'<div class="%1$s %1$s--lottie c-media c-media--lottie" data-consis-lottie="%2$s" data-loop="%3$s"%4$s%6$s>%5$s<canvas></canvas></div>',
					esc_attr( $class ),
					esc_url( $src ),
					'yes' === ( $settings[ "{$prefix}_lottie_loop" ] ?? 'yes' ) ? 'true' : 'false',
					$a11y, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con esc_attr.
					'' !== $poster ? '<img class="c-media__poster" src="' . esc_url( $poster ) . '" alt="" loading="lazy" decoding="async">' : '',
					$still // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Atributo fijo.
				);
				return;

			case 'video':
				$this->render_video_media( $prefix, $class, $settings, $a11y, '' );
				return;
		}
	}

	/**
	 * Video (WebM + MP4 alfa para Safari) gestionado por el loader.
	 * $overlay: marcado ya escapado que se superpone (áreas de clic del orbital).
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 */
	private function render_video_media( string $prefix, string $class, array $settings, string $a11y, string $overlay, string $wrap_extra = '', string $style = '' ): void {
		$webm   = (string) ( $settings[ "{$prefix}_video_webm" ]['url'] ?? '' );
		$mp4    = (string) ( $settings[ "{$prefix}_video_mp4" ]['url'] ?? '' );
		$alpha  = (string) ( $settings[ "{$prefix}_video_alpha_mp4" ]['url'] ?? '' );
		$poster = (string) ( $settings[ "{$prefix}_poster" ]['url'] ?? '' );
		$still  = 'yes' === ( $settings[ "{$prefix}_idle_mobile" ] ?? 'yes' ) ? '' : ' data-still-mobile="1"';
		if ( '' === $webm && '' === $mp4 && '' === $alpha ) {
			// Sin video: en el orbital se conservan igualmente los enlaces.
			if ( '' !== $overlay ) {
				printf(
					'<div class="%1$s %1$s--video c-media c-media--video%2$s"%3$s>%4$s</div>',
					esc_attr( $class ),
					$wrap_extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Clases fijas.
					'' !== $style ? ' style="' . esc_attr( $style ) . '"' : '',
					$overlay // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con funciones de escape.
				);
			}
			return;
		}
		$sources = '';
		if ( '' !== $webm ) {
			$sources .= '<source data-src="' . esc_url( $webm ) . '" type="video/webm">';
		}
		if ( '' !== $mp4 ) {
			$sources .= '<source data-src="' . esc_url( $mp4 ) . '" type="video/mp4">';
		}
		// Bucle: por defecto atributo loop; sin bucle (una vez) o repetir desde un segundo (JS).
		$loop_attr = ' loop';
		if ( 'yes' !== ( $settings[ "{$prefix}_video_loop" ] ?? 'yes' ) ) {
			$loop_attr = ' data-loop="0"';
		} else {
			$loop_from = max( 0.0, (float) ( $settings[ "{$prefix}_video_loop_from" ] ?? 0 ) );
			if ( $loop_from > 0 ) {
				$loop_attr = ' data-loop-from="' . esc_attr( (string) round( $loop_from, 3 ) ) . '"';
			}
		}
		printf(
			'<div class="%1$s %1$s--video c-media c-media--video%7$s"%5$s%8$s><video data-consis-video muted%6$s playsinline preload="none"%2$s%3$s>%4$s</video>%9$s</div>',
			esc_attr( $class ),
			( '' !== $poster ? ' poster="' . esc_url( $poster ) . '"' : '' ) . ( '' !== $alpha ? ' data-alpha-mp4="' . esc_url( $alpha ) . '"' : '' ),
			$a11y, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con esc_attr.
			$sources, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con esc_url.
			$still, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Atributo fijo.
			$loop_attr, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Atributo fijo o construido con esc_attr.
			$wrap_extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Clases fijas.
			'' !== $style ? ' style="' . esc_attr( $style ) . '"' : '',
			$overlay // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con funciones de escape.
		);
	}

	/**
	 * Orbital en video: el video ocupa el contenedor y los nodos son áreas
	 * de clic circulares transparentes encima.
	 *
	 * @param array<string, mixed> $settings Ajustes.
	 */
	private function render_orbital_video( string $prefix, string $class, array $settings ): void {
		// Posiciones por defecto (centro de cada nodo, % del video): arriba, derecha, abajo, izquierda.
		$defaults = [ [ 50, 13 ], [ 85, 50 ], [ 50, 87 ], [ 17, 50 ] ];
		$hit      = (float) ( $settings[ "{$prefix}_orbital_hit" ] ?? 20 );
		$hit      = $hit > 0 ? max( 5.0, min( 60.0, $hit ) ) : 20.0;
		$links    = '';
		foreach ( array_values( (array) ( $settings[ "{$prefix}_orbit_nodes" ] ?? [] ) ) as $i => $node ) {
			$url = (string) ( $node['link']['url'] ?? '' );
			if ( '' === $url ) {
				continue;
			}
			$x = isset( $node['video_x'] ) && '' !== (string) $node['video_x'] ? max( 0.0, min( 100.0, (float) $node['video_x'] ) ) : ( $defaults[ $i ][0] ?? null );
			$y = isset( $node['video_y'] ) && '' !== (string) $node['video_y'] ? max( 0.0, min( 100.0, (float) $node['video_y'] ) ) : ( $defaults[ $i ][1] ?? null );
			if ( null === $x || null === $y ) {
				continue;
			}
			$label = trim( (string) ( $node['label'] ?? '' ) );
			if ( '' === $label ) {
				/* translators: %d: número de módulo. */
				$label = sprintf( __( 'Módulo %d', 'consis-core' ), $i + 1 );
			}
			if ( ! empty( $node['link']['is_external'] ) ) {
				$label .= ' ' . __( '(se abre en una pestaña nueva)', 'consis-core' );
			}
			$extern = ! empty( $node['link']['is_external'] ) ? ' target="_blank"' : '';
			$rel    = trim( ( ! empty( $node['link']['nofollow'] ) ? 'nofollow ' : '' ) . ( ! empty( $node['link']['is_external'] ) ? 'noopener' : '' ) );
			$links .= sprintf(
				'<a class="c-orbit-video__hit" href="%1$s" style="left:%2$s%%;top:%3$s%%;"%4$s%5$s><span class="screen-reader-text">%6$s</span></a>',
				esc_url( $url ),
				esc_attr( (string) round( $x, 2 ) ),
				esc_attr( (string) round( $y, 2 ) ),
				$extern, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Atributo fijo.
				'' !== $rel ? ' rel="' . esc_attr( $rel ) . '"' : '',
				esc_html( $label )
			);
		}

		$alt  = trim( (string) ( $settings[ "{$prefix}_alt" ] ?? '' ) );
		$a11y = '' === $alt ? ' aria-hidden="true"' : ' role="img" aria-label="' . esc_attr( $alt ) . '"';
		if ( '' !== $links && 'yes' === ( $settings[ "{$prefix}_orbital_pause_hover" ] ?? 'yes' ) ) {
			$a11y .= ' data-orbit-pause="1"';
		}

		$this->render_video_media( $prefix, $class, $settings, $a11y, $links, ' c-orbit-video', '--hit:' . round( $hit, 2 ) . '%;' );
	}
}
