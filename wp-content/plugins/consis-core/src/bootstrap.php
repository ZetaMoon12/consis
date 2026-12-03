<?php
/**
 * Archivo barril del plugin: único punto de entrada.
 *
 * Carga el autoloader y registra los servicios. Solo engancha hooks; la
 * lógica se ejecuta cuando WordPress o Elementor disparan esos hooks.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core;

defined( 'ABSPATH' ) || exit;

// Autoload PSR-4 optimizado de Composer (vendor/ no se versiona).
// Si falta, se usa un autoloader PSR-4 mínimo equivalente.
$consis_core_autoload = __DIR__ . '/../vendor/autoload.php';

if ( is_readable( $consis_core_autoload ) ) {
	require_once $consis_core_autoload;
} else {
	spl_autoload_register(
		static function ( string $class ): void {
			$prefix = __NAMESPACE__ . '\\';
			if ( ! str_starts_with( $class, $prefix ) ) {
				return;
			}
			$file = __DIR__ . '/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

unset( $consis_core_autoload );

Plugin::instance()
	->add( PostTypes\Layout::class )
	->add( Content\Post_Types::class )
	->add( Content\Fields::class )
	->add( Content\Repository::class )
	->add( Content\Seo::class )
	->add( Content\Sync::class )
	->add( Support\Assets::class )
	->add( Mail\Settings::class )
	->add( Mail\Mailjet::class )
	->add( Mail\Lead_Routing::class )
	->add( Elementor\Manager::class )
	->add( Elementor\Widgets\Blog_Grid\Rest::class )
	->add( Cli\Commands::class )
	->boot();
