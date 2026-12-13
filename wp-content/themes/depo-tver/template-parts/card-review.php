<?php
if (!defined('ABSPATH')) {
    exit;
}
$id = get_the_ID();
$program = (string) depo_meta('program_name', $id);
$date = function_exists('depo_date') ? depo_date(depo_meta('review_date', $id) ?: get_the_date('Y-m-d', $id)) : get_the_date();
$rating = (int) depo_meta('rating', $id);
$photo = depo_meta('photo_consent', $id) && has_post_thumbnail($id);
?>
<figure class="review-card">
    <?php echo depo_icon('quote', 'review-card__quote'); ?>
    <blockquote class="review-card__text"><?php echo wp_kses_post(wpautop(get_the_content(null, false, $id))); ?></blockquote>
    <figcaption class="review-card__author">
        <?php if ($photo) : ?>
            <?php echo get_the_post_thumbnail($id, 'thumbnail', ['class' => 'review-card__photo', 'alt' => '', 'loading' => 'lazy']); ?>
        <?php else : ?>
            <span class="review-card__avatar" aria-hidden="true"><?php echo esc_html(mb_substr(get_the_title($id), 0, 1)); ?></span>
        <?php endif; ?>
        <span>
            <strong><?php echo esc_html(get_the_title($id)); ?></strong>
            <?php if ($program) : ?><span class="muted"><?php echo esc_html($program); ?></span><?php endif; ?>
            <span class="review-card__meta">
                <?php if ($rating) : ?><span class="stars" aria-label="Оценка <?php echo (int) $rating; ?> из 5"><?php echo str_repeat(depo_icon('star'), $rating); ?></span><?php endif; ?>
                <time class="muted"><?php echo esc_html($date); ?></time>
            </span>
        </span>
    </figcaption>
</figure>
