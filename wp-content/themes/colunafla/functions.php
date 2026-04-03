<?php
/**
 * Theme bootstrap file.
 *
 * @package colunafla
 */

if ( ! defined( '_S_VERSION' ) ) {
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Core theme modules.
 */
require get_template_directory() . '/inc/core/setup.php';
require get_template_directory() . '/inc/core/content-width.php';
require get_template_directory() . '/inc/core/sidebars.php';
require get_template_directory() . '/inc/core/assets.php';
require get_template_directory() . '/inc/admin/bootstrap.php';


/**
 * Custom widgets modules.
 */
require get_template_directory() . '/inc/widgets/bootstrap.php';

/**
 * Existing Underscores modules.
 */
require get_template_directory() . '/inc/custom-header.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/template-functions.php';
require get_template_directory() . '/inc/customizer.php';

if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/jetpack.php';
}
