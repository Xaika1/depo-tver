<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
while (have_posts()) :
    the_post();
    ?>
    <main id="content" class="site-main">
        <?php depo_page_hero(get_the_title(), has_excerpt() ? get_the_excerpt() : ''); ?>
        <section class="section section--tight">
            <div class="container container--narrow">
                <div class="card docs-group__list"><?php get_template_part('template-parts/card-document'); ?></div>
                <p><a class="link-more" href="<?php echo esc_url(get_post_type_archive_link('edu_document')); ?>">Все документы<?php echo depo_icon('arrow-right'); ?></a></p>
            </div>
        </section>
    </main>
    <?php
endwhile;
get_footer();
