<?php
/**
 * Asset loading.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue theme scripts and styles.
 */
function colunafla_scripts() {
	$main_css_path   = get_stylesheet_directory() . '/style.css';
	$main_css_ver    = file_exists( $main_css_path ) ? (string) filemtime( $main_css_path ) : _S_VERSION;
	$nav_js_rel      = '/js/navigation.js';
	$nav_js_path     = get_template_directory() . $nav_js_rel;
	$nav_js_ver      = file_exists( $nav_js_path ) ? (string) filemtime( $nav_js_path ) : _S_VERSION;
	$widgets_css_rel  = '/assets/css/cdf-widgets.css';
	$widgets_js_rel   = '/assets/js/cdf-widgets-async.js';
	$widgets_css_path = get_template_directory() . $widgets_css_rel;
	$widgets_js_path  = get_template_directory() . $widgets_js_rel;
	$widgets_css_ver  = file_exists( $widgets_css_path ) ? (string) filemtime( $widgets_css_path ) : _S_VERSION;
	$widgets_js_ver   = file_exists( $widgets_js_path ) ? (string) filemtime( $widgets_js_path ) : _S_VERSION;

	wp_enqueue_style( 'colunafla-style', get_stylesheet_uri(), array(), $main_css_ver );
	wp_style_add_data( 'colunafla-style', 'rtl', 'replace' );

	wp_enqueue_style(
		'colunafla-widgets-style',
		get_template_directory_uri() . $widgets_css_rel,
		array( 'colunafla-style' ),
		$widgets_css_ver
	);

	wp_enqueue_script(
		'colunafla-navigation',
		get_template_directory_uri() . $nav_js_rel,
		array(),
		$nav_js_ver,
		true
	);
	wp_enqueue_script(
		'colunafla-widgets-async',
		get_template_directory_uri() . $widgets_js_rel,
		array(),
		$widgets_js_ver,
		true
	);
	wp_localize_script(
		'colunafla-widgets-async',
		'CDFWidgetsConfig',
		array(
			'tableEndpoint'   => esc_url_raw( rest_url( 'cdf/v1/table' ) ),
			'matchesEndpoint' => esc_url_raw( rest_url( 'cdf/v1/matches' ) ),
			'scorersEndpoint' => esc_url_raw( rest_url( 'cdf/v1/scorers' ) ),
			'ajaxUrl'         => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
			'siteBase'        => esc_url_raw( home_url( '/' ) ),
			'timeout'         => (int) apply_filters( 'cdf_widget_async_timeout', 8000 ),
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'colunafla_scripts' );
