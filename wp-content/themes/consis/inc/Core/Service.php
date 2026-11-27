<?php
/**
 * Contrato común de los servicios del tema.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

namespace Consis\Theme\Core;

defined( 'ABSPATH' ) || exit;

interface Service {

	/**
	 * Engancha los hooks del servicio. No debe ejecutar lógica de negocio.
	 */
	public function register(): void;
}
