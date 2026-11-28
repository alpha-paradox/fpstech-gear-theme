<?php
/**
 * Template Name: Tech Store – pagină completă
 * Template Post Type: page
 *
 * Șablon pentru pagina principală și paginile de prezentare: fără titlu,
 * fără sidebar, pe toată lățimea. Secțiunile își controlează singure lățimea.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<div class="ts-landing">
		<?php the_content(); ?>
	</div>
	<?php
endwhile;

get_footer();
