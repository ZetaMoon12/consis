<?php
/**
 * Archivo barril del tema: único punto de entrada.
 *
 * Carga el autoloader y registra los servicios. Ninguna clase ejecuta
 * lógica al incluirse: solo engancha hooks en register().
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

namespace Consis\Theme;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';

define( 'CONSIS_THEME_DIR', get_template_directory() );
define( 'CONSIS_THEME_URI', get_template_directory_uri() );

// Autoload PSR-4 optimizado de Composer (vendor/ no se versiona).
// Si falta, se usa un autoloader PSR-4 mínimo equivalente.
$consis_autoload = __DIR__ . '/../vendor/autoload.php';

if ( is_readable( $consis_autoload ) ) {
	require_once $consis_autoload;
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

require_once __DIR__ . '/helpers.php';

/**
 * Servicios del tema, en orden de registro.
 *
 * @var array<int, class-string<Core\Service>> $consis_services
 */
$consis_services = [
	Core\Theme::class,
	Core\Assets::class,
	Core\Fonts::class,
	Core\Performance::class,
	Core\Layout::class,
	Core\Entries::class,
];

foreach ( $consis_services as $consis_service ) {
	( new $consis_service() )->register();
}

unset( $consis_autoload, $consis_services, $consis_service );
