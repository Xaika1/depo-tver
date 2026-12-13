<?php
if (!defined('ABSPATH')) {
    exit;
}
$q = new WP_Query(['post_type' => 'post', 'posts_per_page' => 3, 'ignore_sticky_posts' => true, 'no_found_rows' => true]);
$news_page = (int) get_option('page_for_posts');
?>
<div class="card panel news">
    <?php depo_section_head('Новости', 'Новости и события', $news_page ? get_permalink($news_page) : '', 'Все новости', 'h2'); ?>
    <?php if ($q->have_posts()) : ?>
        <div class="news-list">
            <?php
            while ($q->have_posts()) {
                $q->the_post();
                get_template_part('template-parts/card-news', null, ['layout' => 'row']);
            }
            wp_reset_postdata();
            ?>
        </div>
    <?php else : ?>
        <div class="empty-state"><p>Новости появятся в ближайшее время.</p></div>
    <?php endif; ?>
</div>
