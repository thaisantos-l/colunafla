<?php
/**
 * Championship API service.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides normalized Brasileirao data from a remote JSON endpoint.
 */
class CDF_Championship_API {
	const DEFAULT_ENDPOINT = 'https://colunadofla.com/?recalculate_championship_rankings=brasileirao';
	const FLAMENGO_TEAM_ID = 563746;
	const FALLBACK_FILE    = 'assets/data/brasileirao-fallback.json';
	const REMOTE_TIMEOUT   = 4;
	const FAIL_LOCK_TTL    = 10 * MINUTE_IN_SECONDS;

	/**
	 * Returns the configured endpoint.
	 *
	 * @param string $endpoint Endpoint override.
	 * @return string
	 */
	public static function get_endpoint( $endpoint = '' ) {
		$endpoint = is_string( $endpoint ) ? trim( $endpoint ) : '';

		if ( '' === $endpoint ) {
			$endpoint = self::DEFAULT_ENDPOINT;
		}

		$endpoint = esc_url_raw( $endpoint );

		if ( '' === $endpoint ) {
			$endpoint = self::DEFAULT_ENDPOINT;
		}

		return apply_filters( 'cdf_brasileirao_endpoint', $endpoint );
	}

	/**
	 * Returns normalized league table rows.
	 *
	 * @param string $endpoint Endpoint override.
	 * @param bool   $force_refresh Force remote refresh.
	 * @return array|WP_Error
	 */
	public static function get_table_rows( $endpoint = '', $force_refresh = false ) {
		$payload = self::get_payload( $endpoint, $force_refresh );

		if ( is_wp_error( $payload ) ) {
			return $payload;
		}

		if ( empty( $payload['tabela'] ) || ! is_array( $payload['tabela'] ) ) {
			return new WP_Error( 'cdf_missing_table', __( 'A classificacao nao foi encontrada no JSON.', 'colunafla' ) );
		}

		$rows = array();

		foreach ( $payload['tabela'] as $index => $row ) {
			$rows[] = self::normalize_table_row( $row, $index + 1 );
		}

		return $rows;
	}

	/**
	 * Returns Flamengo matches split into last and upcoming lists.
	 *
	 * @param string $endpoint Endpoint override.
	 * @param int    $past_limit Last games limit.
	 * @param int    $upcoming_limit Upcoming games limit.
	 * @return array|WP_Error
	 */
	public static function get_flamengo_matches( $endpoint = '', $past_limit = 5, $upcoming_limit = 5 ) {
		$payload = self::get_payload( $endpoint, false );

		if ( is_wp_error( $payload ) ) {
			return $payload;
		}

		if ( empty( $payload['lista_jogos_conferencia'] ) || ! is_array( $payload['lista_jogos_conferencia'] ) ) {
			return new WP_Error( 'cdf_missing_matches', __( 'A lista de jogos nao foi encontrada no JSON.', 'colunafla' ) );
		}

		$past_matches     = array();
		$upcoming_matches = array();
		$team_crests      = self::get_team_crests_map( $payload );

		foreach ( $payload['lista_jogos_conferencia'] as $match ) {
			$home_team = isset( $match['time_mandante'] ) && is_array( $match['time_mandante'] ) ? $match['time_mandante'] : array();
			$away_team = isset( $match['time_visitante'] ) && is_array( $match['time_visitante'] ) ? $match['time_visitante'] : array();

			$is_flamengo_home = self::is_flamengo_team( $home_team );
			$is_flamengo_away = self::is_flamengo_team( $away_team );

			if ( ! $is_flamengo_home && ! $is_flamengo_away ) {
				continue;
			}

			$normalized_match = self::normalize_match( $match, $is_flamengo_home, $team_crests );

			if ( $normalized_match['played'] ) {
				$past_matches[] = $normalized_match;
			} else {
				$upcoming_matches[] = $normalized_match;
			}
		}

		usort(
			$past_matches,
			function ( $left, $right ) {
				return (int) $right['timestamp'] - (int) $left['timestamp'];
			}
		);

		usort(
			$upcoming_matches,
			function ( $left, $right ) {
				return (int) $left['timestamp'] - (int) $right['timestamp'];
			}
		);

		return array(
			'past'     => array_slice( $past_matches, 0, max( 1, (int) $past_limit ) ),
			'upcoming' => array_slice( $upcoming_matches, 0, max( 1, (int) $upcoming_limit ) ),
		);
	}

