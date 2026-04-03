<?php
/**
 * Sidebar and widget-area registrations.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default sidebar for legacy widgetized pages.
 */
const CDF_WIDGETIZED_LEGACY_SIDEBAR_ID = 'cdf-page-widget-area';

/**
 * Build widgetized sidebar ID for a specific page.
 *
 * @param int $post_id Page ID.
 * @return string
 */
function colunafla_get_widgetized_sidebar_id_by_post( $post_id ) {
	return 'cdf-page-widget-area-page-' . absint( $post_id );
}

/**
 * Resolve widgetized sidebar ID for current page context.
 *
 * @param int $post_id Optional page ID.
 * @return string
 */
function colunafla_get_widgetized_sidebar_id( $post_id = 0 ) {
	$post_id = absint( $post_id );

	if ( ! $post_id ) {
		$post_id = (int) get_queried_object_id();
	}

	if ( ! $post_id ) {
		return CDF_WIDGETIZED_LEGACY_SIDEBAR_ID;
	}

	$sidebar_id = colunafla_get_widgetized_sidebar_id_by_post( $post_id );

	if ( is_registered_sidebar( $sidebar_id ) ) {
		return $sidebar_id;
	}

	return CDF_WIDGETIZED_LEGACY_SIDEBAR_ID;
}

/**
 * Get all pages that use the widgetized template.
 *
 * @return int[]
 */
function colunafla_get_widgetized_page_ids() {
	$ids = get_posts(
		array(
			'post_type'              => 'page',
			'post_status'            => array( 'publish', 'private', 'draft', 'pending', 'future' ),
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'meta_query'             => array(
				array(
					'key'     => '_wp_page_template',
					'value'   => array(
						'page-templates/template-widgetized.php',
						'template-widgetized.php',
					),
					'compare' => 'IN',
				),
			),
		)
	);

	return array_map( 'absint', $ids );
}

/**
 * Register widget areas.
 *
 * @return void
 */
function colunafla_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'colunafla' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'colunafla' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Pagina Widgetizada - Widgets (Legado)', 'colunafla' ),
			'id'            => CDF_WIDGETIZED_LEGACY_SIDEBAR_ID,
			'description'   => esc_html__( 'Area global para widgets do template de pagina widgetizada.', 'colunafla' ),
			'before_widget' => '<section id="%1$s" class="cdf-widget-block widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="cdf-widget-block__title">',
			'after_title'   => '</h2>',
		)
	);

	foreach ( colunafla_get_widgetized_page_ids() as $page_id ) {
		$sidebar_id = colunafla_get_widgetized_sidebar_id_by_post( $page_id );
		$page_title = get_the_title( $page_id );
		$page_title = $page_title ? wp_strip_all_tags( $page_title ) : (string) $page_id;

		register_sidebar(
			array(
				'name'          => sprintf(
					/* translators: %s: Page title. */
					esc_html__( 'Pagina Widgetizada: %s', 'colunafla' ),
					$page_title
				),
				'id'            => $sidebar_id,
				'description'   => sprintf(
					/* translators: %d: Page ID. */
					esc_html__( 'Widgets exclusivos da pagina widgetizada (ID %d).', 'colunafla' ),
					$page_id
				),
				'before_widget' => '<section id="%1$s" class="cdf-widget-block widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="cdf-widget-block__title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'colunafla_widgets_init' );
