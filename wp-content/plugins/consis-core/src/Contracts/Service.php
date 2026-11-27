<?php
/**
 * Contrato común de los servicios del plugin.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Contracts;

defined( 'ABSPATH' ) || exit;

interface Service {

	/**
	 * Engancha los hooks del servicio. No debe ejecutar lógica al llamarse.
	 */
	public function register(): void;
}
