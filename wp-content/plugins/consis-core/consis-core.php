<?php
/**
 * Plugin Name:       Consis Core
 * Plugin URI:        http://consis.local/
 * Description:       Funcionalidad del sitio Consis International: widgets de Elementor, tipos de contenido (layouts, casos, eventos, reportes) y ajustes de página (tema de color). Independiente del tema.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            Consis International
 * License:           Proprietary
 * Text Domain:       consis-core
 * Requires Plugins:  elementor
 *
 * @package Consis\Core
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

define( 'CONSIS_CORE_VERSION', '0.1.0' );
define( 'CONSIS_CORE_FILE', __FILE__ );
define( 'CONSIS_CORE_DIR', __DIR__ );
define( 'CONSIS_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/src/bootstrap.php';
