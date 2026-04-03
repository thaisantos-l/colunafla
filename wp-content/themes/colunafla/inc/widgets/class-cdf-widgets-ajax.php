<?php
/**
 * Widgets AJAX endpoints fallback.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers AJAX handlers as fallback when REST is unavailable.
 */
class CDF_Widgets_AJAX {
	/**
	 * Hook class.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_cdf_widget_table', array( __CLASS__, 'table' ) );
		add_action( 'wp_ajax_nopriv_cdf_widget_table', array( __CLASS__, 'table' ) );
		add_action( 'wp_ajax_cdf_widget_matches', array( __CLASS__, 'matches' ) );
		add_action( 'wp_ajax_nopriv_cdf_widget_matches', array( __CLASS__, 'matches' ) );
		add_action( 'wp_ajax_cdf_widget_scorers', array( __CLASS__, 'scorers' ) );
		add_action( 'wp_ajax_nopriv_cdf_widget_scorers', array( __CLASS__, 'scorers' ) );
	}

	/**
	 * Table handler.
	 *
	 * @return void
	 */
	public static function table() {
		$endpoint    = isset( $_GET['endpoint'] ) ? esc_url_raw( wp_unslash( (string) $_GET['endpoint'] ) ) : '';
		$max_teams   = isset( $_GET['max_teams'] ) ? max( 1, absint( $_GET['max_teams'] ) ) : 24;
		$show_crests = isset( $_GET['show_crests'] ) ? absint( $_GET['show_crests'] ) > 0 : true;

		$cache_instance = array(
			'endpoint'    => $endpoint,
			'max_teams'   => $max_teams,
			'show_crests' => $show_crests ? 1 : 0,
		);
		$cache_key      = CDF_Brasileirao_Table_Widget::get_markup_cache_key( $cache_instance );
		$cached_markup  = get_transient( $cache_key );

		if ( is_string( $cached_markup ) && '' !== $cached_markup ) {
			wp_send_json_success(
				array(
					'html'   => $cached_markup,
					'cached' => true,
				)
			);
		}

		$rows = CDF_Championship_API::get_table_rows( $endpoint );

		if ( is_wp_error( $rows ) ) {
			wp_send_json_error(
				array(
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

		wp_send_json_success(
			array(
				'html'   => $markup,
				'cached' => false,
			)
		);
	}

	/**
	 * Matches handler.
	 *
	 * @return void
	 */
	public static function matches() {
		$endpoint = isset( $_GET['endpoint'] ) ? esc_url_raw( wp_unslash( (string) $_GET['endpoint'] ) ) : '';
		$limit    = isset( $_GET['limit'] ) ? max( 1, absint( $_GET['limit'] ) ) : 5;

		$cache_instance = array(
			'endpoint' => $endpoint,
			'limit'    => $limit,
		);
		$cache_key      = CDF_Flamengo_Matches_Widget::get_markup_cache_key( $cache_instance );
		$cached_markup  = get_transient( $cache_key );

		if ( is_string( $cached_markup ) && '' !== $cached_markup ) {
			wp_send_json_success(
				array(
					'html'   => $cached_markup,
					'cached' => true,
				)
			);
		}

		$matches = CDF_Championship_API::get_flamengo_matches( $endpoint, $limit, $limit );

		if ( is_wp_error( $matches ) ) {
			wp_send_json_error(
				array(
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

		wp_send_json_success(
			array(
				'html'   => $markup,
				'cached' => false,
			)
		);
	}

	/**
	 * Scorers handler.
	 *
	 * @return void
	 */
	public static function scorers() {
		$endpoint    = isset( $_GET['endpoint'] ) ? esc_url_raw( wp_unslash( (string) $_GET['endpoint'] ) ) : '';
		$limit       = isset( $_GET['limit'] ) ? max( 1, absint( $_GET['limit'] ) ) : 10;
		$show_crests = isset( $_GET['show_crests'] ) ? absint( $_GET['show_crests'] ) > 0 : true;

		$cache_instance = array(
			'endpoint'    => $endpoint,
			'limit'       => $limit,
			'show_crests' => $show_crests ? 1 : 0,
		);
		$cache_key      = CDF_Brasileirao_Scorers_Widget::get_markup_cache_key( $cache_instance );
		$cached_markup  = get_transient( $cache_key );

		if ( is_string( $cached_markup ) && '' !== $cached_markup ) {
			wp_send_json_success(
				array(
					'html'   => $cached_markup,
					'cached' => true,
				)
			);
		}

		$scorers = CDF_Championship_API::get_scorers( $endpoint, $limit );

		if ( is_wp_error( $scorers ) ) {
			$markup = CDF_Brasileirao_Scorers_Widget::render_empty_state(
				__( 'Nao foi possivel carregar a artilharia neste momento.', 'colunafla' )
			);

			wp_send_json_success(
				array(
					'html'   => $markup,
					'cached' => false,
				)
			);
		}

		$markup = CDF_Brasileirao_Scorers_Widget::render_scorers_markup( $scorers, $show_crests );

		set_transient(
			$cache_key,
			$markup,
			(int) apply_filters( 'cdf_widget_markup_cache_ttl', CDF_Brasileirao_Scorers_Widget::MARKUP_CACHE_TTL )
		);

		wp_send_json_success(
			array(
				'html'   => $markup,
				'cached' => false,
			)
		);
	}
}

CDF_Widgets_AJAX::init();
