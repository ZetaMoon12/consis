<?php
/**
 * Lectura normalizada de casos, eventos y reportes, con transients.
 *
 * Lee la meta directamente (no depende de get_field), así que funciona aunque
 * ACF esté desactivado. Cada tipo guarda su lista en un transient que se
 * invalida al guardar, borrar o reclasificar una entrada de ese tipo.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Content;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Repository implements Service {

	private const PREFIX = 'consis_q_';
	private const TTL    = DAY_IN_SECONDS;

	private const TYPES = [ Post_Types::CASE, Post_Types::EVENT, Post_Types::REPORT ];

	public function register(): void {
		foreach ( self::TYPES as $type ) {
			add_action( 'save_post_' . $type, [ self::class, 'flush' ] );
		}
		add_action( 'deleted_post', [ self::class, 'flush_for_post' ] );
		add_action( 'trashed_post', [ self::class, 'flush_for_post' ] );
		add_action( 'set_object_terms', [ self::class, 'flush_for_post' ] );
		add_action( 'acf/save_post', [ self::class, 'flush_for_post' ], 20 );
	}

	/**
	 * Invalida todas las listas (son pocas y baratas de reconstruir).
	 */
	public static function flush(): void {
		foreach ( self::TYPES as $type ) {
			delete_transient( self::PREFIX . $type );
		}
	}

	/**
	 * @param int|string $post_id ID de la entrada.
	 */
	public static function flush_for_post( $post_id ): void {
		if ( in_array( get_post_type( (int) $post_id ), self::TYPES, true ) ) {
			self::flush();
		}
	}

	/**
	 * IDs publicados de un tipo, en orden de menú y fecha.
	 *
	 * @return array<int, int>
	 */
	private static function ids( string $type, array $args = [] ): array {
		$key    = self::PREFIX . $type;
		$cached = get_transient( $key );
		if ( is_array( $cached ) && ! $args ) {
			return array_map( 'intval', $cached );
		}

		$ids = get_posts(
			$args + [
				'post_type'        => $type,
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'orderby'          => [ 'menu_order' => 'ASC', 'date' => 'DESC' ],
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			]
		);
		if ( ! $args ) {
			set_transient( $key, $ids, self::TTL );
		}

		return array_map( 'intval', $ids );
	}

	private static function meta( int $id, string $key ): string {
		return trim( (string) get_post_meta( $id, $key, true ) );
	}

	/**
	 * @return array<int, string>
	 */
	private static function lines( string $text ): array {
		return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', $text ) ?: [] ) ) );
	}

	// ------------------------------------------------------------------ Casos

	/**
	 * @param array<int, int> $only IDs concretos (en ese orden); vacío = todos.
	 * @return array<int, array<string, mixed>>
	 */
	public static function cases( array $only = [] ): array {
		$ids = self::ids( Post_Types::CASE );
		if ( $only ) {
			$ids = array_values( array_filter( array_map( 'intval', $only ), static fn( $id ) => in_array( $id, $ids, true ) ) );
		}

		return array_values( array_filter( array_map( [ self::class, 'case' ], $ids ) ) );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public static function case( int $id ): ?array {
		if ( Post_Types::CASE !== get_post_type( $id ) ) {
			return null;
		}

		$results = [];
		for ( $i = 1; $i <= Fields::RESULTS; $i++ ) {
			$title = self::meta( $id, "result_{$i}_title" );
			$text  = self::meta( $id, "result_{$i}_text" );
			if ( '' === $title && '' === $text ) {
				continue;
			}
			$results[] = [
				'icon'  => (int) get_post_meta( $id, "result_{$i}_icon", true ),
				'video_webm'   => (int) get_post_meta( $id, "result_{$i}_video_webm", true ),
				'video_alpha'  => (int) get_post_meta( $id, "result_{$i}_video_alpha", true ),
				'video_poster' => (int) get_post_meta( $id, "result_{$i}_video_poster", true ),
				'motion'       => self::meta( $id, "result_{$i}_motion" ),
				'title' => $title,
				'text'  => $text,
			];
		}

		$solution = get_post_meta( $id, 'solution', true );
		if ( is_numeric( $solution ) ) {
			$solution = (string) get_permalink( (int) $solution );
		}

		$terms = static fn( string $tax ): array => array_map(
			static fn( \WP_Term $t ): array => [ 'slug' => $t->slug, 'name' => $t->name ],
			wp_get_post_terms( $id, $tax ) ?: []
		);

		return [
			'id'                   => $id,
			'slug'                 => (string) get_post_field( 'post_name', $id ),
			'name'                 => get_the_title( $id ),
			'url'                  => (string) get_permalink( $id ),
			'logo'                 => (int) get_post_meta( $id, 'logo', true ),
			'group'                => self::meta( $id, 'group' ),
			'country_label'        => self::meta( $id, 'country_label' ),
			'tags'                 => self::lines( self::meta( $id, 'tags' ) ),
			'color_1'              => self::meta( $id, 'color_1' ) ?: '#1f3d8f',
			'color_2'              => self::meta( $id, 'color_2' ) ?: '#3f70dd',
			'headline'             => self::meta( $id, 'headline' ),
			'card_title'           => self::meta( $id, 'card_title' ),
			'description'          => self::meta( $id, 'description' ),
			'summary'              => has_excerpt( $id ) ? (string) get_post_field( 'post_excerpt', $id ) : self::meta( $id, 'description' ),
			'challenge_title'      => self::meta( $id, 'challenge_title' ) ?: __( 'El reto', 'consis-core' ),
			'challenge'            => self::meta( $id, 'challenge' ),
			'decision_title'       => self::meta( $id, 'decision_title' ) ?: __( 'La decisión', 'consis-core' ),
			'decision'             => self::meta( $id, 'decision' ),
			'implementation_title' => self::meta( $id, 'implementation_title' ) ?: __( 'La implementación', 'consis-core' ),
			'implementation'       => self::meta( $id, 'implementation' ),
			'story_image'          => (int) get_post_meta( $id, 'story_image', true ),
			'before_title'         => self::meta( $id, 'before_title' ),
			'after_title'          => self::meta( $id, 'after_title' ),
			'before_items'         => self::lines( self::meta( $id, 'before_items' ) ),
			'after_items'          => self::lines( self::meta( $id, 'after_items' ) ),
			'compare_note'         => self::meta( $id, 'compare_note' ),
			'results'              => $results,
			'video'                => self::meta( $id, 'video' ),
			'video_poster'         => (int) get_post_meta( $id, 'video_poster', true ),
			'cta_text'             => self::meta( $id, 'cta_text' ),
			'solution'             => is_string( $solution ) ? $solution : '',
			'button_text'          => self::meta( $id, 'button_text' ),
			'countries'            => $terms( Post_Types::COUNTRY ),
			'lines'                => $terms( Post_Types::LINE ),
		];
	}

	/**
	 * Opciones para selects del editor: [id => nombre].
	 *
	 * @return array<int|string, string>
	 */
	public static function case_options(): array {
		$out = [];
		foreach ( self::ids( Post_Types::CASE ) as $id ) {
			$out[ $id ] = get_the_title( $id );
		}

		return $out;
	}

	// ---------------------------------------------------------------- Eventos

	/**
	 * @param string $when upcoming|past|all.
	 * @return array<int, array<string, mixed>>
	 */
	public static function events( string $when = 'upcoming' ): array {
		$today = (int) wp_date( 'Ymd' );
		$out   = [];
		foreach ( self::ids( Post_Types::EVENT ) as $id ) {
			$start = (int) get_post_meta( $id, 'start_date', true );
			$end   = (int) get_post_meta( $id, 'end_date', true ) ?: $start;
			$past  = $end && $end < $today;
			if ( ( 'upcoming' === $when && $past ) || ( 'past' === $when && ! $past ) ) {
				continue;
			}
			$out[] = [
				'id'       => $id,
				'title'    => get_the_title( $id ),
				'url'      => (string) get_permalink( $id ),
				'image'    => (int) get_post_thumbnail_id( $id ),
				'summary'  => (string) get_post_field( 'post_excerpt', $id ),
				'start'    => $start,
				'end'      => $end,
				'dates'    => self::date_range( $start, $end ),
				'place'    => self::meta( $id, 'place' ),
				'stand'    => self::meta( $id, 'stand' ),
				'cta_text' => self::meta( $id, 'cta_text' ) ?: __( 'Agenda una reunión', 'consis-core' ),
				'cta_url'  => self::meta( $id, 'cta_url' ) ?: home_url( '/contacto/#agenda' ),
				'past'     => $past,
			];
		}
		usort( $out, static fn( $a, $b ) => 'past' === $when ? $b['start'] <=> $a['start'] : $a['start'] <=> $b['start'] );

		return $out;
	}

	/**
	 * “Del 29 de septiembre al 2 de octubre de 2026”.
	 */
	public static function date_range( int $start, int $end ): string {
		if ( ! $start ) {
			return '';
		}
		$s = \DateTimeImmutable::createFromFormat( 'Ymd', (string) $start, wp_timezone() );
		$e = \DateTimeImmutable::createFromFormat( 'Ymd', (string) ( $end ?: $start ), wp_timezone() );
		if ( ! $s || ! $e ) {
			return '';
		}
		if ( $s == $e ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
			return wp_date( 'j \d\e F \d\e Y', $s->getTimestamp() );
		}
		$same_year = $s->format( 'Y' ) === $e->format( 'Y' );

		return sprintf(
			/* translators: 1: fecha inicial, 2: fecha final. */
			__( 'Del %1$s al %2$s', 'consis-core' ),
			wp_date( $same_year ? 'j \d\e F' : 'j \d\e F \d\e Y', $s->getTimestamp() ),
			wp_date( 'j \d\e F \d\e Y', $e->getTimestamp() )
		);
	}

	// --------------------------------------------------------------- Reportes

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function reports(): array {
		$out = [];
		foreach ( self::ids( Post_Types::REPORT ) as $id ) {
			$pdf    = (int) get_post_meta( $id, 'pdf', true );
			$access = self::meta( $id, 'access' ) ?: 'form';
			$free   = $pdf && 'free' === $access;
			$out[]  = [
				'id'          => $id,
				'title'       => get_the_title( $id ),
				'url'         => (string) get_permalink( $id ),
				'image'       => (int) get_post_thumbnail_id( $id ),
				'year'        => self::meta( $id, 'year' ),
				'description' => self::meta( $id, 'description' ) ?: (string) get_post_field( 'post_excerpt', $id ),
				'pdf'         => $pdf,
				'access'      => $access,
				'download'    => $free ? (string) wp_get_attachment_url( $pdf ) : add_query_arg( 'reporte', rawurlencode( get_the_title( $id ) ), home_url( '/contacto/' ) ) . '#agenda',
				'is_free'     => $free,
			];
		}

		return $out;
	}
}
