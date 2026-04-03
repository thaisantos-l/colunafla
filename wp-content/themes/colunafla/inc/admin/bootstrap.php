<?php
/**
 * Admin bootstrap.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require get_template_directory() . '/inc/admin/class-cdf-widgetized-page-admin.php';

CDF_Widgetized_Page_Admin::init();