	/**
	 * Returns scorers ranking list.
	 *
	 * @param string $endpoint Endpoint override.
	 * @param int    $limit Items limit.
	 * @return array|WP_Error
	 */
	public static function get_scorers( $endpoint = '', $limit = 10 ) {
		$payload = self::get_payload( $endpoint, false );

		if ( is_wp_error( $payload ) ) {
			return $payload;
		}

		$list = self::extract_scorers_list( $payload );

		if ( empty( $list ) || ! is_array( $list ) ) {
			return array();
		}

		$rows = array();

		foreach ( $list as $index => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$rows[] = self::normalize_scorer_row( $row, $index + 1 );
		}

		return array_slice( $rows, 0, max( 1, (int) $limit ) );
	}

	/**
	 * Fetches the remote payload with transient cache.
	 *
	 * @param string $endpoint Endpoint override.
	 * @param bool   $force_refresh Force remote refresh.
	 * @return array|WP_Error
	 */
	public static function get_payload( $endpoint = '', $force_refresh = false ) {
		$endpoint   = self::get_endpoint( $endpoint );
		$cache_key  = 'cdf_bras_' . md5( $endpoint );
		$backup_key = 'cdf_bras_bkp_' . md5( $endpoint );
		$fail_key   = 'cdf_bras_fail_' . md5( $endpoint );

		if ( ! $force_refresh ) {
			$cached_payload = get_transient( $cache_key );

			if ( is_array( $cached_payload ) ) {
				return $cached_payload;
			}

			// Circuit-breaker: if endpoint failed recently, skip remote call and serve fallback fast.
			if ( get_transient( $fail_key ) ) {
				$fallback_payload = self::get_backup_or_local_payload( $backup_key );

				if ( is_array( $fallback_payload ) ) {
					return $fallback_payload;
				}
			}
		}

		$endpoint_candidates = self::get_endpoint_candidates( $endpoint );
		$last_error          = null;

		foreach ( $endpoint_candidates as $endpoint_candidate ) {
			$response = wp_remote_get(
				$endpoint_candidate,
				array(
					'timeout'     => (int) apply_filters( 'cdf_brasileirao_remote_timeout', self::REMOTE_TIMEOUT ),
					'redirection' => 6,
					'user-agent'  => 'ColunaDoFlaTheme/' . wp_get_theme()->get( 'Version' ),
					'headers'     => array(
						'Accept' => 'application/json,text/plain,*/*',
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				$last_error = $response;
				continue;
			}

			$status  = (int) wp_remote_retrieve_response_code( $response );
			$payload = self::decode_payload( wp_remote_retrieve_body( $response ) );

			// Some proxies return non-200 with a valid body. If payload is valid, use it.
			if ( self::is_valid_payload( $payload ) ) {
				self::cache_payload( $cache_key, $backup_key, $payload );
				delete_transient( $fail_key );
				return $payload;
			}

			if ( $status >= 200 && $status < 300 && is_array( $payload ) ) {
				self::cache_payload( $cache_key, $backup_key, $payload );
				delete_transient( $fail_key );
				return $payload;
			}

			$last_error = new WP_Error(
				'cdf_bad_status',
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'A API retornou status HTTP %d.', 'colunafla' ),
					$status
				)
			);
		}

		set_transient(
			$fail_key,
			1,
			(int) apply_filters( 'cdf_brasileirao_fail_lock_ttl', self::FAIL_LOCK_TTL )
		);

		$fallback_payload = self::get_backup_or_local_payload( $backup_key );
		if ( is_array( $fallback_payload ) ) {
			self::cache_payload( $cache_key, $backup_key, $fallback_payload );
			return $fallback_payload;
		}

		if ( is_wp_error( $last_error ) ) {
			return $last_error;
		}

		return new WP_Error( 'cdf_invalid_json', __( 'Nao foi possivel converter o JSON da API.', 'colunafla' ) );
	}

