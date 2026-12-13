<?php
if (!defined('ABSPATH')) {
    exit;
}
$q = new WP_Query(['post_type' => 'review', 'posts_per_page' => 8, 'no_found_rows' => true]);
$archive = get_post_type_archive_link('review');
?>
<div class="card panel reviews">
    <?php depo_section_head('Отзывы', 'Отзывы наших слушателей', $q->have_posts() ? $archive : '', 'Все отзывы', 'h2'); ?>
    <?php if ($q->have_posts()) : ?>
        <div class="review-slider" data-carousel>
            <button type="button" class="slider__nav slider__nav--prev" data-carousel-prev aria-label="Предыдущий отзыв"><?php echo depo_icon('chevron-left'); ?></button>
            <div class="review-slider__track" data-carousel-track aria-live="polite">
                <?php
                while ($q->have_posts()) {
                    $q->the_post();
                    echo '<div class="review-slider__slide" data-carousel-slide>';
                    get_template_part('template-parts/card-review');
                    echo '</div>';
                }
                wp_reset_postdata();
                ?>
            </div>
            <button type="button" class="slider__nav slider__nav--next" data-carousel-next aria-label="Следующий отзыв"><?php echo depo_icon('chevron-right'); ?></button>
        </div>
    <?php else : ?>
        <div class="empty-state">
            <?php echo depo_icon('quote'); ?>
            <p>Здесь будут опубликованы отзывы слушателей, прошедших обучение. Мы размещаем только реальные отзывы.</p>
            <?php echo depo_modal_button('review', 'Оставить отзыв', 'btn btn--outline btn--sm'); ?>
        </div>
    <?php endif; ?>
</div>
