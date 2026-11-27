<?php
/**
 * Comandos WP-CLI del plugin.
 *
 *   wp consis seed-kit   Carga Global Colors y Global Fonts en el Kit activo.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Cli;

use Consis\Core\Contracts\Service;
use Consis\Core\Elementor\Kit\Defaults;

defined( 'ABSPATH' ) || exit;

final class Commands implements Service {

	public function register(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'consis seed-kit', [ $this, 'seed_kit' ] );
		}
	}

	/**
	 * Carga los Global Colors y Global Fonts de Consis en el Kit de Elementor.
	 *
	 * Idempotente: actualiza por _id y conserva lo añadido a mano.
	 *
	 * ## EXAMPLES
	 *
	 *     wp consis seed-kit --user=consis_admin
	 *
	 * @param array<int, string>    $args       Argumentos.
	 * @param array<string, string> $assoc_args Opciones.
	 */
	public function seed_kit( array $args = [], array $assoc_args = [] ): void {
		if ( ! did_action( 'elementor/loaded' ) ) {
			\WP_CLI::error( 'Elementor no está activo.' );
		}

		$plugin = \Elementor\Plugin::$instance;
		$kit    = $plugin->kits_manager->get_active_kit();

		if ( ! $kit || ! $kit->get_main_id() ) {
			\WP_CLI::error( 'No hay un Kit activo de Elementor.' );
		}

		$settings = $kit->get_meta( \Elementor\Core\Settings\Page\Manager::META_KEY );
		$settings = Defaults::merge( is_array( $settings ) ? $settings : [] );

		if ( ! current_user_can( 'manage_options' ) ) {
			\WP_CLI::error( 'Ejecuta el comando como administrador: wp consis seed-kit --user=<admin>' );
		}

		// save() reemplaza los ajustes completos (update_settings() fusiona
		// listas por índice y podría mezclar entradas distintas).
		if ( ! $kit->save( [ 'settings' => $settings ] ) ) {
			\WP_CLI::error( 'Elementor no pudo guardar el Kit.' );
		}
		$plugin->files_manager->clear_cache();

		\WP_CLI::success(
			sprintf(
				'Kit %d actualizado: %d colores y %d fuentes globales.',
				$kit->get_main_id(),
				count( $settings['system_colors'] ) + count( $settings['custom_colors'] ),
				count( $settings['system_typography'] ) + count( $settings['custom_typography'] )
			)
		);
	}
}
