<?php
/**
 * Widget Formulario Consis: envuelve un formulario de Fluent Forms con los
 * estilos del sistema (campos, botón con el color del tema, mensajes) y un
 * encabezado opcional. Admite variante clara u oscura y ancla propia.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Form;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

final class Form extends Widget_Base {

	use Has_Heading;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	/** Variantes de estilo admitidas por el control `variant`. */
	private const VARIANTS = [ 'card', 'dark', 'plain', 'outline' ];

	protected function slug(): string {
		return 'form';
	}

	public function get_title(): string {
		return esc_html__( 'Formulario Consis', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-form-horizontal';
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Formularios de Fluent Forms: [id => título].
	 *
	 * @return array<string, string>
	 */
	private static function forms(): array {
		global $wpdb;
		$out   = [ '' => esc_html__( '— Elige un formulario —', 'consis-core' ) ];
		$table = $wpdb->prefix . 'fluentform_forms';
		if ( ! defined( 'FLUENTFORM' ) ) {
			return $out;
		}
		foreach ( (array) $wpdb->get_results( "SELECT id, title FROM {$table} WHERE status = 'published' ORDER BY id DESC" ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$out[ (string) $row->id ] = $row->title;
		}

		return $out;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Formulario', 'consis-core' ) ] );
		$this->register_heading_content( 'title', [ 'default' => 'Agenda una consultoría', 'tag' => 'h2' ] );
		$this->register_heading_content( 'subtitle', [ 'label' => esc_html__( 'Texto introductorio', 'consis-core' ), 'default' => '', 'tag' => 'p', 'rows' => 3 ] );
		$this->add_control(
			'form_id',
			[
				'label'       => esc_html__( 'Formulario de Fluent Forms', 'consis-core' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => self::forms(),
				'default'     => '',
				'description' => esc_html__( 'Los campos, avisos por email y mensajes se editan en Fluent Forms.', 'consis-core' ),
			]
		);
		$this->add_control( 'anchor', [ 'label' => esc_html__( 'Ancla (id)', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => 'agenda', 'description' => esc_html__( 'Los botones pueden enlazar a /contacto/#agenda.', 'consis-core' ) ] );
		$this->add_control(
			'variant',
			[
				'label'   => esc_html__( 'Estilo', 'consis-core' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'card',
				'options' => [
					'card'    => esc_html__( 'Tarjeta blanca', 'consis-core' ),
					'dark'    => esc_html__( 'Tarjeta oscura', 'consis-core' ),
					'plain'   => esc_html__( 'Sin tarjeta', 'consis-core' ),
					'outline' => esc_html__( 'Tarjeta con borde degradado (Contacto)', 'consis-core' ),
				],
			]
		);
		$this->add_control( 'note', [ 'label' => esc_html__( 'Nota bajo el formulario', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 2 ] );
		$this->add_responsive_control(
			'max_width',
			[
				'label'      => esc_html__( 'Ancho máximo', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 320, 'max' => 1200 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-form' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Textos', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-form__title', [ 'typography' => 'h3' ] );
		$this->register_heading_style( 'subtitle', '{{WRAPPER}} .c-form__intro', [ 'label' => esc_html__( 'Texto introductorio', 'consis-core' ), 'typography' => 'text' ] );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}

	/**
	 * @param array<string, mixed> $settings Ajustes.
	 * @return array<string, mixed>
	 */
	protected function view_data( array $settings ): array {
		$id   = absint( $settings['form_id'] ?? 0 );
		$html = '';
		if ( $id && shortcode_exists( 'fluentform' ) ) {
			$html = do_shortcode( sprintf( '[fluentform id="%d"]', $id ) );
		}

		return [
			'html'    => $html,
			'variant' => in_array( $settings['variant'] ?? '', self::VARIANTS, true ) ? $settings['variant'] : 'card',
			'anchor'  => sanitize_html_class( (string) ( $settings['anchor'] ?? '' ) ),
		];
	}
}
