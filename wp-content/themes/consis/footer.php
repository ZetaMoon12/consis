<?php
/**
 * Pie: footer de Elementor (consis_layout) y wp_footer.
 *
 * @package Consis\Theme
 */

declare(strict_types=1);

use Consis\Theme\Core\Layout;

defined( 'ABSPATH' ) || exit;
?>
</main>
<?php Layout::render( 'footer' ); ?>
<?php wp_footer(); ?>
</body>
</html>
