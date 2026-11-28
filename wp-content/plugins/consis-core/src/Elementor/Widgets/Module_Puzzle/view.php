<?php
/**
 * Vista del widget Puzzle de módulos.
 *
 * @var \Consis\Core\Elementor\Widgets\Module_Puzzle\Module_Puzzle $widget
 * @var array<string, mixed>                                        $settings
 * @var array<string, mixed>                                        $main
 * @var array<int, array<string, mixed>>                            $pieces
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_piece = static function ( array $p, string $class, string $style = '' ): void {
	$tag = '' !== $p['url'] ? 'a' : 'div';
	printf( '<%1$s class="%2$s"%3$s%4$s>', tag_escape( $tag ), esc_attr( $class ), '' !== $style ? ' style="' . esc_attr( $style ) . '"' : '', 'a' === $tag ? ' href="' . esc_url( $p['url'] ) . '"' : '' );
	if ( $p['logo'] ) {
		echo '<span class="c-puzzle__logo">' . wp_get_attachment_image( (int) $p['logo'], 'medium', false, [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => esc_attr( $p['name'] ) ] ) . '</span>';
	} elseif ( '' !== $p['name'] ) {
		echo '<span class="c-puzzle__name">' . esc_html( $p['name'] ) . '</span>';
	}
	if ( '' !== $p['text'] ) {
		echo '<span class="c-puzzle__text">' . esc_html( $p['text'] ) . '</span>';
	}
	printf( '</%s>', tag_escape( $tag ) );
};
?>
<div <?php echo $widget->root_attributes( [ 'c-puzzle' ], $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_heading( 'title', 'c-puzzle__title', $settings ); ?>
	<div class="c-puzzle__grid">
		<?php $consis_piece( $main, 'c-puzzle__piece c-puzzle__piece--main' ); ?>
		<?php foreach ( $pieces as $consis_i => $consis_p ) : ?>
			<?php $consis_piece( $consis_p, 'c-puzzle__piece c-puzzle__piece--' . ( $consis_i + 1 ) . ' elementor-repeater-item-' . $consis_p['_id'], '--pz-color:' . $consis_p['color'] . ';' ); ?>
		<?php endforeach; ?>
	</div>
</div>