	/**
	 * Returns backup transient payload or local fallback payload.
	 *
	 * @param string $backup_key Backup transient key.
	 * @return array|null
	 */
	protected static function get_backup_or_local_payload( $backup_key ) {
		$backup_payload = get_transient( $backup_key );
		if ( is_array( $backup_payload ) ) {
			return $backup_payload;
		}

		$local_fallback = self::get_local_fallback_payload();
		if ( is_array( $local_fallback ) ) {
			return $local_fallback;
		}

		return null;
	}

	/**
	 * Cache payload in short-term and backup transients.
	 *
	 * @param string $cache_key Main cache key.
	 * @param string $backup_key Backup cache key.
	 * @param array  $payload Payload data.
	 * @return void
	 */
	protected static function cache_payload( $cache_key, $backup_key, $payload ) {
		$cache_ttl = (int) apply_filters( 'cdf_brasileirao_cache_ttl', 15 * MINUTE_IN_SECONDS );
		$cache_ttl = max( 60, $cache_ttl );

		set_transient( $cache_key, $payload, $cache_ttl );
		set_transient( $backup_key, $payload, DAY_IN_SECONDS );
	}

	/**
	 * Decode JSON payload from string.
	 *
	 * @param string $raw_body Raw response body.
	 * @return array|null
	 */
	protected static function decode_payload( $raw_body ) {
		if ( ! is_string( $raw_body ) || '' === trim( $raw_body ) ) {
			return null;
		}

		$raw_body = ltrim( $raw_body, "\xEF\xBB\xBF" );
		$payload  = json_decode( $raw_body, true );

		if ( is_array( $payload ) ) {
			return $payload;
		}

		// Best-effort extraction for responses wrapping JSON in extra markup.
		if ( preg_match( '/(\{.*\})/s', $raw_body, $matches ) ) {
			$payload = json_decode( $matches[1], true );

			if ( is_array( $payload ) ) {
				return $payload;
			}
		}

		return null;
	}

	/**
	 * Validate payload shape.
	 *
	 * @param mixed $payload Payload candidate.
	 * @return bool
	 */
	protected static function is_valid_payload( $payload ) {
		return is_array( $payload ) && isset( $payload['tabela'] ) && is_array( $payload['tabela'] );
	}

	/**
	 * Build endpoint variations for better compatibility.
	 *
	 * @param string $endpoint Base endpoint.
	 * @return array
	 */
	protected static function get_endpoint_candidates( $endpoint ) {
		$candidates = array( $endpoint );
		$parts      = wp_parse_url( $endpoint );

		if ( empty( $parts['host'] ) || ! is_string( $parts['host'] ) ) {
			return $candidates;
		}

		$host = $parts['host'];

		if ( 0 === strpos( $host, 'www.' ) ) {
			$alt_host = substr( $host, 4 );
		} else {
			$alt_host = 'www.' . $host;
		}

		if ( '' !== $alt_host ) {
			$alt_endpoint = preg_replace( '#//' . preg_quote( $host, '#' ) . '#', '//' . $alt_host, $endpoint, 1 );

			if ( is_string( $alt_endpoint ) && '' !== $alt_endpoint ) {
				$candidates[] = $alt_endpoint;
			}
		}

		return array_values( array_unique( array_filter( $candidates ) ) );
	}

	/**
	 * Loads local fallback JSON when remote source is unavailable.
	 *
	 * @return array|null
	 */
	protected static function get_local_fallback_payload() {
		$fallback_file = trailingslashit( get_template_directory() ) . self::FALLBACK_FILE;

		if ( ! file_exists( $fallback_file ) || ! is_readable( $fallback_file ) ) {
			return null;
		}

		$raw_body = file_get_contents( $fallback_file );

		if ( false === $raw_body ) {
			return null;
		}

		$payload = self::decode_payload( $raw_body );

		return self::is_valid_payload( $payload ) ? $payload : null;
	}

