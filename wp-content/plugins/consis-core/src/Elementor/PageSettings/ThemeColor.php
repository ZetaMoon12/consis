<?php
/**
 * Ajuste de página "Tema de color" (Ajustes de página de Elementor).
 *
 * Define las variables --c-accent, --c-accent-2, --c-accent-deep y --c-glow
 * sobre el body de la página (vista previa en vivo en el editor) y añade la
 * clase consis-theme--{color} al <body> en el frontend.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\PageSettings;

use Elementor\Controls_Manager;
use Elementor\Core\Base\Document;

defined( 'ABSPATH' ) || exit;

final class ThemeColor {

	public const CONTROL = 'consis_theme_color';
	public const DEFAULT = 'azul';

	/**
	 * Tema => [etiqueta, accent, accent-2, accent-deep, glow]. Los valores
	 * apuntan a los tokens del tema (con respaldo hex si el tema no está).
	 */
	private const THEMES = [
		'azul'    => [ 'Azul', 'var(--c-blue, #335dcb)', 'var(--c-blue-2, #3f70dd)', 'var(--c-navy, #203669)', 'rgb(51 93 203 / 55%)' ],
		'verde'   => [ 'Verde', 'var(--c-green, #3ba752)', 'var(--c-green-2, #5cc46e)', 'var(--c-green-deep, #0f2716)', 'rgb(59 167 82 / 50%)' ],
		'rojo'    => [ 'Rojo', 'var(--c-red, #c10c25)', 'var(--c-red-2, #e40018)', 'var(--c-red-deep, #3d0710)', 'rgb(228 0 24 / 45%)' ],
		// Variantes con luz intensa (Blog, Eventos y Reportes): mismo acento, pero la luz del hero y del footer es más viva.
		// El sexto valor (--c-glow-hi) solo existe aquí; sin él, el footer y el cierre oscuro derivan la luz del acento.
		'verde-luz' => [ 'Verde (luz intensa)', 'var(--c-green, #3ba752)', 'var(--c-green-2, #5cc46e)', 'var(--c-green-deep, #0f2716)', 'rgb(34 228 102 / 88%)', 'rgb(34 232 104 / 88%)' ],
		'rojo-luz'  => [ 'Rojo (luz intensa)', 'var(--c-red, #c10c25)', 'var(--c-red-2, #e40018)', 'var(--c-red-deep, #3d0710)', 'rgb(255 40 48 / 90%)', 'rgb(255 44 50 / 90%)' ],
		'cian-luz'  => [ 'Cian (luz intensa)', 'var(--c-cyan, #0ca8cc)', 'var(--c-cyan-2, #4fc8e4)', 'var(--c-cyan-deep, #023441)', 'rgb(0 200 255 / 90%)', 'rgb(0 210 255 / 90%)' ],
		'azul-luz'  => [ 'Azul (luz intensa)', 'var(--c-blue, #335dcb)', 'var(--c-blue-2, #3f70dd)', 'var(--c-navy, #203669)', 'rgb(59 121 207 / 95%)', 'rgb(64 128 214 / 95%)' ],
		'naranja-luz' => [ 'Naranja (luz intensa)', 'var(--c-orange-hot, #ee7d0c)', 'var(--c-orange-hot-2, #ffa91c)', 'var(--c-orange-deep, #3f2706)', 'rgb(255 180 0 / 95%)', 'rgb(255 214 0 / 95%)' ],
		'dorado'  => [ 'Dorado', 'var(--c-gold, #f8dc65)', 'var(--c-gold-2, #d8a945)', 'var(--c-gold-deep, #3d2e05)', 'rgb(248 220 101 / 45%)' ],
		'cian'    => [ 'Cian', 'var(--c-cyan, #0ca8cc)', 'var(--c-cyan-2, #4fc8e4)', 'var(--c-cyan-deep, #023441)', 'rgb(12 168 204 / 50%)' ],
		'naranja' => [ 'Naranja', 'var(--c-orange, #eaa646)', 'var(--c-orange-2, #f3b553)', 'var(--c-orange-deep, #3f2706)', 'rgb(234 166 70 / 50%)' ],
	];

	/**
	 * Opciones del selector (incluye "Personalizado").
	 *
	 * @return array<string, string>
	 */
	public static function options(): array {
		$options = [];
		foreach ( self::THEMES as $key => $theme ) {
			$options[ $key ] = $theme[0];
		}
		$options['custom'] = esc_html__( 'Personalizado', 'consis-core' );

		return $options;
	}

	/**
	 * Tema => declaraciones CSS de las variables de acento.
	 *
	 * @return array<string, string>
	 */
	public static function dictionary(): array {
		$dictionary = [];
		foreach ( self::THEMES as $key => $theme ) {
			[ , $accent, $accent2, $deep, $glow ] = $theme;
			$glow_hi                              = $theme[5] ?? '';

			$dictionary[ $key ] = sprintf(
				'--c-accent:%1$s;--c-accent-2:%2$s;--c-accent-deep:%3$s;--c-glow:%4$s;%5$s',
				$accent,
				$accent2,
				$deep,
				$glow,
				'' !== $glow_hi ? '--c-glow-hi:' . $glow_hi . ';' : ''
			);
		}
		$dictionary['custom'] = '';

		return $dictionary;
	}

	public function register(): void {
		add_action( 'elementor/documents/register_controls', [ $this, 'register_controls' ] );
		add_filter( 'body_class', [ $this, 'body_class' ] );
	}

	public function register_controls( Document $document ): void {
		if ( 'kit' === $document::get_type() ) {
			return;
		}

		$options    = self::options();
		$dictionary = self::dictionary();

		$document->start_controls_section(
			'consis_theme_section',
			[
				'label' => esc_html__( 'Consis · Tema de color', 'consis-core' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			]
		);

		$document->add_control(
			self::CONTROL,
			[
				'label'                => esc_html__( 'Tema de color', 'consis-core' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => self::DEFAULT,
				'options'              => $options,
				'description'          => esc_html__( 'Cambia degradados, botones, iconos y brillos de toda la página. Cada widget puede sobrescribirlo.', 'consis-core' ),
				'selectors_dictionary' => $dictionary,
				'selectors'            => [
					'{{WRAPPER}}' => '{{VALUE}}',
				],
			]
		);

		$custom = [
			'consis_accent'      => [ esc_html__( 'Acento', 'consis-core' ), '--c-accent' ],
			'consis_accent_2'    => [ esc_html__( 'Acento claro (degradado)', 'consis-core' ), '--c-accent-2' ],
			'consis_accent_deep' => [ esc_html__( 'Acento oscuro (fondos)', 'consis-core' ), '--c-accent-deep' ],
			'consis_glow'        => [ esc_html__( 'Brillo', 'consis-core' ), '--c-glow' ],
		];

		foreach ( $custom as $id => [ $label, $var ] ) {
			$document->add_control(
				$id,
				[
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'alpha'     => true,
					'condition' => [ self::CONTROL => 'custom' ],
					'selectors' => [
						'{{WRAPPER}}' => $var . ': {{VALUE}};',
					],
				]
			);
		}

		$document->end_controls_section();
	}

	/**
	 * Añade consis-theme--{color} al body en páginas de Elementor.
	 *
	 * @param mixed $classes Clases del body.
	 * @return mixed
	 */
	public function body_class( $classes ) {
		if ( ! is_array( $classes ) || ! is_singular() ) {
			return $classes;
		}

		$document = \Elementor\Plugin::$instance->documents->get( (int) get_queried_object_id() );
		if ( ! $document instanceof Document || ! $document->is_built_with_elementor() ) {
			return $classes;
		}

		$theme = $document->get_settings( self::CONTROL );
		$theme = is_string( $theme ) && '' !== $theme ? sanitize_key( $theme ) : self::DEFAULT;

		if ( 'custom' === $theme || array_key_exists( $theme, self::THEMES ) ) {
			$classes[] = 'consis-theme--' . $theme;
		}

		return $classes;
	}
}
