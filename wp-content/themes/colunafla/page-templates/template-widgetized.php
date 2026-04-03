<?php
/**
 * Template Name: Pagina Widget
 * Template Post Type: page
 *
 * @package colunafla
 */

get_header();

$widgetized_sidebar_id = function_exists( 'colunafla_get_widgetized_sidebar_id' )
	? colunafla_get_widgetized_sidebar_id( get_queried_object_id() )
	: 'cdf-page-widget-area';
?>

<main id="primary" class="site-main cdf-widgetized-page">
	<?php while (have_posts()): ?>
		<?php the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class('cdf-widgetized-page__article'); ?>>
			<header class="entry-header cdf-widgetized-page__header">
				<?php the_title('<h1 class="entry-title cdf-widgetized-page__title">', '</h1>'); ?>
			</header>

			<?php if (has_post_thumbnail()): ?>
				<div class="cdf-widgetized-page__thumbnail">
					<?php the_post_thumbnail('full'); ?>
				</div>
			<?php endif; ?>

			<?php if (strlen(trim(get_the_content())) > 0): ?>
				<div class="entry-content cdf-widgetized-page__content">
					<?php the_content(); ?>
				</div>
			<?php endif; ?>
		</article>
	<?php endwhile; ?>

	<section class="cdf-widgetized-page__widgets"
		aria-label="<?php esc_attr_e('área de widgets da página', 'colunafla'); ?>">
		<?php if (is_active_sidebar($widgetized_sidebar_id)): ?>
			<?php dynamic_sidebar($widgetized_sidebar_id); ?>
		<?php elseif (current_user_can('edit_theme_options')): ?>
			<div class="cdf-widgetized-page__empty">
				<p><?php esc_html_e('Nenhum widget ativo nesta area. Abra "Customizar Pagina" no editor para gerenciar os widgets desta pagina.', 'colunafla'); ?>
				</p>
			</div>
		<?php endif; ?>
	</section>
</main>

<?php
get_footer();
