<?php
if (!defined('ABSPATH')) {
    exit;
}
$q = new WP_Query([
    'post_type' => 'edu_program',
    'posts_per_page' => 8,
    'meta_query' => [['key' => 'popular', 'value' => '1']],
    'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
    'no_found_rows' => true,
]);
if (!$q->have_posts()) {
    $q = new WP_Query(['post_type' => 'edu_program', 'posts_per_page' => 4, 'orderby' => ['menu_order' => 'ASC'], 'no_found_rows' => true]);
}
if (!$q->have_posts()) {
    return;
}
?>
<section class="section section--programs">
    <div class="container">
        <?php depo_section_head('Наши программы', 'Популярные программы обучения', get_post_type_archive_link('edu_program'), 'Все программы'); ?>
        <div class="slider" data-slider>
            <button type="button" class="slider__nav slider__nav--prev" data-slider-prev aria-label="Предыдущие программы"><?php echo depo_icon('chevron-left'); ?></button>
            <div class="cards-grid cards-grid--4 slider__track" data-slider-track>
                <?php
                while ($q->have_posts()) {
                    $q->the_post();
                    get_template_part('template-parts/card-program');
                }
                wp_reset_postdata();
                ?>
            </div>
            <button type="button" class="slider__nav slider__nav--next" data-slider-next aria-label="Следующие программы"><?php echo depo_icon('chevron-right'); ?></button>
        </div>
    </div>
</section>
