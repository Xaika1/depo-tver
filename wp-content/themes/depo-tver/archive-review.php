<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main id="content" class="site-main">
    <?php depo_page_hero('Отзывы слушателей', 'Реальные отзывы выпускников учебного центра. Новые отзывы публикуются после проверки.'); ?>
    <section class="section section--tight">
        <div class="container">
            <div class="section-actions"><?php echo depo_modal_button('review', 'Оставить отзыв', 'btn btn--accent'); ?></div>
            <?php if (have_posts()) : ?>
                <div class="cards-grid cards-grid--2 reviews-grid">
                    <?php while (have_posts()) : the_post(); ?>
                        <div class="card"><?php get_template_part('template-parts/card-review'); ?></div>
                    <?php endwhile; ?>
                </div>
                <?php depo_pagination(); ?>
            <?php else : ?>
                <div class="empty-state card"><?php echo depo_icon('quote'); ?><p>Отзывов пока нет. Если вы проходили обучение в нашем центре — расскажите о своем опыте.</p></div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php
get_footer();
