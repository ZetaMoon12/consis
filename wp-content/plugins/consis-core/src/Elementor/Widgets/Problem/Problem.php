<?php
/**
 * Widget Problema + Sidebar sticky: columna de texto (Problema, Propuesta de
 * valor…) y tarjeta lateral con bloques (Sectores y usuarios, Proof points) y
 * botón. La tarjeta puede quedar fija al hacer scroll; en mobile pasa debajo.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Elementor\Widgets\Problem;

use Consis\Core\Elementor\Base\Widget_Base;
use Consis\Core\Elementor\PageSettings\FloatCard;
use Consis\Core\Elementor\Traits\Has_Button;
use Consis\Core\Elementor\Traits\Has_Card_Style;
use Consis\Core\Elementor\Traits\Has_Heading;
use Consis\Core\Elementor\Traits\Has_Reveal_Animation;
use Consis\Core\Elementor\Traits\Has_Theme_Color;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

final class Problem extends Widget_Base {

	use Has_Heading;
	use Has_Button;
	use Has_Card_Style;
	use Has_Theme_Color;
	use Has_Reveal_Animation;

	protected function slug(): string {
		return 'problem';
	}

	public function get_title(): string {
		return esc_html__( 'Problema + Sidebar sticky', 'consis-core' );
	}

	public function get_icon(): string {
		return 'eicon-sidebar';
	}

	/**
	 * El JS solo hace falta con la tarjeta flotante de la página (Ajustes de
	 * página → Tarjeta flotante de solución); la variante sticky antigua es CSS.
	 *
	 * @param array<string, mixed> $settings Ajustes guardados.
	 */
	protected function needs_own_script( array $settings, bool $editor ): bool {
		return $editor || FloatCard::is_active();
	}

	protected function default_motion(): string {
		return 'fade';
	}

	/**
	 * Atributos data-motion como cadena HTML escapada, para repartirlos entre la
	 * columna principal y la lateral cuando la raíz usa display: contents
	 * (variante sticky): una raíz sin caja no se puede animar ni observar.
	 *
	 * @param array<string, mixed> $settings Ajustes del widget.
	 */
	public function motion_attributes_html( array $settings ): string {
		$html = '';

		foreach ( $this->motion_attributes( $settings ) as $name => $value ) {
			$html .= ' ' . esc_attr( (string) $name ) . '="' . esc_attr( (string) $value ) . '"';
		}

		return $html;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_main', [ 'label' => esc_html__( 'Columna principal', 'consis-core' ) ] );

		$this->register_heading_content( 'title', [ 'default' => esc_html__( 'Problema', 'consis-core' ) ] );

		$this->add_control(
			'lead',
			[
				'label'       => esc_html__( 'Texto destacado (grande)', 'consis-core' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'description' => esc_html__( 'Párrafo principal del problema, en tamaño grande.', 'consis-core' ),
			]
		);

		$this->add_control(
			'content',
			[
				'label'       => esc_html__( 'Contenido adicional', 'consis-core' ),
				'type'        => Controls_Manager::WYSIWYG,
				'description' => esc_html__( 'Propuesta de valor u otros bloques (usa Título 2/3 para los subtítulos).', 'consis-core' ),
			]
		);

		$this->add_responsive_control(
			'lead_align',
			[
				'label'     => esc_html__( 'Alineación del texto destacado', 'consis-core' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'default'   => 'center',
				'selectors' => [ '{{WRAPPER}} .c-problem__title, {{WRAPPER}} .c-problem__lead' => 'text-align: {{VALUE}};' ],
			]
		);

		foreach ( [
			'title_gap' => [ esc_html__( 'Espacio bajo el título', 'consis-core' ), '{{WRAPPER}} .c-problem__title' ],
			'lead_gap'  => [ esc_html__( 'Espacio bajo el texto destacado', 'consis-core' ), '{{WRAPPER}} .c-problem__lead' ],
			'h2_gap'    => [ esc_html__( 'Espacio bajo los subtítulos del contenido', 'consis-core' ), '{{WRAPPER}} .c-problem__content h2, {{WRAPPER}} .c-problem__content h3' ],
		] as $control => [ $label, $selector ] ) {
			$this->add_responsive_control(
				$control,
				[
					'label'      => $label,
					'type'       => Controls_Manager::SLIDER,
					'size_units' => [ 'px' ],
					'range'      => [ 'px' => [ 'min' => 0, 'max' => 240 ] ],
					'selectors'  => [ $selector => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
				]
			);
		}

		$this->end_controls_section();

		$this->start_controls_section( 'section_side', [ 'label' => esc_html__( 'Tarjeta lateral', 'consis-core' ) ] );

		$repeater = new Repeater();
		$repeater->add_control( 'heading', [ 'label' => esc_html__( 'Título', 'consis-core' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Bloque', 'consis-core' ) ] );
		$repeater->add_control( 'text', [ 'label' => esc_html__( 'Texto', 'consis-core' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ] );
		$repeater->add_control(
			'bullets',
			[
				'label'       => esc_html__( 'Puntos (uno por línea)', 'consis-core' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'description' => esc_html__( 'Cada línea es un punto con viñeta de color.', 'consis-core' ),
			]
		);

		$this->add_control(
			'blocks',
			[
				'label'       => esc_html__( 'Bloques', 'consis-core' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ heading }}}',
				'default'     => [
					[ 'heading' => 'Sectores y usuarios', 'text' => 'Texto.' ],
					[ 'heading' => 'Proof points', 'bullets' => "Punto 1\nPunto 2" ],
				],
			]
		);

		$this->register_button_content( 'btn', [ 'text' => esc_html__( 'Solicitar demo', 'consis-core' ) ] );

		$this->add_control(
			'sticky',
			[
				'label'     => esc_html__( 'Fija al hacer scroll', 'consis-core' ),
				'description' => esc_html__( 'Variante antigua. Se ignora si la página tiene activada la Tarjeta flotante de solución (Ajustes de página).', 'consis-core' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'sticky_top',
			[
				'label'      => esc_html__( 'Distancia superior al fijarse', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 240 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-problem' => '--problem-top: {{SIZE}}{{UNIT}};' ],
				'condition'  => [ 'sticky' => 'yes' ],
			]
		);

		$this->add_control(
			'fc_offset',
			[
				'label'       => esc_html__( 'Tarjeta flotante: desplazamiento inicial (px)', 'consis-core' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => -200,
				'max'         => 300,
				'description' => esc_html__( 'Solo con la tarjeta flotante de página: distancia de la tarjeta bajo el inicio de este widget mientras no está fija (por defecto 14).', 'consis-core' ),
				'selectors'   => [ '{{WRAPPER}} .c-problem' => '--fc-offset: {{VALUE}}px;' ],
			]
		);

		$this->add_responsive_control(
			'side_width',
			[
				'label'      => esc_html__( 'Ancho de la tarjeta', 'consis-core' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 200, 'max' => 480 ] ],
				'selectors'  => [ '{{WRAPPER}} .c-problem' => '--problem-side: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// Estilo.
		$this->start_controls_section( 'section_style', [ 'label' => esc_html__( 'Textos', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->register_heading_style( 'title', '{{WRAPPER}} .c-problem__title', [ 'typography' => 'h2' ] );

		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'lead_typography', 'label' => esc_html__( 'Texto destacado', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-problem__lead', 'global' => [ 'default' => 'globals/typography?id=lead' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'content_typography', 'label' => esc_html__( 'Contenido', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-problem__content', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );

		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'content_h2_typography', 'label' => esc_html__( 'Subtítulos del contenido (H2/H3)', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-problem__content h2, {{WRAPPER}} .c-problem__content h3' ] );

		$this->add_control( 'text_color', [ 'label' => esc_html__( 'Color del texto', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-problem__main' => 'color: {{VALUE}};' ] ] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_style_side', [ 'label' => esc_html__( 'Tarjeta lateral', 'consis-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'side_heading_typography', 'label' => esc_html__( 'Títulos', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-problem__side-heading', 'global' => [ 'default' => 'globals/typography?id=secondary' ] ] );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'side_text_typography', 'label' => esc_html__( 'Texto', 'consis-core' ), 'selector' => '{{WRAPPER}} .c-problem__side-text, {{WRAPPER}} .c-problem__bullets', 'global' => [ 'default' => 'globals/typography?id=small' ] ] );
		$this->add_control( 'bullet_color', [ 'label' => esc_html__( 'Color de las viñetas', 'consis-core' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ '{{WRAPPER}} .c-problem' => '--problem-bullet: {{VALUE}};' ] ] );
		$this->register_card_style( 'side', '{{WRAPPER}} .c-problem__card', [ 'label' => esc_html__( 'Tarjeta', 'consis-core' ), 'hover' => false ] );
		$this->register_button_style( 'btn', '{{WRAPPER}} .c-problem__btn' );
		$this->end_controls_section();

		$this->register_theme_color_section();
		$this->register_motion_section();
	}
}