	/**
	 * Normalize one table row.
	 *
	 * @param array $row Raw row.
	 * @param int   $position Position index.
	 * @return array
	 */
	protected static function normalize_table_row( $row, $position ) {
		$team_name = isset( $row['nome'] ) ? (string) $row['nome'] : '';

		return array(
			'position'       => (int) $position,
			'team_id'        => isset( $row['time_id'] ) ? (int) $row['time_id'] : 0,
			'name'           => $team_name,
			'crest'          => ! empty( $row['escudo'] ) ? esc_url_raw( $row['escudo'] ) : '',
			'points'         => isset( $row['p'] ) ? (int) $row['p'] : 0,
			'played'         => isset( $row['j'] ) ? (int) $row['j'] : 0,
			'wins'           => isset( $row['v'] ) ? (int) $row['v'] : 0,
			'draws'          => isset( $row['e'] ) ? (int) $row['e'] : 0,
			'losses'         => isset( $row['d'] ) ? (int) $row['d'] : 0,
			'goals_for'      => isset( $row['gp'] ) ? (int) $row['gp'] : 0,
			'goals_against'  => isset( $row['gc'] ) ? (int) $row['gc'] : 0,
			'goal_diff'      => isset( $row['sg'] ) ? (int) $row['sg'] : 0,
			'percentual'     => isset( $row['percentual'] ) ? (int) $row['percentual'] : 0,
			'recent_results' => self::normalize_recent_results( isset( $row['ultimos_jogos'] ) ? $row['ultimos_jogos'] : array() ),
			'is_flamengo'    => self::is_flamengo_name( $team_name ) || ( isset( $row['time_id'] ) && (int) $row['time_id'] === self::FLAMENGO_TEAM_ID ),
		);
	}

	/**
	 * Normalize one match row.
	 *
	 * @param array $match Raw match.
	 * @param bool  $is_flamengo_home Whether Flamengo is home team.
	 * @return array
	 */
	protected static function normalize_match( $match, $is_flamengo_home, $team_crests = array() ) {
		$date      = isset( $match['data_jogo'] ) ? (string) $match['data_jogo'] : '';
		$time      = isset( $match['horario_jogo'] ) ? (string) $match['horario_jogo'] : '';
		$score     = isset( $match['placar'] ) ? trim( (string) $match['placar'] ) : '-';
		$played    = self::is_played_match( $score );
		$home_team = isset( $match['time_mandante'] ) && is_array( $match['time_mandante'] ) ? $match['time_mandante'] : array();
		$away_team = isset( $match['time_visitante'] ) && is_array( $match['time_visitante'] ) ? $match['time_visitante'] : array();

		$opponent = $is_flamengo_home ? $away_team : $home_team;

		$flamengo_goals = null;
		$opponent_goals = null;
		$result         = '-';

		if ( $played ) {
			$score_pair = self::extract_score_pair( $score );

			if ( is_array( $score_pair ) ) {
				$flamengo_goals = $is_flamengo_home ? $score_pair[0] : $score_pair[1];
				$opponent_goals = $is_flamengo_home ? $score_pair[1] : $score_pair[0];

				if ( $flamengo_goals > $opponent_goals ) {
					$result = 'v';
				} elseif ( $flamengo_goals < $opponent_goals ) {
					$result = 'd';
				} else {
					$result = 'e';
				}
			}
		}

		$opponent_id = isset( $opponent['id'] ) ? (int) $opponent['id'] : 0;
		if ( ! $opponent_id && isset( $opponent['time_id'] ) ) {
			$opponent_id = (int) $opponent['time_id'];
		}

		$opponent_crest = '';
		if ( isset( $opponent['escudo'] ) ) {
			$opponent_crest = esc_url_raw( (string) $opponent['escudo'] );
		}

		if ( '' === $opponent_crest && $opponent_id && isset( $team_crests[ $opponent_id ] ) ) {
			$opponent_crest = esc_url_raw( $team_crests[ $opponent_id ] );
		}

		if ( '' === $opponent_crest ) {
			$opponent_crest = self::build_placeholder_crest( self::get_team_label( $opponent ) );
		}

		return array(
			'played'         => $played,
			'timestamp'      => self::parse_timestamp( $date, $time ),
			'date'           => $date,
			'time'           => $time,
			'round'          => isset( $match['rodada'] ) ? (string) $match['rodada'] : '-',
			'stadium'        => isset( $match['estadio'] ) ? (string) $match['estadio'] : '',
			'score'          => $score,
			'result'         => $result,
			'flamengo_goals' => $flamengo_goals,
			'opponent_goals' => $opponent_goals,
			'home_away'      => $is_flamengo_home ? 'home' : 'away',
			'opponent_name'  => isset( $opponent['nome'] ) ? (string) $opponent['nome'] : '',
			'opponent_crest' => $opponent_crest,
		);
	}

