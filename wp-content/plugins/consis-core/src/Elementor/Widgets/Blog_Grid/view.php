<?php
/**
 * Vista del widget Listado del blog.
 *
 * @var \Consis\Core\Elementor\Widgets\Blog_Grid\Blog_Grid $widget
 * @var array<string, mixed>                                $settings
 * @var array<string, mixed>                                $cfg
 * @var string                                              $sig
 * @var array<string, mixed>|null                           $feat
 * @var int                                                 $page
 * @var int                                                 $pages
 * @var bool                                                $preview
 * @var bool                                                $has
 * @var string                                              $results
 *
 * @package Consis\Core
 */

declare(strict_types=1);

use Consis\Core\Elementor\Widgets\Blog_Grid\Blog_Grid;

defined( 'ABSPATH' ) || exit;

// El paginador por AJAX no se activa en la vista previa de borradores.
$consis_ajax = ! $preview && ! empty( $cfg['paginate'] );
$consis_attr = $consis_ajax ? [
	'data-rest' => esc_url_raw( rest_url( 'consis/v1/blog' ) ),
	'data-cfg'  => (string) wp_json_encode( $cfg ),
	'data-sig'  => $sig,
	'data-var'  => Blog_Grid::PAGE_VAR,
] : [];
?>
<div <?php echo $widget->root_attributes( [ 'c-blog' ], $settings, $consis_attr ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php $widget->render_section_head( $settings ); ?>

	<?php if ( $preview ) : ?>
		<p class="c-blog__notice"><?php esc_html_e( 'Vista previa con borradores (solo visible para editores).', 'consis-core' ); ?></p>
	<?php endif; ?>

	<?php if ( $feat ) : ?>
		<div class="c-blog__item c-blog__feat"><?php Blog_Grid::render_card( $feat, true, $cfg ); ?></div>
	<?php endif; ?>

	<?php $widget->render_section_foot( $settings ); ?>

	<?php if ( ! $has ) : ?>
		<p class="c-blog__empty"><?php echo esc_html( (string) ( $settings['empty_text'] ?? '' ) ); ?></p>
	<?php endif; ?>

	<div class="c-blog__results" data-blog-results tabindex="-1" aria-label="<?php esc_attr_e( 'Artículos del blog', 'consis-core' ); ?>">
		<?php echo $results; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML construido y escapado por el widget. ?>
	</div>
	<p class="c-blog__sr" role="status" aria-live="polite" data-blog-status></p>
</div>
