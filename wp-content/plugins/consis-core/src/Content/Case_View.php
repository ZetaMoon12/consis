<?php
/**
 * Marcado de un caso de éxito (cabecera de color + contenido), compartido por
 * el widget Listado de casos y la plantilla single del tema.
 *
 * Usa <details>/<summary>: el acordeón funciona sin JavaScript; el JS del
 * widget solo añade animación, “uno abierto a la vez” y filtros.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Content;

use Consis\Core\Support\Assets;
use Consis\Core\Support\Inline_Video;

defined( 'ABSPATH' ) || exit;

final class Case_View {

	public const STYLE  = 'case-list';

	/**
	 * Encola el CSS (y el JS) del listado fuera de Elementor.
	 */
	public static function enqueue(): void {
		$handle = Assets::widget_handle( self::STYLE );
		wp_enqueue_style( Assets::HANDLE_COMMON );
		wp_enqueue_style( $handle );
		wp_enqueue_script( $handle );
		// Ilustraciones animadas de los resultados (cargador de video con alfa).
		wp_enqueue_script( Assets::HANDLE_LOTTIE );
	}

	/**
	 * @param array<string, mixed> $case Caso normalizado (Repository::case()).
	 * @param array<string, mixed> $opts open, heading (h2|h3), consult_url, consult_text.
	 */
	public static function render( array $case, array $opts = [] ): void {
		$opts += [
			'open'         => false,
			'heading'      => 'h3',
			'consult_url'  => home_url( '/contacto/#agenda' ),
			'consult_text' => __( 'Agenda una consultoría', 'consis-core' ),
			'static'       => false,
		];

		$c1    = sanitize_hex_color( (string) $case['color_1'] ) ?: '#1f3d8f';
		$c2    = sanitize_hex_color( (string) $case['color_2'] ) ?: '#3f70dd';
		$panel = 'case-' . $case['slug'];
		$meta  = implode( ' · ', array_filter( [ (string) $case['group'], (string) $case['country_label'] ] ) );
		$tag   = $opts['static'] && in_array( $opts['heading'], [ 'h1', 'h2', 'h3' ], true ) ? $opts['heading'] : 'span';
		$data  = [
			'country' => implode( ' ', wp_list_pluck( $case['countries'], 'slug' ) ),
			'line'    => implode( ' ', wp_list_pluck( $case['lines'], 'slug' ) ),
		];
		$wrap  = $opts['static'] ? 'div' : 'details';
		$head  = $opts['static'] ? 'div' : 'summary';

		printf(
			'<%1$s class="c-case" id="%2$s" style="%3$s" data-country="%4$s" data-line="%5$s"%6$s>',
			tag_escape( $wrap ),
			esc_attr( $panel ),
			esc_attr( "--case-1:{$c1};--case-2:{$c2};" ),
			esc_attr( $data['country'] ),
			esc_attr( $data['line'] ),
			( $opts['open'] && ! $opts['static'] ) ? ' open' : ''
		);
		?>
		<<?php echo tag_escape( $head ); ?> class="c-case__head">
			<span class="c-case__brand">
				<?php if ( $case['logo'] ) : ?>
					<span class="c-case__logo"><?php echo wp_get_attachment_image( (int) $case['logo'], 'medium', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => esc_attr( $case['name'] ) ] ); ?></span>
				<?php endif; ?>
				<<?php echo tag_escape( $tag ); ?> class="c-case__client">
					<span class="c-case__name"><?php echo esc_html( $case['name'] ); ?></span>
					<?php if ( '' !== $meta ) : ?>
						<span class="c-case__meta"><?php echo esc_html( $meta ); ?></span>
					<?php endif; ?>
				</<?php echo tag_escape( $tag ); ?>>
			</span>
			<?php if ( $case['tags'] ) : ?>
				<span class="c-case__tags">
					<?php foreach ( $case['tags'] as $consis_t ) : ?>
						<span class="c-case__tag"><?php echo esc_html( $consis_t ); ?></span>
					<?php endforeach; ?>
				</span>
			<?php endif; ?>
			<?php if ( ! $opts['static'] ) : ?>
				<span class="c-case__chevron" aria-hidden="true"><svg width="18" height="10" viewBox="0 0 18 10"><path d="M1 1l8 8 8-8" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></span>
			<?php endif; ?>
		</<?php echo tag_escape( $head ); ?>>

		<div class="c-case__panel">
			<div class="c-case__inner">
				<?php if ( '' !== $case['headline'] && ! $opts['static'] ) : ?>
					<p class="c-case__headline"><?php echo esc_html( $case['headline'] ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $case['description'] ) : ?>
					<p class="c-case__desc"><?php echo esc_html( $case['description'] ); ?></p>
				<?php endif; ?>

				<?php self::story( $case ); ?>
				<?php self::compare( $case ); ?>
				<?php self::results( $case ); ?>
				<?php self::video( $case ); ?>

				<?php if ( '' !== $case['cta_text'] || '' !== $case['solution'] ) : ?>
					<div class="c-case__cta">
						<?php if ( '' !== $case['cta_text'] ) : ?>
							<p class="c-case__cta-text"><?php echo esc_html( $case['cta_text'] ); ?></p>
						<?php endif; ?>
						<div class="c-btns">
							<?php if ( '' !== $case['cta_text'] ) : ?>
								<a class="c-btn c-btn--fill" href="<?php echo esc_url( $opts['consult_url'] ); ?>"><?php echo esc_html( $opts['consult_text'] ); ?></a>
							<?php endif; ?>
							<?php if ( '' !== $case['solution'] ) : ?>
								<a class="c-btn <?php echo '' !== $case['cta_text'] ? 'c-btn--light' : 'c-btn--fill'; ?>" href="<?php echo esc_url( $case['solution'] ); ?>"><?php echo esc_html( $case['button_text'] ?: __( 'Ver solución', 'consis-core' ) ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		printf( '</%s>', tag_escape( $wrap ) );
	}

	/**
	 * @param array<string, mixed> $case Caso.
	 */
	private static function story( array $case ): void {
		$blocks = array_filter(
			[
				[ $case['challenge_title'], $case['challenge'], 'challenge' ],
				[ $case['decision_title'], $case['decision'], 'decision' ],
				[ $case['implementation_title'], $case['implementation'], 'implementation' ],
			],
			static fn( $b ) => '' !== $b[1]
		);
		if ( ! $blocks ) {
			return;
		}
		$image = (int) $case['story_image'];
		?>
		<div class="c-case__story<?php echo $image ? ' has-image' : ''; ?>">
			<?php if ( $image ) : ?>
				<div class="c-case__story-img"><?php echo wp_get_attachment_image( $image, 'medium', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ] ); ?></div>
			<?php endif; ?>
			<?php foreach ( $blocks as $consis_b ) : ?>
				<div class="c-case__block c-case__block--<?php echo esc_attr( $consis_b[2] ); ?>">
					<h3 class="c-case__label"><?php echo esc_html( $consis_b[0] ); ?></h3>
					<p><?php echo esc_html( $consis_b[1] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * @param array<string, mixed> $case Caso.
	 */
	private static function compare( array $case ): void {
		if ( ! $case['before_items'] && ! $case['after_items'] ) {
			return;
		}
		?>
		<div class="c-case__section">
			<h3 class="c-case__label"><?php esc_html_e( 'Antes y después', 'consis-core' ); ?></h3>
			<div class="c-case__compare">
				<?php foreach ( [ 'before', 'after' ] as $consis_side ) : ?>
					<div class="c-case__col c-case__col--<?php echo esc_attr( $consis_side ); ?>">
						<p class="c-case__col-title"><?php echo esc_html( $case[ $consis_side . '_title' ] ); ?></p>
						<ul>
							<?php foreach ( $case[ $consis_side . '_items' ] as $consis_item ) : ?>
								<li><?php echo esc_html( $consis_item ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( '' !== $case['compare_note'] ) : ?>
				<p class="c-case__note"><?php echo esc_html( $case['compare_note'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * @param array<string, mixed> $case Caso.
	 */
	private static function results( array $case ): void {
		if ( ! $case['results'] ) {
			return;
		}
		?>
		<div class="c-case__section">
			<h3 class="c-case__label"><?php esc_html_e( 'Los resultados', 'consis-core' ); ?></h3>
			<ul class="c-case__results" role="list">
				<?php
				foreach ( $case['results'] as $consis_r ) :
					$consis_vid  = Inline_Video::from_ids( (int) ( $consis_r['video_webm'] ?? 0 ), (int) ( $consis_r['video_alpha'] ?? 0 ), (int) ( $consis_r['video_poster'] ?? 0 ) );
					$consis_has  = $consis_vid || $consis_r['icon'];
					$consis_pulse = 'pulse' === ( $consis_r['motion'] ?? '' ) ? ' c-case__result-icon--pulse' : '';
					?>
					<li class="c-case__result<?php echo $consis_has ? ' has-icon' : ''; ?>">
						<?php if ( $consis_vid ) : ?>
							<span class="c-case__result-icon c-case__result-icon--video" aria-hidden="true">
								<?php
								// La proporción real de la ilustración; el CSS la encaja en la caja del icono sin recortarla.
								Inline_Video::render( $consis_vid, 'c-case__anim', sprintf( '--ar:%.4F;', $consis_vid['ratio'] ) );
								?>
							</span>
						<?php elseif ( $consis_r['icon'] ) : ?>
							<span class="c-case__result-icon<?php echo esc_attr( $consis_pulse ); ?>"><?php echo wp_get_attachment_image( (int) $consis_r['icon'], '' !== $consis_pulse ? 'medium' : 'thumbnail', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ] ); ?></span>
						<?php endif; ?>
						<span class="c-case__result-body">
							<strong><?php echo esc_html( $consis_r['title'] ); ?></strong>
							<?php if ( '' !== $consis_r['text'] ) : ?>
								<span><?php echo esc_html( $consis_r['text'] ); ?></span>
							<?php endif; ?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * Video ligero: póster + botón; el iframe se crea al pulsar (JS).
	 *
	 * @param array<string, mixed> $case Caso.
	 */
	private static function video( array $case ): void {
		$url = (string) $case['video'];
		if ( '' === $url ) {
			return;
		}
		$embed = self::embed_url( $url );
		?>
		<div class="c-case__video" data-embed="<?php echo esc_url( $embed ); ?>" data-file="<?php echo '' === $embed ? esc_url( $url ) : ''; ?>">
			<?php if ( $case['video_poster'] ) : ?>
				<?php echo wp_get_attachment_image( (int) $case['video_poster'], 'large', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '', 'class' => 'c-case__video-poster' ] ); ?>
			<?php endif; ?>
			<button type="button" class="c-case__play" aria-label="<?php esc_attr_e( 'Reproducir video del caso', 'consis-core' ); ?>">
				<svg width="34" height="38" viewBox="0 0 34 38" aria-hidden="true"><path d="M2 2l30 17L2 36z" fill="currentColor"/></svg>
			</button>
		</div>
		<?php
	}

	private static function embed_url( string $url ): string {
		if ( preg_match( '~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $url, $m ) ) {
			return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0';
		}
		if ( preg_match( '~vimeo\.com/(\d+)~', $url, $m ) ) {
			return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1';
		}

		return '';
	}
}
