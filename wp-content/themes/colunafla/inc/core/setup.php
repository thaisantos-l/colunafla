<?php
/**
 * Theme setup.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 */
function colunafla_setup() {
	load_theme_textdomain( 'colunafla', get_template_directory() . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );

	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary', 'colunafla' ),
		)
	);

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	add_theme_support(
		'custom-background',
		apply_filters(
			'colunafla_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	add_theme_support( 'customize-selective-refresh-widgets' );

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action( 'after_setup_theme', 'colunafla_setup' );

/**
 * Force classic widgets UI (disable Gutenberg widgets editor).
 *
 * @param bool $use_widgets_block_editor Current decision.
 * @return bool
 */
function colunafla_disable_widgets_block_editor( $use_widgets_block_editor ) {
	unset( $use_widgets_block_editor );

	return false;
}
add_filter( 'use_widgets_block_editor', 'colunafla_disable_widgets_block_editor', PHP_INT_MAX );
add_filter( 'gutenberg_use_widgets_block_editor', 'colunafla_disable_widgets_block_editor', PHP_INT_MAX );

/**
 * Remove block widgets support added by core.
 *
 * @return void
 */
function colunafla_remove_widgets_block_editor_support() {
	remove_theme_support( 'widgets-block-editor' );
}
add_action( 'after_setup_theme', 'colunafla_remove_widgets_block_editor_support', 100 );
