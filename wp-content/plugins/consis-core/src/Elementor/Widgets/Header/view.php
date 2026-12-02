<?php
/**
 * Vista del widget Header / Mega Menú.
 *
 * @var \Consis\Core\Elementor\Widgets\Header\Header $widget
 * @var array<string, mixed>                         $settings
 * @var array<int, array<string, mixed>>             $items
 * @var int[]                                        $current
 * @var string                                       $uid
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$consis_logo = static function ( array $media, string $class ): string {
	$id = (int) ( $media['id'] ?? 0 );
	if ( $id ) {
		return (string) wp_get_attachment_image( $id, 'full', false, [ 'class' => $class, 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager', 'decoding' => 'async' ] );
	}
	if ( ! empty( $media['url'] ) ) {
		return '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $media['url'] ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" decoding="async">';
	}
	return '';
};

$consis_logo_html  = $consis_logo( (array) ( $settings['logo'] ?? [] ), 'c-header__logo-img' );
$consis_logo_light = $consis_logo( (array) ( $settings['logo_light'] ?? [] ), 'c-header__logo-img c-header__logo-img--light' );
$consis_is_current = static fn( array $node ): bool => $node['object_id'] && in_array( $node['object_id'], $current, true );

$consis_classes = [
	'c-header',
	'c-header--bp-' . ( 'mobile' === ( $settings['breakpoint'] ?? 'tablet' ) ? 'mobile' : 'tablet' ),
	'yes' === ( $settings['sticky'] ?? '' ) ? 'c-header--sticky' : '',
	'yes' === ( $settings['transparent'] ?? '' ) ? 'c-header--transparent' : '',
	'' !== $consis_logo_light ? 'c-header--has-light-logo' : '',
];

/**
 * Columnas de un panel.
 *
 * @param array<int, array<string, mixed>> $tree Árbol del menú del panel.
 */
