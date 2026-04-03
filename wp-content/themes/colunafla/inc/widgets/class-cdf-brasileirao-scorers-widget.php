<?php
/**
 * Brasileirao scorers widget.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widget that renders the Brasileirao scorers ranking.
 */
class CDF_Brasileirao_Scorers_Widget extends WP_Widget {
	const MARKUP_CACHE_TTL = 10 * MINUTE_IN_SECONDS;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'cdf_brasileirao_scorers_widget',
			esc_html__( 'Coluna do Fla - Ranking de Artilharia', 'colunafla' ),
			array(
				'description'                 => esc_html__( 'Exibe o ranking de artilharia do Brasileirao consumindo JSON remoto.', 'colunafla' ),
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
		$title       = isset( $instance['title'] ) ? $instance['title'] : esc_html__( 'Artilharia', 'colunafla' );
		$endpoint    = isset( $instance['endpoint'] ) ? $instance['endpoint'] : '';
		$limit       = isset( $instance['limit'] ) ? (int) $instance['limit'] : 10;
		$show_crests = ! empty( $instance['show_crests'] );

		if ( $limit <= 0 ) {
			$limit = 10;
		}

		$widget_state = array(
			'endpoint'    => $endpoint,
			'limit'       => $limit,
			'show_crests' => $show_crests ? 1 : 0,
		);

		$cache_key     = self::get_markup_cache_key( $widget_state );
		$cached_markup = ! is_customize_preview() ? get_transient( $cache_key ) : '';
		$needs_fetch   = empty( $cached_markup );

		echo $args['before_widget'];

		if ( ! empty( $title ) ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
		}

		echo '<div class="cdf-br-widget cdf-br-widget--scorers">';

		if ( is_customize_preview() ) {
			$scorers = CDF_Championship_API::get_scorers( $endpoint, $limit );

			if ( is_wp_error( $scorers ) ) {
				echo self::render_empty_state( __( 'Nao foi possivel carregar a artilharia neste momento.', 'colunafla' ) );
			} elseif ( empty( $scorers ) ) {
				echo self::render_empty_state( __( 'Artilharia indisponivel nesta competicao.', 'colunafla' ) );
			} else {
				echo self::render_scorers_markup( $scorers, $show_crests );
			}
		} else {
			echo '<div class="cdf-br-widget__dynamic ' . ( $needs_fetch ? 'is-loading' : '' ) . '"';
			echo ' data-cdf-widget="scorers"';
			echo ' data-cdf-fetch="' . ( $needs_fetch ? '1' : '0' ) . '"';
			echo ' data-endpoint="' . esc_attr( $endpoint ) . '"';
			echo ' data-limit="' . (int) $limit . '"';
			echo ' data-show-crests="' . ( $show_crests ? '1' : '0' ) . '"';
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
		$title       = isset( $instance['title'] ) ? $instance['title'] : esc_html__( 'Artilharia', 'colunafla' );
		$endpoint    = isset( $instance['endpoint'] ) ? $instance['endpoint'] : CDF_Championship_API::DEFAULT_ENDPOINT;
		$limit       = isset( $instance['limit'] ) ? (int) $instance['limit'] : 10;
		$show_crests = isset( $instance['show_crests'] ) ? (bool) $instance['show_crests'] : true;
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
			<label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"><?php esc_html_e( 'Quantidade de jogadores:', 'colunafla' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" type="number" min="1" max="30" step="1" value="<?php echo esc_attr( $limit ); ?>">
		</p>
		<p>
			<input class="checkbox" type="checkbox" <?php checked( $show_crests ); ?> id="<?php echo esc_attr( $this->get_field_id( 'show_crests' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_crests' ) ); ?>">
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_crests' ) ); ?>"><?php esc_html_e( 'Exibir escudos', 'colunafla' ); ?></label>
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
		$instance                = $old_instance;
		$instance['title']       = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		$instance['endpoint']    = isset( $new_instance['endpoint'] ) ? esc_url_raw( $new_instance['endpoint'] ) : '';
		$instance['limit']       = isset( $new_instance['limit'] ) ? max( 1, (int) $new_instance['limit'] ) : 10;
		$instance['show_crests'] = ! empty( $new_instance['show_crests'] ) ? 1 : 0;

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
			'endpoint'    => isset( $instance['endpoint'] ) ? (string) $instance['endpoint'] : '',
			'limit'       => isset( $instance['limit'] ) ? (int) $instance['limit'] : 10,
			'show_crests' => ! empty( $instance['show_crests'] ) ? 1 : 0,
		);

		return 'cdf_scorers_markup_' . md5( wp_json_encode( $payload ) );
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
	 * Render scorers markup.
	 *
	 * @param array $rows Scorers rows.
	 * @param bool  $show_crests Show crest flag.
	 * @return string
	 */
	public static function render_scorers_markup( $rows, $show_crests ) {
		if ( empty( $rows ) ) {
			return self::render_empty_state( __( 'Artilharia indisponivel nesta competicao.', 'colunafla' ) );
		}

		$has_matches = false;

		foreach ( $rows as $row ) {
			if ( ! empty( $row['matches'] ) ) {
				$has_matches = true;
				break;
			}
		}

		ob_start();
		?>
		<div class="cdf-br-scorers">
			<table class="cdf-br-scorers__table" aria-label="<?php esc_attr_e( 'Ranking de artilharia do Brasileirao', 'colunafla' ); ?>">
				<thead>
					<tr>
						<th scope="col">#</th>
						<th scope="col"><?php esc_html_e( 'Jogador', 'colunafla' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Gols', 'colunafla' ); ?></th>
						<?php if ( $has_matches ) : ?>
							<th scope="col">J</th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr class="<?php echo $row['is_flamengo'] ? 'cdf-br-scorers__row--flamengo' : ''; ?>">
							<th scope="row" class="cdf-br-scorers__player">
								<span class="cdf-br-scorers__position"><?php echo esc_html( (string) $row['position'] ); ?></span>
								<?php if ( $show_crests && ! empty( $row['crest'] ) ) : ?>
									<img class="cdf-br-scorers__crest" src="<?php echo esc_url( $row['crest'] ); ?>" alt="" loading="lazy" width="22" height="22">
								<?php endif; ?>
								<div class="cdf-br-scorers__meta">
									<span class="cdf-br-scorers__name"><?php echo esc_html( $row['name'] ); ?></span>
									<?php if ( ! empty( $row['team_name'] ) ) : ?>
										<span class="cdf-br-scorers__team"><?php echo esc_html( $row['team_name'] ); ?></span>
									<?php endif; ?>
								</div>
							</th>
							<td class="cdf-br-scorers__goals"><?php echo esc_html( (string) $row['goals'] ); ?></td>
							<?php if ( $has_matches ) : ?>
								<td><?php echo esc_html( (string) $row['matches'] ); ?></td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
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
		return '<div class="cdf-br-skeleton cdf-br-skeleton--scorers" aria-hidden="true"><span class="cdf-br-skeleton__line cdf-br-skeleton__line--xl"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line cdf-br-skeleton__line--lg"></span></div>';
	}

	/**
	 * Render empty state message.
	 *
	 * @param string $message Message to display.
	 * @return string
	 */
	public static function render_empty_state( $message ) {
		return '<p class="cdf-br-widget__empty">' . esc_html( $message ) . '</p>';
	}
}
