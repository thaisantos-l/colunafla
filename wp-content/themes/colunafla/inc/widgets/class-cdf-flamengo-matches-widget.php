<?php
/**
 * Flamengo matches widget.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widget that renders upcoming and recent Flamengo games.
 */
class CDF_Flamengo_Matches_Widget extends WP_Widget {
	const MARKUP_CACHE_TTL = 10 * MINUTE_IN_SECONDS;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'cdf_flamengo_matches_widget',
			esc_html__( 'Coluna do Fla - Ultimos e Proximos Jogos', 'colunafla' ),
			array(
				'description'                 => esc_html__( 'Lista os ultimos e proximos jogos do Flamengo com base na API do Brasileirao.', 'colunafla' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args Widget args.
	 * @param array $instance Widget instance.
	 */
	public function widget( $args, $instance ) {
		$title    = isset( $instance['title'] ) ? $instance['title'] : esc_html__( 'Jogos do Flamengo', 'colunafla' );
		$endpoint = isset( $instance['endpoint'] ) ? $instance['endpoint'] : '';
		$limit    = isset( $instance['limit'] ) ? (int) $instance['limit'] : 5;

		if ( $limit <= 0 ) {
			$limit = 5;
		}

		$widget_state = array(
			'endpoint' => $endpoint,
			'limit'    => $limit,
		);

		$cache_key     = self::get_markup_cache_key( $widget_state );
		$cached_markup = ! is_customize_preview() ? get_transient( $cache_key ) : '';
		$needs_fetch   = empty( $cached_markup );

		echo $args['before_widget'];

		if ( ! empty( $title ) ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
		}

		echo '<div class="cdf-br-widget cdf-br-widget--matches">';

		if ( is_customize_preview() ) {
			$matches = CDF_Championship_API::get_flamengo_matches( $endpoint, $limit, $limit );

			if ( is_wp_error( $matches ) ) {
				echo '<p class="cdf-br-widget__error">' . esc_html__( 'Nao foi possivel carregar os jogos neste momento.', 'colunafla' ) . '</p>';
			} else {
				echo self::render_matches_markup( $matches );
			}
		} else {
			echo '<div class="cdf-br-widget__dynamic ' . ( $needs_fetch ? 'is-loading' : '' ) . '"';
			echo ' data-cdf-widget="matches"';
			echo ' data-cdf-fetch="' . ( $needs_fetch ? '1' : '0' ) . '"';
			echo ' data-endpoint="' . esc_attr( $endpoint ) . '"';
			echo ' data-limit="' . (int) $limit . '"';
			echo '>';

			if ( ! empty( $cached_markup ) ) {
				echo $cached_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				echo self::render_loading_placeholder();
			}

			echo '</div>';
		}

		echo '</div>';
		echo $args['after_widget'];
	}

	/**
	 * Widget admin form.
	 *
	 * @param array $instance Widget instance.
	 */
	public function form( $instance ) {
		$title    = isset( $instance['title'] ) ? $instance['title'] : esc_html__( 'Jogos do Flamengo', 'colunafla' );
		$endpoint = isset( $instance['endpoint'] ) ? $instance['endpoint'] : CDF_Championship_API::DEFAULT_ENDPOINT;
		$limit    = isset( $instance['limit'] ) ? (int) $instance['limit'] : 5;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Titulo:', 'colunafla' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'endpoint' ) ); ?>"><?php esc_html_e( 'URL do JSON:', 'colunafla' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'endpoint' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'endpoint' ) ); ?>" type="url" value="<?php echo esc_attr( $endpoint ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"><?php esc_html_e( 'Itens por bloco:', 'colunafla' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" type="number" min="1" max="10" step="1" value="<?php echo esc_attr( $limit ); ?>">
		</p>
		<?php
	}

	/**
	 * Sanitize widget settings.
	 *
	 * @param array $new_instance New values.
	 * @param array $old_instance Old values.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$instance             = $old_instance;
		$instance['title']    = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		$instance['endpoint'] = isset( $new_instance['endpoint'] ) ? esc_url_raw( $new_instance['endpoint'] ) : '';
		$instance['limit']    = isset( $new_instance['limit'] ) ? max( 1, (int) $new_instance['limit'] ) : 5;

		self::clear_markup_cache_for_instance( $old_instance );
		self::clear_markup_cache_for_instance( $instance );

		return $instance;
	}

	/**
	 * Build cache key based on widget config.
	 *
	 * @param array $instance Widget instance.
	 * @return string
	 */
	public static function get_markup_cache_key( $instance ) {
		$payload = array(
			'endpoint' => isset( $instance['endpoint'] ) ? (string) $instance['endpoint'] : '',
			'limit'    => isset( $instance['limit'] ) ? (int) $instance['limit'] : 5,
		);

		return 'cdf_matches_markup_' . md5( wp_json_encode( $payload ) );
	}

	/**
	 * Remove cached widget HTML for given instance.
	 *
	 * @param array $instance Widget instance.
	 * @return void
	 */
	public static function clear_markup_cache_for_instance( $instance ) {
		delete_transient( self::get_markup_cache_key( is_array( $instance ) ? $instance : array() ) );
	}

	/**
	 * Render matches blocks.
	 *
	 * @param array $matches Matches array.
	 * @return string
	 */
	public static function render_matches_markup( $matches ) {
		$past_matches     = isset( $matches['past'] ) && is_array( $matches['past'] ) ? $matches['past'] : array();
		$upcoming_matches = isset( $matches['upcoming'] ) && is_array( $matches['upcoming'] ) ? $matches['upcoming'] : array();

		ob_start();
		?>
		<div class="cdf-match-grid">
			<section class="cdf-match-block">
				<h3 class="cdf-match-block__title"><?php esc_html_e( 'Proximos jogos', 'colunafla' ); ?></h3>
				<?php if ( empty( $upcoming_matches ) ) : ?>
					<p class="cdf-match-block__empty"><?php esc_html_e( 'Nenhum jogo futuro encontrado.', 'colunafla' ); ?></p>
				<?php else : ?>
					<ul class="cdf-match-list">
						<?php foreach ( $upcoming_matches as $match ) : ?>
							<li class="cdf-match-list__item">
								<?php if ( ! empty( $match['opponent_crest'] ) ) : ?>
									<img class="cdf-match-list__crest" src="<?php echo esc_url( $match['opponent_crest'] ); ?>" alt="" width="28" height="28" loading="lazy">
								<?php endif; ?>
								<div class="cdf-match-list__content">
									<p class="cdf-match-list__teams"><?php echo esc_html( self::format_matchup_text( $match ) ); ?></p>
									<p class="cdf-match-list__meta"><?php echo esc_html( self::format_match_meta( $match ) ); ?></p>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
			<section class="cdf-match-block">
				<h3 class="cdf-match-block__title"><?php esc_html_e( 'Ultimos jogos', 'colunafla' ); ?></h3>
				<?php if ( empty( $past_matches ) ) : ?>
					<p class="cdf-match-block__empty"><?php esc_html_e( 'Nenhum jogo finalizado encontrado.', 'colunafla' ); ?></p>
				<?php else : ?>
					<ul class="cdf-match-list">
						<?php foreach ( $past_matches as $match ) : ?>
							<li class="cdf-match-list__item cdf-match-list__item--played">
								<?php if ( ! empty( $match['opponent_crest'] ) ) : ?>
									<img class="cdf-match-list__crest" src="<?php echo esc_url( $match['opponent_crest'] ); ?>" alt="" width="28" height="28" loading="lazy">
								<?php endif; ?>
								<div class="cdf-match-list__content">
									<p class="cdf-match-list__teams"><?php echo esc_html( self::format_played_match_text( $match ) ); ?></p>
									<p class="cdf-match-list__meta"><?php echo esc_html( self::format_match_meta( $match ) ); ?></p>
								</div>
								<span class="cdf-match-list__result cdf-match-list__result--<?php echo esc_attr( $match['result'] ); ?>"><?php echo esc_html( strtoupper( $match['result'] ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
		</div>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Render loading placeholder.
	 *
	 * @return string
	 */
	public static function render_loading_placeholder() {
		return '<div class="cdf-br-skeleton cdf-br-skeleton--matches" aria-hidden="true"><span class="cdf-br-skeleton__line cdf-br-skeleton__line--lg"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line cdf-br-skeleton__line--lg"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line"></span></div>';
	}

	/**
	 * Build matchup label for upcoming games.
	 *
	 * @param array $match Match data.
	 * @return string
	 */
	protected static function format_matchup_text( $match ) {
		$opponent = isset( $match['opponent_name'] ) ? $match['opponent_name'] : '';
		$is_home  = isset( $match['home_away'] ) && 'home' === $match['home_away'];

		return $is_home ? 'Flamengo x ' . $opponent : $opponent . ' x Flamengo';
	}

	/**
	 * Build matchup label for played games.
	 *
	 * @param array $match Match data.
	 * @return string
	 */
	protected static function format_played_match_text( $match ) {
		$opponent = isset( $match['opponent_name'] ) ? $match['opponent_name'] : '';
		$score    = isset( $match['score'] ) ? $match['score'] : '-';
		$is_home  = isset( $match['home_away'] ) && 'home' === $match['home_away'];

		return $is_home ? 'Flamengo ' . $score . ' ' . $opponent : $opponent . ' ' . $score . ' Flamengo';
	}

	/**
	 * Build compact meta text.
	 *
	 * @param array $match Match data.
	 * @return string
	 */
	protected static function format_match_meta( $match ) {
		$parts = array();

		if ( ! empty( $match['date'] ) ) {
			$parts[] = $match['date'];
		}

		if ( ! empty( $match['time'] ) && '00:00:00' !== $match['time'] ) {
			$parts[] = $match['time'];
		}

		if ( ! empty( $match['round'] ) ) {
			$parts[] = $match['round'];
		}

		if ( empty( $parts ) ) {
			return '-';
		}

		return implode( ' - ', $parts );
	}
}
