<?php
/**
 * Grupos de campos ACF registrados por código (acf_add_local_field_group),
 * para que viajen con el plugin y no dependan de la base de datos.
 *
 * ACF gratuito no incluye Repeater: los resultados de un caso son seis
 * grupos fijos (result_1 … result_6); los que queden vacíos no se muestran.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Content;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Fields implements Service {

	public const RESULTS = 6;

	public function register(): void {
		add_action( 'acf/init', [ $this, 'register_groups' ] );
	}

	public function register_groups(): void {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}

		acf_add_local_field_group( self::case_group() );
		acf_add_local_field_group( self::event_group() );
		acf_add_local_field_group( self::report_group() );
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function case_group(): array {
		$f = static fn( string $name, string $label, string $type, array $extra = [] ): array => [
			'key'   => 'field_consis_case_' . $name,
			'name'  => $name,
			'label' => $label,
			'type'  => $type,
		] + $extra;

		$tab = static fn( string $name, string $label ): array => [
			'key'       => 'field_consis_case_tab_' . $name,
			'label'     => $label,
			'type'      => 'tab',
			'placement' => 'top',
		];

		$fields = [
			$tab( 'head', __( 'Cabecera', 'consis-core' ) ),
			$f( 'logo', __( 'Logo del cliente', 'consis-core' ), 'image', [ 'return_format' => 'id', 'preview_size' => 'medium', 'instructions' => __( 'Versión blanca, sobre la cabecera de color. Si no hay logo se muestra el nombre del caso.', 'consis-core' ) ] ),
			$f( 'group', __( 'Grupo', 'consis-core' ), 'text', [ 'instructions' => __( 'Ej.: Grupo Financiero Intercorp', 'consis-core' ) ] ),
			$f( 'country_label', __( 'País (texto de la cabecera)', 'consis-core' ), 'text', [ 'instructions' => __( 'Ej.: Perú. Para filtrar usa la taxonomía País.', 'consis-core' ) ] ),
			$f( 'tags', __( 'Etiquetas', 'consis-core' ), 'textarea', [ 'rows' => 3, 'new_lines' => '', 'instructions' => __( 'Una por línea.', 'consis-core' ) ] ),
			$f( 'color_1', __( 'Color 1 de la cabecera', 'consis-core' ), 'color_picker', [ 'default_value' => '#1f3d8f', 'wrapper' => [ 'width' => '50' ] ] ),
			$f( 'color_2', __( 'Color 2 de la cabecera', 'consis-core' ), 'color_picker', [ 'default_value' => '#3f70dd', 'wrapper' => [ 'width' => '50' ] ] ),
			$f( 'headline', __( 'Titular', 'consis-core' ), 'text' ),
			$f( 'card_title', __( 'Titular corto (tarjetas de Casos destacados)', 'consis-core' ), 'text', [ 'instructions' => __( 'Vacío: se usa el titular.', 'consis-core' ) ] ),
			$f( 'description', __( 'Descripción del cliente', 'consis-core' ), 'textarea', [ 'rows' => 3, 'new_lines' => '' ] ),

			$tab( 'story', __( 'Reto e implementación', 'consis-core' ) ),
			$f( 'challenge_title', __( 'Título del reto', 'consis-core' ), 'text', [ 'default_value' => 'El reto', 'wrapper' => [ 'width' => '30' ] ] ),
			$f( 'challenge', __( 'Reto', 'consis-core' ), 'textarea', [ 'rows' => 4, 'new_lines' => '', 'wrapper' => [ 'width' => '70' ] ] ),
			$f( 'decision_title', __( 'Título de la decisión', 'consis-core' ), 'text', [ 'default_value' => 'La decisión', 'wrapper' => [ 'width' => '30' ] ] ),
			$f( 'decision', __( 'Decisión (opcional)', 'consis-core' ), 'textarea', [ 'rows' => 4, 'new_lines' => '', 'wrapper' => [ 'width' => '70' ] ] ),
			$f( 'implementation_title', __( 'Título de la implementación', 'consis-core' ), 'text', [ 'default_value' => 'La implementación', 'wrapper' => [ 'width' => '30' ] ] ),
			$f( 'implementation', __( 'Implementación', 'consis-core' ), 'textarea', [ 'rows' => 4, 'new_lines' => '', 'wrapper' => [ 'width' => '70' ] ] ),
			$f( 'story_image', __( 'Ilustración (opcional)', 'consis-core' ), 'image', [ 'return_format' => 'id', 'preview_size' => 'thumbnail', 'instructions' => __( 'Se muestra junto a la decisión.', 'consis-core' ) ] ),

			$tab( 'compare', __( 'Antes y después', 'consis-core' ) ),
			$f( 'before_title', __( 'Título “Antes”', 'consis-core' ), 'text', [ 'wrapper' => [ 'width' => '50' ] ] ),
			$f( 'after_title', __( 'Título “Después”', 'consis-core' ), 'text', [ 'wrapper' => [ 'width' => '50' ] ] ),
			$f( 'before_items', __( 'Antes (una línea por elemento)', 'consis-core' ), 'textarea', [ 'rows' => 4, 'new_lines' => '', 'wrapper' => [ 'width' => '50' ] ] ),
			$f( 'after_items', __( 'Después (una línea por elemento)', 'consis-core' ), 'textarea', [ 'rows' => 4, 'new_lines' => '', 'wrapper' => [ 'width' => '50' ] ] ),
			$f( 'compare_note', __( 'Nota bajo la comparación', 'consis-core' ), 'textarea', [ 'rows' => 2, 'new_lines' => '' ] ),

			$tab( 'results', __( 'Resultados', 'consis-core' ) ),
		];

		for ( $i = 1; $i <= self::RESULTS; $i++ ) {
			$fields[] = [
				'key'        => 'field_consis_case_result_' . $i,
				'name'       => 'result_' . $i,
				/* translators: %d: número de resultado. */
				'label'      => sprintf( __( 'Resultado %d', 'consis-core' ), $i ),
				'type'       => 'group',
				'layout'     => 'row',
				'sub_fields' => [
					[ 'key' => 'field_consis_case_result_' . $i . '_icon', 'name' => 'icon', 'label' => __( 'Icono o imagen', 'consis-core' ), 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'thumbnail' ],
					[ 'key' => 'field_consis_case_result_' . $i . '_title', 'name' => 'title', 'label' => __( 'Título', 'consis-core' ), 'type' => 'text' ],
					[ 'key' => 'field_consis_case_result_' . $i . '_text', 'name' => 'text', 'label' => __( 'Texto', 'consis-core' ), 'type' => 'textarea', 'rows' => 2, 'new_lines' => '' ],
					[ 'key' => 'field_consis_case_result_' . $i . '_video_webm', 'name' => 'video_webm', 'label' => __( 'Ilustración animada: WebM con alfa', 'consis-core' ), 'type' => 'file', 'return_format' => 'id', 'mime_types' => 'webm', 'instructions' => __( 'Opcional. Sustituye al icono; se reproduce en bucle al entrar en pantalla.', 'consis-core' ) ],
					[ 'key' => 'field_consis_case_result_' . $i . '_video_alpha', 'name' => 'video_alpha', 'label' => __( 'Ilustración animada: MP4 alfa apilado (Safari)', 'consis-core' ), 'type' => 'file', 'return_format' => 'id', 'mime_types' => 'mp4' ],
					[ 'key' => 'field_consis_case_result_' . $i . '_video_poster', 'name' => 'video_poster', 'label' => __( 'Ilustración animada: póster', 'consis-core' ), 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'thumbnail', 'instructions' => __( 'Se ve mientras carga y con "reducir movimiento".', 'consis-core' ) ],
					[ 'key' => 'field_consis_case_result_' . $i . '_motion', 'name' => 'motion', 'label' => __( 'Animación CSS del icono', 'consis-core' ), 'type' => 'select', 'choices' => [ '' => __( 'Ninguna', 'consis-core' ), 'pulse' => __( 'Pulso (campana)', 'consis-core' ) ], 'default_value' => '', 'allow_null' => 0 ],
				],
			];
		}

		array_push(
			$fields,
			$tab( 'cta', __( 'Video y botón', 'consis-core' ) ),
			$f( 'video', __( 'Video (URL de YouTube, Vimeo o MP4)', 'consis-core' ), 'url' ),
			$f( 'video_poster', __( 'Póster del video', 'consis-core' ), 'image', [ 'return_format' => 'id', 'preview_size' => 'medium' ] ),
			$f( 'cta_text', __( 'Frase de cierre', 'consis-core' ), 'text', [ 'instructions' => __( 'Ej.: Si tu core no te deja escalar al ritmo del negocio, conversemos.', 'consis-core' ) ] ),
			$f( 'solution', __( 'Enlace a la solución', 'consis-core' ), 'page_link', [ 'post_type' => [ 'page' ], 'allow_null' => 1, 'wrapper' => [ 'width' => '60' ] ] ),
			$f( 'button_text', __( 'Texto del botón', 'consis-core' ), 'text', [ 'default_value' => 'Ver solución', 'wrapper' => [ 'width' => '40' ] ] )
		);

		return [
			'key'      => 'group_consis_case',
			'title'    => __( 'Caso de éxito', 'consis-core' ),
			'fields'   => $fields,
			'location' => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => Post_Types::CASE ] ] ],
			'position' => 'acf_after_title',
			'style'    => 'seamless',
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function event_group(): array {
		$f = static fn( string $name, string $label, string $type, array $extra = [] ): array => [
			'key'   => 'field_consis_event_' . $name,
			'name'  => $name,
			'label' => $label,
			'type'  => $type,
		] + $extra;

		return [
			'key'      => 'group_consis_event',
			'title'    => __( 'Datos del evento', 'consis-core' ),
			'fields'   => [
				$f( 'start_date', __( 'Fecha de inicio', 'consis-core' ), 'date_picker', [ 'display_format' => 'd/m/Y', 'return_format' => 'Ymd', 'required' => 1, 'wrapper' => [ 'width' => '50' ] ] ),
				$f( 'end_date', __( 'Fecha de fin', 'consis-core' ), 'date_picker', [ 'display_format' => 'd/m/Y', 'return_format' => 'Ymd', 'wrapper' => [ 'width' => '50' ] ] ),
				$f( 'place', __( 'Lugar', 'consis-core' ), 'text', [ 'instructions' => __( 'Ej.: Hotel Hilton, Cartagena', 'consis-core' ) ] ),
				$f( 'stand', __( 'Stand', 'consis-core' ), 'text', [ 'instructions' => __( 'Ej.: Stand #6, con mesa de reuniones dedicada', 'consis-core' ) ] ),
				$f( 'cta_text', __( 'Texto del botón', 'consis-core' ), 'text', [ 'default_value' => 'Agenda una reunión', 'wrapper' => [ 'width' => '40' ] ] ),
				$f( 'cta_url', __( 'Enlace del botón', 'consis-core' ), 'url', [ 'instructions' => __( 'Vacío: formulario de contacto.', 'consis-core' ), 'wrapper' => [ 'width' => '60' ] ] ),
			],
			'location' => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => Post_Types::EVENT ] ] ],
			'position' => 'acf_after_title',
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function report_group(): array {
		$f = static fn( string $name, string $label, string $type, array $extra = [] ): array => [
			'key'   => 'field_consis_report_' . $name,
			'name'  => $name,
			'label' => $label,
			'type'  => $type,
		] + $extra;

		return [
			'key'      => 'group_consis_report',
			'title'    => __( 'Datos del reporte', 'consis-core' ),
			'fields'   => [
				$f( 'year', __( 'Año', 'consis-core' ), 'number', [ 'min' => 2000, 'max' => 2100, 'wrapper' => [ 'width' => '30' ] ] ),
				$f( 'access', __( 'Acceso', 'consis-core' ), 'select', [ 'choices' => [ 'free' => __( 'Descarga libre', 'consis-core' ), 'form' => __( 'Con formulario', 'consis-core' ) ], 'default_value' => 'form', 'wrapper' => [ 'width' => '70' ] ] ),
				$f( 'description', __( 'Descripción', 'consis-core' ), 'textarea', [ 'rows' => 3, 'new_lines' => '' ] ),
				$f( 'pdf', __( 'PDF', 'consis-core' ), 'file', [ 'return_format' => 'id', 'mime_types' => 'pdf', 'instructions' => __( 'Sin PDF, el botón lleva al formulario de solicitud.', 'consis-core' ) ] ),
			],
			'location' => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => Post_Types::REPORT ] ] ],
			'position' => 'acf_after_title',
		];
	}
}