	/**
	 * Build team crest lookup map from payload.
	 *
	 * @param array $payload Payload array.
	 * @return array
	 */
	protected static function get_team_crests_map( $payload ) {
		$map = array();

		if ( empty( $payload['tabela'] ) || ! is_array( $payload['tabela'] ) ) {
			return $map;
		}

		foreach ( $payload['tabela'] as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$team_id = isset( $row['time_id'] ) ? (int) $row['time_id'] : 0;
			$crest   = isset( $row['escudo'] ) ? (string) $row['escudo'] : '';

			if ( $team_id && '' !== $crest ) {
				$map[ $team_id ] = $crest;
			}
		}

		return $map;
	}

	/**
	 * Build a short label for a team (sigla or name).
	 *
	 * @param array $team Team array.
	 * @return string
	 */
	protected static function get_team_label( $team ) {
		if ( ! is_array( $team ) ) {
			return '';
		}

		$sigla = isset( $team['sigla'] ) ? trim( (string) $team['sigla'] ) : '';
		if ( '' !== $sigla ) {
			return $sigla;
		}

		$name = isset( $team['nome'] ) ? trim( (string) $team['nome'] ) : '';
		if ( '' === $name ) {
			return '';
		}

		$words = preg_split( '/\s+/', $name );
		$abbr  = '';

		foreach ( $words as $word ) {
			if ( '' === $word ) {
				continue;
			}
			$abbr .= self::str_to_upper( self::safe_substr( $word, 0, 1 ) );
			if ( strlen( $abbr ) >= 3 ) {
				break;
			}
		}

		if ( '' === $abbr ) {
			$abbr = self::str_to_upper( self::safe_substr( $name, 0, 3 ) );
		}

		return $abbr;
	}

	/**
	 * Build a data URI placeholder crest.
	 *
	 * @param string $label Label to display.
	 * @return string
	 */
	protected static function build_placeholder_crest( $label ) {
		$label = trim( (string) $label );
		if ( '' === $label ) {
			$label = '?';
		}

		$label = self::str_to_upper( $label );

		$svg = sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 28 28" role="img" aria-label="%1$s"><rect width="28" height="28" rx="6" fill="#0f172a"/><text x="14" y="18" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" font-weight="700" fill="#ffffff">%2$s</text></svg>',
			esc_attr( $label ),
			esc_html( $label )
		);

