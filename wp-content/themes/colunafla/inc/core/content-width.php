<?php
/**
 * Content width.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Set the content width in pixels, based on the theme design and stylesheet.
 */
function colunafla_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'colunafla_content_width', 640 );
}
add_action( 'after_setup_theme', 'colunafla_content_width', 0 );
