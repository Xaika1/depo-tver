<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
while (have_posts()) :
    the_post();
    $elementor = did_action('elementor/loaded') && \Elementor\Plugin::$instance->documents->get(get_the_ID()) && \Elementor\Plugin::$instance->documents->get(get_the_ID())->is_built_with_elementor();
    ?>
    <main id="content" class="site-main">
        <?php if ($elementor) : ?>
            <?php the_content(); ?>
        <?php else : ?>
            <?php depo_page_hero(get_the_title(), has_excerpt() ? get_the_excerpt() : ''); ?>
            <section class="section section--tight">
                <div class="container container--narrow entry-content">
                    <?php the_content(); ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
    <?php
endwhile;
get_footer();
