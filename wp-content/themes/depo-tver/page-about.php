<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
while (have_posts()) :
    the_post();
    ?>
    <main id="content" class="site-main">
        <?php depo_page_hero(get_the_title()); ?>
        <section class="section section--tight">
            <div class="container container--narrow entry-content"><?php the_content(); ?></div>
        </section>
        <?php get_template_part('template-parts/home/about'); ?>
        <?php get_template_part('template-parts/home/advantages'); ?>
        <?php get_template_part('template-parts/home/steps'); ?>
        <?php get_template_part('template-parts/home/cta'); ?>
    </main>
    <?php
endwhile;
get_footer();
