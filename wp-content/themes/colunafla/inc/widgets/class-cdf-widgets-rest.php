<?php
/**
 * Widgets REST endpoints.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers REST routes used by async widgets.
 */
class CDF_Widgets_REST {
	/**
	 * Hook class.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			'cdf/v1',
			'/table',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_table_markup' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'endpoint'    => array(
						'sanitize_callback' => 'esc_url_raw',
					),
					'max_teams'   => array(
						'sanitize_callback' => 'absint',
						'default'           => 24,
					),
					'show_crests' => array(
						'sanitize_callback' => 'absint',
						'default'           => 1,
					),
				),
			)
		);

		register_rest_route(
			'cdf/v1',
			'/matches',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_matches_markup' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'endpoint' => array(
						'sanitize_callback' => 'esc_url_raw',
					),
					'limit'    => array(
						'sanitize_callback' => 'absint',
						'default'           => 5,
					),
				),
			)
		);

		register_rest_route(
			'cdf/v1',
			'/scorers',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_scorers_markup' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'endpoint'    => array(
						'sanitize_callback' => 'esc_url_raw',
					),
					'limit'       => array(
						'sanitize_callback' => 'absint',
						'default'           => 10,
					),
					'show_crests' => array(
						'sanitize_callback' => 'absint',
						'default'           => 1,
					),
				),
			)
		);
	}

	/**
	 * Table markup endpoint.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function get_table_markup( WP_REST_Request $request ) {
		$endpoint    = (string) $request->get_param( 'endpoint' );
		$max_teams   = max( 1, (int) $request->get_param( 'max_teams' ) );
		$show_crests = (int) $request->get_param( 'show_crests' ) > 0;

		$cache_instance = array(
			'endpoint'    => $endpoint,
			'max_teams'   => $max_teams,
			'show_crests' => $show_crests ? 1 : 0,
		);
		$cache_key      = CDF_Brasileirao_Table_Widget::get_markup_cache_key( $cache_instance );
		$cached_markup  = get_transient( $cache_key );

		if ( is_string( $cached_markup ) && '' !== $cached_markup ) {
			return rest_ensure_response(
				array(
					'success' => true,
					'html'    => $cached_markup,
					'cached'  => true,
				)
			);
		}

		$rows = CDF_Championship_API::get_table_rows( $endpoint );

		if ( is_wp_error( $rows ) ) {
			return rest_ensure_response(
				array(
					'success' => false,
					'message' => __( 'Nao foi possivel carregar a tabela neste momento.', 'colunafla' ),
				)
			);
		}

		$markup = CDF_Brasileirao_Table_Widget::render_table_markup( array_slice( $rows, 0, $max_teams ), $show_crests );

		set_transient(
			$cache_key,
			$markup,
			(int) apply_filters( 'cdf_widget_markup_cache_ttl', CDF_Brasileirao_Table_Widget::MARKUP_CACHE_TTL )
		);

		return rest_ensure_response(
			array(
				'success' => true,
				'html'    => $markup,
				'cached'  => false,
			)
		);
	}

	/**
	 * Matches markup endpoint.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function get_matches_markup( WP_REST_Request $request ) {
		$endpoint = (string) $request->get_param( 'endpoint' );
		$limit    = max( 1, (int) $request->get_param( 'limit' ) );

		$cache_instance = array(
			'endpoint' => $endpoint,
			'limit'    => $limit,
		);
		$cache_key      = CDF_Flamengo_Matches_Widget::get_markup_cache_key( $cache_instance );
		$cached_markup  = get_transient( $cache_key );

		if ( is_string( $cached_markup ) && '' !== $cached_markup ) {
			return rest_ensure_response(
				array(
					'success' => true,
					'html'    => $cached_markup,
					'cached'  => true,
				)
			);
		}

		$matches = CDF_Championship_API::get_flamengo_matches( $endpoint, $limit, $limit );

		if ( is_wp_error( $matches ) ) {
			return rest_ensure_response(
				array(
					'success' => false,
					'message' => __( 'Nao foi possivel carregar os jogos neste momento.', 'colunafla' ),
				)
			);
		}

		$markup = CDF_Flamengo_Matches_Widget::render_matches_markup( $matches );

		set_transient(
			$cache_key,
			$markup,
			(int) apply_filters( 'cdf_widget_markup_cache_ttl', CDF_Flamengo_Matches_Widget::MARKUP_CACHE_TTL )
		);

		return rest_ensure_response(
			array(
				'success' => true,
				'html'    => $markup,
				'cached'  => false,
			)
		);
	}

	/**
	 * Scorers markup endpoint.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function get_scorers_markup( WP_REST_Request $request ) {
		$endpoint    = (string) $request->get_param( 'endpoint' );
		$limit       = max( 1, (int) $request->get_param( 'limit' ) );
		$show_crests = (int) $request->get_param( 'show_crests' ) > 0;

		$cache_instance = array(
			'endpoint'    => $endpoint,
			'limit'       => $limit,
			'show_crests' => $show_crests ? 1 : 0,
		);
		$cache_key      = CDF_Brasileirao_Scorers_Widget::get_markup_cache_key( $cache_instance );
		$cached_markup  = get_transient( $cache_key );

		if ( is_string( $cached_markup ) && '' !== $cached_markup ) {
			return rest_ensure_response(
				array(
					'success' => true,
					'html'    => $cached_markup,
					'cached'  => true,
				)
			);
		}

		$scorers = CDF_Championship_API::get_scorers( $endpoint, $limit );

		if ( is_wp_error( $scorers ) ) {
			$markup = CDF_Brasileirao_Scorers_Widget::render_empty_state(
				__( 'Nao foi possivel carregar a artilharia neste momento.', 'colunafla' )
			);

			return rest_ensure_response(
				array(
					'success' => true,
					'html'    => $markup,
					'cached'  => false,
				)
			);
		}

		$markup = CDF_Brasileirao_Scorers_Widget::render_scorers_markup( $scorers, $show_crests );

		set_transient(
			$cache_key,
			$markup,
			(int) apply_filters( 'cdf_widget_markup_cache_ttl', CDF_Brasileirao_Scorers_Widget::MARKUP_CACHE_TTL )
		);

		return rest_ensure_response(
			array(
				'success' => true,
				'html'    => $markup,
				'cached'  => false,
			)
		);
	}
}

CDF_Widgets_REST::init();
