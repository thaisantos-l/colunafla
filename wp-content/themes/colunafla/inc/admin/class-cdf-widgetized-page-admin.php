<?php
/**
 * Admin helper for widgetized page template.
 *
 * @package colunafla
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Adds an Organic-like helper panel for widgetized pages.
 */
class CDF_Widgetized_Page_Admin
{
	/**
	 * Template file handled by this helper.
	 */
	const TEMPLATE_FILE = 'page-templates/template-widgetized.php';

	/**
	 * Template basename for compatibility checks.
	 */
	const TEMPLATE_BASENAME = 'template-widgetized.php';

	/**
	 * Bootstrap hooks.
	 *
	 * @return void
	 */
	public static function init()
	{
		add_action('edit_form_after_title', array(__CLASS__, 'render_inline_panel'));
		add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
	}

	/**
	 * Render helper panel below title field.
	 *
	 * @param WP_Post $post Current post object.
	 * @return void
	 */
	public static function render_inline_panel($post)
	{
		if (!$post instanceof WP_Post || 'page' !== $post->post_type) {
			return;
		}

		$template_slug = (string) get_page_template_slug($post->ID);
		$is_visible = self::is_widgetized_template($template_slug);
		$wrapper_class = $is_visible ? 'is-visible' : 'is-hidden';
		$customize_url = self::get_customize_url($post);
		?>
		<div id="cdf-widgetized-page-inline" class="cdf-widgetized-admin-wrap <?php echo esc_attr($wrapper_class); ?>"
			data-cdf-widgetized-wrap="1" data-template-target="<?php echo esc_attr(self::TEMPLATE_FILE); ?>">
			<div class="cdf-widgetized-admin-card" data-cdf-widgetized-card="1">
				<div class="cdf-widgetized-admin-card__header">
					<span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>
					<h3><?php esc_html_e('Personalizar Widget', 'colunafla'); ?></h3>
				</div>
				<p><?php esc_html_e('Somente widgets são exibidos neste modelo de página. Clique no botão abaixo para gerenciar os widgets usados ​​nesta página.', 'colunafla'); ?>
				</p>
				<p class="cdf-widgetized-admin-card__actions">
					<a class="button button-primary button-hero"
						href="<?php echo esc_url($customize_url); ?>"><?php esc_html_e('Customizar Página', 'colunafla'); ?></a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Check whether selected template is the widgetized one.
	 *
	 * @param string $template_slug Template slug value.
	 * @return bool
	 */
	private static function is_widgetized_template($template_slug)
	{
		if (self::TEMPLATE_FILE === $template_slug) {
			return true;
		}

		return self::TEMPLATE_BASENAME === wp_basename($template_slug);
	}

	/**
	 * Build customizer URL for the current page.
	 *
	 * @param WP_Post $post Current page.
	 * @return string
	 */
	private static function get_customize_url(WP_Post $post)
	{
		$edit_url = admin_url('post.php?post=' . absint($post->ID) . '&action=edit');
		$preview_url = add_query_arg(
			array(
				'page_id' => absint($post->ID),
			),
			home_url('/index.php')
		);
		$sidebar_id = function_exists('colunafla_get_widgetized_sidebar_id_by_post')
			? colunafla_get_widgetized_sidebar_id_by_post($post->ID)
			: 'cdf-page-widget-area';

		$params = array(
			'url' => $preview_url,
			'autofocus[panel]' => 'widgets',
			'autofocus[section]' => 'sidebar-widgets-' . $sidebar_id,
			'return' => $edit_url,
		);

		return admin_url('customize.php') . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
	}

	/**
	 * Enqueue assets for editor screen.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets($hook_suffix)
	{
		if (!in_array($hook_suffix, array('post.php', 'post-new.php'), true)) {
			return;
		}

		$screen = get_current_screen();

		if (!$screen || 'page' !== $screen->post_type) {
			return;
		}

		$css_rel = '/assets/css/cdf-admin-widgetized.css';
		$js_rel = '/assets/js/cdf-admin-widgetized.js';
		$css_path = get_template_directory() . $css_rel;
		$js_path = get_template_directory() . $js_rel;
		$css_ver = file_exists($css_path) ? (string) filemtime($css_path) : _S_VERSION;
		$js_ver = file_exists($js_path) ? (string) filemtime($js_path) : _S_VERSION;

		wp_enqueue_style('cdf-admin-widgetized', get_template_directory_uri() . $css_rel, array(), $css_ver);
		wp_enqueue_script('cdf-admin-widgetized', get_template_directory_uri() . $js_rel, array(), $js_ver, true);
		wp_localize_script(
			'cdf-admin-widgetized',
			'CDFWidgetizedAdmin',
			array(
				'templateFile' => self::TEMPLATE_FILE,
				'templateBasename' => self::TEMPLATE_BASENAME,
			)
		);
	}
}
