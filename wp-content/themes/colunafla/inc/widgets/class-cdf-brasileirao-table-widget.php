<?php
/**
 * Brasileirao table widget.
 *
 * @package colunafla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widget that renders the Brasileirao ranking table.
 */
class CDF_Brasileirao_Table_Widget extends WP_Widget {
	const MARKUP_CACHE_TTL = 10 * MINUTE_IN_SECONDS;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'cdf_brasileirao_table_widget',
			esc_html__( 'Coluna do Fla - Tabela do Brasileirao', 'colunafla' ),
			array(
				'description'                 => esc_html__( 'Exibe a classificacao do Brasileirao consumindo JSON remoto.', 'colunafla' ),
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
		$title       = isset( $instance['title'] ) ? $instance['title'] : esc_html__( 'Tabela', 'colunafla' );
		$endpoint    = isset( $instance['endpoint'] ) ? $instance['endpoint'] : '';
		$max_teams   = isset( $instance['max_teams'] ) ? (int) $instance['max_teams'] : 24;
		$show_crests = isset( $instance['show_crests'] ) ? (bool) $instance['show_crests'] : true;

		if ( $max_teams <= 0 ) {
			$max_teams = 24;
		}

		$widget_state = array(
			'endpoint'    => $endpoint,
			'max_teams'   => $max_teams,
			'show_crests' => $show_crests ? 1 : 0,
		);

		$cache_key     = self::get_markup_cache_key( $widget_state );
		$cached_markup = ! is_customize_preview() ? get_transient( $cache_key ) : '';
		$needs_fetch   = empty( $cached_markup );

		echo $args['before_widget'];

		if ( ! empty( $title ) ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
		}

		echo '<div class="cdf-br-widget cdf-br-widget--table">';

		if ( is_customize_preview() ) {
			$rows = CDF_Championship_API::get_table_rows( $endpoint );

			if ( is_wp_error( $rows ) ) {
				echo '<p class="cdf-br-widget__error">' . esc_html__( 'Nao foi possivel carregar a tabela neste momento.', 'colunafla' ) . '</p>';
			} else {
				echo self::render_table_markup( array_slice( $rows, 0, $max_teams ), $show_crests );
			}
		} else {
			echo '<div class="cdf-br-widget__dynamic ' . ( $needs_fetch ? 'is-loading' : '' ) . '"';
			echo ' data-cdf-widget="table"';
			echo ' data-cdf-fetch="' . ( $needs_fetch ? '1' : '0' ) . '"';
			echo ' data-endpoint="' . esc_attr( $endpoint ) . '"';
			echo ' data-max-teams="' . (int) $max_teams . '"';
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
		$title       = isset( $instance['title'] ) ? $instance['title'] : esc_html__( 'Tabela', 'colunafla' );
		$endpoint    = isset( $instance['endpoint'] ) ? $instance['endpoint'] : CDF_Championship_API::DEFAULT_ENDPOINT;
		$max_teams   = isset( $instance['max_teams'] ) ? (int) $instance['max_teams'] : 24;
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
			<label for="<?php echo esc_attr( $this->get_field_id( 'max_teams' ) ); ?>"><?php esc_html_e( 'Quantidade de times:', 'colunafla' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'max_teams' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'max_teams' ) ); ?>" type="number" min="1" max="40" step="1" value="<?php echo esc_attr( $max_teams ); ?>">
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
		$instance['max_teams']   = isset( $new_instance['max_teams'] ) ? max( 1, (int) $new_instance['max_teams'] ) : 24;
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
			'max_teams'   => isset( $instance['max_teams'] ) ? (int) $instance['max_teams'] : 24,
			'show_crests' => ! empty( $instance['show_crests'] ) ? 1 : 0,
		);

		return 'cdf_table_markup_' . md5( wp_json_encode( $payload ) );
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
	 * Render ranking table and return markup string.
	 *
	 * @param array $rows Table rows.
	 * @param bool  $show_crests Show crest flag.
	 * @return string
	 */
	public static function render_table_markup( $rows, $show_crests ) {
		ob_start();
		?>
		<div class="cdf-br-table-wrap">
			<table class="cdf-br-table" aria-label="<?php esc_attr_e( 'Classificacao do Brasileirao', 'colunafla' ); ?>">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Classificacao', 'colunafla' ); ?></th>
						<th scope="col">P</th>
						<th scope="col">J</th>
						<th scope="col">V</th>
						<th scope="col">E</th>
						<th scope="col">D</th>
						<th scope="col">GP</th>
						<th scope="col">GC</th>
						<th scope="col">SG</th>
						<th scope="col">%</th>
						<th scope="col"><?php esc_html_e( 'Ult. jogos', 'colunafla' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<?php $goal_diff = (int) $row['goal_diff']; ?>
						<tr class="<?php echo $row['is_flamengo'] ? 'cdf-br-table__row--flamengo' : ''; ?>">
							<th scope="row" class="cdf-br-team-cell">
								<span class="cdf-br-team-cell__position"><?php echo esc_html( (string) $row['position'] ); ?></span>
								<?php if ( $show_crests && ! empty( $row['crest'] ) ) : ?>
									<img class="cdf-br-team-cell__crest" src="<?php echo esc_url( $row['crest'] ); ?>" alt="" loading="lazy" width="24" height="24">
								<?php endif; ?>
								<span class="cdf-br-team-cell__name"><?php echo esc_html( $row['name'] ); ?></span>
							</th>
							<td><?php echo esc_html( (string) $row['points'] ); ?></td>
							<td><?php echo esc_html( (string) $row['played'] ); ?></td>
							<td><?php echo esc_html( (string) $row['wins'] ); ?></td>
							<td><?php echo esc_html( (string) $row['draws'] ); ?></td>
							<td><?php echo esc_html( (string) $row['losses'] ); ?></td>
							<td><?php echo esc_html( (string) $row['goals_for'] ); ?></td>
							<td><?php echo esc_html( (string) $row['goals_against'] ); ?></td>
							<td><?php echo esc_html( ( $goal_diff > 0 ? '+' : '' ) . (string) $goal_diff ); ?></td>
							<td><?php echo esc_html( (string) $row['percentual'] ); ?></td>
							<td>
								<?php if ( ! empty( $row['recent_results'] ) ) : ?>
									<div class="cdf-br-form" aria-hidden="true">
										<?php foreach ( $row['recent_results'] as $result ) : ?>
											<span class="cdf-br-form__item cdf-br-form__item--<?php echo esc_attr( $result ); ?>"><?php echo esc_html( strtoupper( $result ) ); ?></span>
										<?php endforeach; ?>
									</div>
								<?php else : ?>
									<span class="cdf-br-form__empty">-</span>
								<?php endif; ?>
							</td>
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
		return '<div class="cdf-br-skeleton cdf-br-skeleton--table" aria-hidden="true"><span class="cdf-br-skeleton__line cdf-br-skeleton__line--xl"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line"></span><span class="cdf-br-skeleton__line"></span></div>';
	}
}
