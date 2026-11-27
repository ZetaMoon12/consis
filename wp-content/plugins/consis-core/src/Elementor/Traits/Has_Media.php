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
					'none'   => esc_html__( 'Ninguno', 'consis-core' ),
					'image'  => esc_html__( 'Imagen', 'consis-core' ),
					'lottie' => esc_html__( 'Animación Lottie', 'consis-core' ),
					'video'  => esc_html__( 'Video en loop', 'consis-core' ),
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
				'condition'    => [ "{$prefix}_type" => 'image' ],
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
				'condition'  => [ "{$prefix}_type" => 'video' ],
			]
		);

		$this->add_control(
			"{$prefix}_video_mp4",
			[
				'label'       => esc_html__( 'Video MP4 (respaldo)', 'consis-core' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => [ 'video' ],
				'condition'   => [ "{$prefix}_type" => 'video' ],
			]
		);

		$this->add_control(
			"{$prefix}_poster",
			[
				'label'     => esc_html__( 'Poster (imagen mientras carga)', 'consis-core' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => [ "{$prefix}_type" => [ 'video', 'lottie' ] ],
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
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => [
					''     => esc_html__( 'Original', 'consis-core' ),
					'1/1'  => '1:1',
					'4/3'  => '4:3',
					'3/2'  => '3:2',
					'16/9' => '16:9',
					'3/4'  => '3:4',
				],
				'description' => esc_html__( 'Reserva el espacio antes de cargar (Lottie y video).', 'consis-core' ),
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
		return in_array( $settings[ "{$prefix}_type" ] ?? '', [ 'lottie', 'video' ], true );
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

				printf( '<div class="%1$s %1$s--image c-media">%2$s</div>', esc_attr( $class ), wp_kses_post( $html ) );
				return;

			case 'lottie':
				$src = (string) ( $settings[ "{$prefix}_lottie" ]['url'] ?? '' );
				if ( '' === $src ) {
					return;
				}
				$poster = (string) ( $settings[ "{$prefix}_poster" ]['url'] ?? '' );
				printf(
					'<div class="%1$s %1$s--lottie c-media c-media--lottie" data-consis-lottie="%2$s" data-loop="%3$s"%4$s>%5$s<canvas></canvas></div>',
					esc_attr( $class ),
					esc_url( $src ),
					'yes' === ( $settings[ "{$prefix}_lottie_loop" ] ?? 'yes' ) ? 'true' : 'false',
					$a11y, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con esc_attr.
					'' !== $poster ? '<img class="c-media__poster" src="' . esc_url( $poster ) . '" alt="" loading="lazy" decoding="async">' : ''
				);
				return;

			case 'video':
				$webm   = (string) ( $settings[ "{$prefix}_video_webm" ]['url'] ?? '' );
				$mp4    = (string) ( $settings[ "{$prefix}_video_mp4" ]['url'] ?? '' );
				$poster = (string) ( $settings[ "{$prefix}_poster" ]['url'] ?? '' );
				if ( '' === $webm && '' === $mp4 ) {
					return;
				}
				$sources = '';
				if ( '' !== $webm ) {
					$sources .= '<source data-src="' . esc_url( $webm ) . '" type="video/webm">';
				}
				if ( '' !== $mp4 ) {
					$sources .= '<source data-src="' . esc_url( $mp4 ) . '" type="video/mp4">';
				}
				printf(
					'<div class="%1$s %1$s--video c-media c-media--video"><video data-consis-video muted loop playsinline preload="none"%2$s%3$s>%4$s</video></div>',
					esc_attr( $class ),
					'' !== $poster ? ' poster="' . esc_url( $poster ) . '"' : '',
					$a11y, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con esc_attr.
					$sources // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Construido con esc_url.
				);
				return;
		}
	}
}
