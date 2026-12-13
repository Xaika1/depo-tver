<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$title = is_home() ? (get_option('page_for_posts') ? get_the_title((int) get_option('page_for_posts')) : 'Новости') : depo_archive_title();
?>
<main id="content" class="site-main">
    <?php depo_page_hero($title); ?>
    <section class="section section--tight">
        <div class="container">
            <?php if (have_posts()) : ?>
                <div class="cards-grid cards-grid--3">
                    <?php
                    while (have_posts()) {
                        the_post();
                        get_template_part('template-parts/card-news');
                    }
                    ?>
                </div>
                <?php depo_pagination(); ?>
            <?php else : ?>
                <div class="empty-state"><p>Записей пока нет.</p></div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php
get_footer();