		return 'data:image/svg+xml;utf8,' . rawurlencode( $svg );
	}

	/**
	 * Uppercase helper with mbstring fallback.
	 *
	 * @param string $text Input text.
	 * @return string
	 */
	protected static function str_to_upper( $text ) {
		if ( function_exists( 'mb_strtoupper' ) ) {
			return mb_strtoupper( $text, 'UTF-8' );
		}

		return strtoupper( $text );
	}

	/**
	 * Safe substring helper.
	 *
	 * @param string $text Input text.
	 * @param int    $start Start index.
	 * @param int    $length Length.
	 * @return string
	 */
	protected static function safe_substr( $text, $start, $length ) {
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, $start, $length, 'UTF-8' );
		}

		return substr( $text, $start, $length );
	}

	/**
	 * Normalize recent results list.
	 *
	 * @param array $results Raw form results.
	 * @return array
	 */
	protected static function normalize_recent_results( $results ) {
		if ( ! is_array( $results ) ) {
			return array();
		}

		$normalized = array();

		foreach ( $results as $result ) {
			$result = self::str_to_lower( trim( (string) $result ) );

			if ( ! in_array( $result, array( 'v', 'e', 'd' ), true ) ) {
				continue;
			}

			$normalized[] = $result;
		}

		return $normalized;
	}

	/**
	 * Extract scorers list from payload with multiple key candidates.
	 *
	 * @param array $payload Payload array.
	 * @return array|null
	 */
	protected static function extract_scorers_list( $payload ) {
		if ( ! is_array( $payload ) ) {
			return null;
		}

		$candidates = array(
			'artilharia',
			'artilheiros',
			'ranking_artilharia',
			'ranking_artilheiros',
			'lista_artilharia',
			'goleadores',
			'scorers',
			'top_scorers',
		);

		foreach ( $candidates as $key ) {
			if ( ! isset( $payload[ $key ] ) ) {
				continue;
			}

			$list = self::extract_list_from_value( $payload[ $key ] );
			if ( $list ) {
				return $list;
			}
		}

		foreach ( $payload as $key => $value ) {
			if ( ! is_string( $key ) || false === stripos( $key, 'artil' ) ) {
				continue;
			}

			$list = self::extract_list_from_value( $value );
			if ( $list ) {
				return $list;
			}
		}

		return null;
	}

	/**
	 * Attempt to resolve a list of rows from a mixed value.
	 *
	 * @param mixed $value Candidate value.
	 * @return array|null
	 */
	protected static function extract_list_from_value( $value ) {
		if ( self::is_list_of_arrays( $value ) ) {
			return $value;
		}

		if ( ! is_array( $value ) ) {
			return null;
		}

		foreach ( array( 'lista', 'ranking', 'dados', 'itens', 'items', 'players' ) as $key ) {
			if ( isset( $value[ $key ] ) && self::is_list_of_arrays( $value[ $key ] ) ) {
				return $value[ $key ];
			}
		}

		return null;
	}

	/**
	 * Check if value is a list of arrays.
	 *
	 * @param mixed $value Value to inspect.
	 * @return bool
	 */
	protected static function is_list_of_arrays( $value ) {
		if ( ! is_array( $value ) ) {
			return false;
		}

		$values = array_values( $value );

		if ( $values !== $value || empty( $values ) ) {
			return false;
		}

		return is_array( $values[0] );
	}

	/**
	 * Normalize one scorer row.
	 *
	 * @param array $row Raw row.
	 * @param int   $position Position index.
	 * @return array
	 */
	protected static function normalize_scorer_row( $row, $position ) {
		$team = array();

		if ( isset( $row['time'] ) && is_array( $row['time'] ) ) {
			$team = $row['time'];
		} elseif ( isset( $row['clube'] ) && is_array( $row['clube'] ) ) {
			$team = $row['clube'];
		}

		$name = self::get_first_non_empty(
			$row,
			array( 'nome', 'jogador', 'atleta', 'player_name', 'name' )
		);

		$team_name = self::get_first_non_empty(
			$row,
			array( 'time', 'equipe', 'clube', 'team', 'time_nome', 'nome_time' )
		);

		if ( '' === $team_name && ! empty( $team ) ) {
			$team_name = self::get_first_non_empty(
				$team,
				array( 'nome', 'name' )
			);
		}

		$team_id = self::get_first_numeric(
			$row,
			array( 'time_id', 'id_time', 'team_id', 'clube_id' )
		);

		if ( ! $team_id && ! empty( $team ) ) {
			$team_id = self::get_first_numeric( $team, array( 'id', 'time_id', 'team_id' ) );
		}

		$crest = self::get_first_non_empty(
			$row,
			array( 'escudo', 'escudo_time', 'team_crest', 'brasao', 'emblema' )
		);

		if ( '' === $crest && ! empty( $team ) ) {
			$crest = self::get_first_non_empty( $team, array( 'escudo', 'brasao', 'emblema' ) );
		}

		$goals = self::get_first_numeric(
			$row,
			array( 'gols', 'gol', 'goals', 'g', 'total_gols' )
		);

		$matches = self::get_first_numeric(
			$row,
			array( 'jogos', 'partidas', 'j', 'pj', 'games', 'played', 'jogos_disputados' )
		);

		return array(
			'position'    => (int) $position,
			'name'        => (string) $name,
			'team_name'   => (string) $team_name,
			'team_id'     => (int) $team_id,
			'crest'       => $crest ? esc_url_raw( $crest ) : '',
			'goals'       => (int) $goals,
			'matches'     => (int) $matches,
			'is_flamengo' => self::is_flamengo_name( $team_name ) || ( (int) $team_id === self::FLAMENGO_TEAM_ID ),
		);
	}

	/**
	 * Get first non-empty field from row.
	 *
	 * @param array $row Row array.
	 * @param array $keys Keys to search.
	 * @return string
	 */
	protected static function get_first_non_empty( $row, $keys ) {
		if ( ! is_array( $row ) ) {
			return '';
		}

		foreach ( $keys as $key ) {
			if ( ! isset( $row[ $key ] ) ) {
				continue;
			}

			$value = is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';

			if ( '' !== trim( $value ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Get first numeric field from row.
	 *
	 * @param array $row Row array.
	 * @param array $keys Keys to search.
	 * @return int
	 */
	protected static function get_first_numeric( $row, $keys ) {
		if ( ! is_array( $row ) ) {
			return 0;
		}

		foreach ( $keys as $key ) {
			if ( ! isset( $row[ $key ] ) ) {
				continue;
			}

			$value = $row[ $key ];

			if ( is_numeric( $value ) ) {
				return absint( $value );
			}
		}

		return 0;
	}

	/**
	 * Detects whether a team structure represents Flamengo.
	 *
	 * @param array $team Team structure.
	 * @return bool
	 */
	protected static function is_flamengo_team( $team ) {
		$team_id = isset( $team['id'] ) ? (int) $team['id'] : 0;
		$name    = isset( $team['nome'] ) ? (string) $team['nome'] : '';

		return self::FLAMENGO_TEAM_ID === $team_id || self::is_flamengo_name( $name );
	}

	/**
	 * Detect if team name belongs to Flamengo.
	 *
	 * @param string $name Team name.
	 * @return bool
	 */
	public static function is_flamengo_name( $name ) {
		$name = self::str_to_lower( trim( (string) $name ) );
		return false !== strpos( $name, 'flamengo' );
	}

	/**
	 * Detect played match by score format.
	 *
	 * @param string $score Score format.
	 * @return bool
	 */
	protected static function is_played_match( $score ) {
		if ( '' === $score || '-' === $score ) {
			return false;
		}

		return (bool) preg_match( '/^\d+\s*x\s*\d+$/i', $score );
	}

	/**
	 * Extract score pair from "NxM" score.
	 *
	 * @param string $score Score string.
	 * @return array|null
	 */
	protected static function extract_score_pair( $score ) {
		if ( ! preg_match( '/^(\d+)\s*x\s*(\d+)$/i', $score, $matches ) ) {
			return null;
		}

		return array(
			(int) $matches[1],
			(int) $matches[2],
		);
	}

	/**
	 * Parse timestamp from date/time strings.
	 *
	 * @param string $date Match date.
	 * @param string $time Match time.
	 * @return int
	 */
	protected static function parse_timestamp( $date, $time ) {
		$date = trim( (string) $date );
		$time = trim( (string) $time );

		if ( '' === $date ) {
			return 0;
		}

		if ( '' === $time || '00:00:00' === $time ) {
			$time = '12:00:00';
		}

		$timezone_string = (string) get_option( 'timezone_string' );

		if ( '' === $timezone_string ) {
			$timezone_string = 'UTC';
		}

		try {
			$timezone = new DateTimeZone( $timezone_string );
		} catch ( Exception $exception ) {
			$timezone = new DateTimeZone( 'UTC' );
		}

		$datetime = DateTime::createFromFormat( 'd/m/Y H:i:s', $date . ' ' . $time, $timezone );

		if ( ! $datetime ) {
			return 0;
		}

		return (int) $datetime->getTimestamp();
	}

	/**
	 * Lowercase helper with mbstring fallback.
	 *
	 * @param string $text Input text.
	 * @return string
	 */
	protected static function str_to_lower( $text ) {
		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $text, 'UTF-8' );
		}

		return strtolower( $text );
	}
}
