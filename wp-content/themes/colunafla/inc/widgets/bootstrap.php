<?php
/**
 * Widgets bootstrap.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require get_template_directory() . '/inc/widgets/class-cdf-championship-api.php';
require get_template_directory() . '/inc/widgets/class-cdf-brasileirao-table-widget.php';
require get_template_directory() . '/inc/widgets/class-cdf-flamengo-matches-widget.php';
require get_template_directory() . '/inc/widgets/class-cdf-brasileirao-scorers-widget.php';
require get_template_directory() . '/inc/widgets/class-cdf-widgets-rest.php';
require get_template_directory() . '/inc/widgets/class-cdf-widgets-ajax.php';

/**
 * Register custom widgets.
 */
function colunafla_register_custom_widgets() {
	register_widget( 'CDF_Brasileirao_Table_Widget' );
	register_widget( 'CDF_Flamengo_Matches_Widget' );
	register_widget( 'CDF_Brasileirao_Scorers_Widget' );
}
add_action( 'widgets_init', 'colunafla_register_custom_widgets' );
