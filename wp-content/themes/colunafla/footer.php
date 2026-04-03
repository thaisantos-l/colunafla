<?php
/**
 * The template for displaying the footer
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package colunafla
 */

?>

</div><!-- #content -->

<footer id="colophon" class="site-footer">
	<div class="site-footer__inner">
		<div class="site-info">
			<a href="<?php echo esc_url(__('https://wordpress.org/', 'colunafla')); ?>">
				<?php

				printf(esc_html__('2026', 'colunafla'), '');
				?>
			</a>
			<span class="sep"> | </span>
			<?php

			printf(esc_html__('Thaís Santos', 'colunafla'), 'colunafla', 'Thaís Santos');
			?>
		</div><!-- .site-info -->
	</div>
</footer><!-- #colophon -->
</div><!-- #page -->

<?php wp_footer(); ?>

</body>

</html>