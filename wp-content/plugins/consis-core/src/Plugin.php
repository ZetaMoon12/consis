<?php
/**
 * Contenedor simple de servicios del plugin.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?self $instance = null;

	/**
	 * Clases de servicio pendientes de arrancar.
	 *
	 * @var array<int, class-string<Service>>
	 */
	private array $queue = [];

	/**
	 * Servicios instanciados, por clase.
	 *
	 * @var array<class-string<Service>, Service>
	 */
	private array $services = [];

	private bool $booted = false;

	public static function instance(): self {
		return self::$instance ??= new self();
	}

	private function __construct() {}

	/**
	 * Añade un servicio a la cola.
	 *
	 * @param class-string<Service> $class Clase del servicio.
	 */
	public function add( string $class ): self {
		$this->queue[] = $class;

		return $this;
	}

	/**
	 * Instancia los servicios y registra sus hooks (una sola vez).
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		foreach ( $this->queue as $class ) {
			$service = new $class();
			if ( $service instanceof Service ) {
				$service->register();
				$this->services[ $class ] = $service;
			}
		}
		$this->queue = [];
	}

	/**
	 * Devuelve un servicio arrancado.
	 *
	 * @template T of Service
	 * @param class-string<T> $class Clase del servicio.
	 * @return T|null
	 */
	public function get( string $class ): ?Service {
		return $this->services[ $class ] ?? null;
	}

	public static function path( string $relative = '' ): string {
		return CONSIS_CORE_DIR . '/' . ltrim( $relative, '/' );
	}

	public static function url( string $relative = '' ): string {
		return CONSIS_CORE_URL . ltrim( $relative, '/' );
	}
}