$consis_columns = static function ( array $tree ) use ( $consis_is_current ): void {
	foreach ( $tree as $col ) {
		$hide = in_array( 'mega-hide-title', $col['classes'], true );
		$span = in_array( 'mega-span-2', $col['classes'], true );
		?>
		<div class="c-header__col<?php echo $span ? ' is-span-2' : ''; ?>">
			<p class="c-header__col-title<?php echo $hide ? ' is-empty' : ''; ?>"><?php echo $hide ? '&nbsp;' : esc_html( $col['title'] ); ?></p>
			<ul class="c-header__col-list">
				<?php
				$links = $col['children'] ?: [ $col ];
				foreach ( $links as $link ) :
					?>
					<li>
						<a class="c-header__mega-link" href="<?php echo esc_url( $link['url'] ); ?>"<?php echo $consis_is_current( $link ) ? ' aria-current="page"' : ''; ?><?php echo '_blank' === $link['target'] ? ' target="_blank" rel="noopener"' : ''; ?>>
							<span class="c-header__mega-title"><?php echo esc_html( $link['title'] ); ?></span>
							<?php if ( '' !== $link['desc'] ) : ?>
								<span class="c-header__mega-desc"><?php echo esc_html( $link['desc'] ); ?></span>
							<?php endif; ?>
						</a>
						<?php if ( ! empty( $link['children'] ) ) : ?>
							<ul class="c-header__sub-list">
								<?php foreach ( $link['children'] as $sub ) : ?>
									<li>
										<a class="c-header__sub-link" href="<?php echo esc_url( $sub['url'] ); ?>"<?php echo $consis_is_current( $sub ) ? ' aria-current="page"' : ''; ?><?php echo '_blank' === $sub['target'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $sub['title'] ); ?></a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
};

/**
 * Enlace "Ver todo" al final del panel de un ítem con enlace propio.
 *
 * @param array<string, mixed> $item Ítem del menú principal.
 */
$consis_all = static function ( array $item ): void {
	if ( empty( $item['panel']['link'] ) || '' === $item['url'] ) {
		return;
	}
	$label = '' !== $item['panel']['all'] ? $item['panel']['all'] : $item['title'];
	?>
	<p class="c-header__mega-all"><a class="c-header__mega-all-link" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $label ); ?><svg width="14" height="10" viewBox="0 0 14 10" aria-hidden="true"><path d="M1 5h12M9 1l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></a></p>
	<?php
};
?>
<div <?php echo $widget->root_attributes( $consis_classes, $settings, [ 'data-consis-header' => '' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="c-header__bar">
		<div class="c-header__inner">
			<a class="c-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<?php
				if ( '' !== $consis_logo_html ) {
					echo $consis_logo_html . $consis_logo_light; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image / esc_*.
				} else {
					echo '<span class="c-header__logo-text">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
				}
				?>
			</a>

			<?php if ( $items ) : ?>
				<nav class="c-header__nav" aria-label="<?php esc_attr_e( 'Principal', 'consis-core' ); ?>">
					<ul class="c-header__menu">
						<?php foreach ( $items as $consis_i => $consis_item ) : ?>
							<li class="c-header__item<?php echo $consis_item['panel'] ? ' has-mega' : ''; ?><?php echo $consis_item['active'] ? ' is-active' : ''; ?>">
								<?php if ( $consis_item['panel'] ) : ?>
									<?php if ( $consis_item['panel']['link'] ) : ?>
										<a class="c-header__link" href="<?php echo esc_url( $consis_item['url'] ); ?>" aria-haspopup="true" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid . '-mega-' . $consis_i ); ?>" data-mega-link<?php echo $consis_item['active'] ? ' aria-current="page"' : ''; ?>>
											<?php echo esc_html( $consis_item['title'] ); ?>
											<svg class="c-header__chev" width="10" height="6" viewBox="0 0 10 6" aria-hidden="true"><path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
										</a>
									<?php else : ?>
										<button type="button" class="c-header__link" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid . '-mega-' . $consis_i ); ?>">
											<?php echo esc_html( $consis_item['title'] ); ?>
											<svg class="c-header__chev" width="10" height="6" viewBox="0 0 10 6" aria-hidden="true"><path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
										</button>
									<?php endif; ?>
									<div class="c-header__mega" id="<?php echo esc_attr( $uid . '-mega-' . $consis_i ); ?>" hidden>
										<div class="c-header__mega-inner" style="--mega-cols: <?php echo (int) $consis_item['panel']['columns']; ?>">
											<?php $consis_columns( $consis_item['panel']['tree'] ); ?>
											<?php $consis_all( $consis_item ); ?>
										</div>
									</div>
								<?php else : ?>
									<a class="c-header__link" href="<?php echo esc_url( $consis_item['url'] ); ?>"<?php echo $consis_item['active'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $consis_item['title'] ); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<div class="c-header__actions">
				<?php
				$widget->render_button( 'btn1', 'c-header__btn c-header__btn--1', $settings );
				$widget->render_button( 'btn2', 'c-header__btn c-header__btn--2', $settings );
				?>
			</div>

			<button type="button" class="c-header__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid . '-drawer' ); ?>" aria-label="<?php esc_attr_e( 'Abrir menú', 'consis-core' ); ?>" data-label-open="<?php esc_attr_e( 'Abrir menú', 'consis-core' ); ?>" data-label-close="<?php esc_attr_e( 'Cerrar menú', 'consis-core' ); ?>">
				<span class="c-header__toggle-bars" aria-hidden="true"></span>
			</button>
		</div>
	</div>

	<div class="c-header__drawer" id="<?php echo esc_attr( $uid . '-drawer' ); ?>" hidden>
		<nav aria-label="<?php esc_attr_e( 'Principal (mobile)', 'consis-core' ); ?>">
			<ul class="c-header__drawer-list">
				<?php foreach ( $items as $consis_i => $consis_item ) : ?>
					<?php if ( $consis_item['panel'] ) : ?>
						<li class="c-header__acc">
							<?php if ( $consis_item['panel']['link'] ) : ?>
								<div class="c-header__acc-row">
									<a class="c-header__drawer-link" href="<?php echo esc_url( $consis_item['url'] ); ?>"<?php echo $consis_item['active'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $consis_item['title'] ); ?></a>
									<button type="button" class="c-header__acc-toggle c-header__acc-arrow" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid . '-acc-' . $consis_i ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: item */ __( 'Mostrar accesos de %s', 'consis-core' ), $consis_item['title'] ) ); ?>">
										<svg class="c-header__chev" width="18" height="10" viewBox="0 0 18 10" aria-hidden="true"><path d="M1 1l8 8 8-8" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
									</button>
								</div>
							<?php else : ?>
								<button type="button" class="c-header__drawer-link c-header__acc-toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid . '-acc-' . $consis_i ); ?>">
									<?php echo esc_html( $consis_item['title'] ); ?>
									<svg class="c-header__chev" width="18" height="10" viewBox="0 0 18 10" aria-hidden="true"><path d="M1 1l8 8 8-8" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
								</button>
							<?php endif; ?>
							<div class="c-header__acc-panel" id="<?php echo esc_attr( $uid . '-acc-' . $consis_i ); ?>">
								<div class="c-header__acc-inner">
									<?php $consis_columns( $consis_item['panel']['tree'] ); ?>
									<?php $consis_all( $consis_item ); ?>
								</div>
							</div>
						</li>
					<?php else : ?>
						<li><a class="c-header__drawer-link" href="<?php echo esc_url( $consis_item['url'] ); ?>"<?php echo $consis_item['active'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $consis_item['title'] ); ?></a></li>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php
				foreach ( [ 'btn1', 'btn2' ] as $consis_btn ) :
					$consis_text = trim( (string) ( $settings[ "{$consis_btn}_text" ] ?? '' ) );
					$consis_url  = (string) ( $settings[ "{$consis_btn}_link" ]['url'] ?? '' );
					if ( '' === $consis_text || '' === $consis_url ) {
						continue;
					}
					?>
					<li><a class="c-header__drawer-link" href="<?php echo esc_url( $consis_url ); ?>"><?php echo esc_html( $consis_text ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	</div>
</div>
