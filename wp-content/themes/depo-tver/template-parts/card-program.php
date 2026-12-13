<?php
if (!defined('ABSPATH')) {
    exit;
}
$id = get_the_ID();
$icon = depo_program_icon($id);
$type = function_exists('depo_term_names') ? depo_term_names($id, 'program_type') : '';
$form = function_exists('depo_term_names') ? depo_term_names($id, 'program_form') : '';
$duration = (string) depo_meta('duration', $id);
$price = depo_price($id);
$show_excerpt = !empty($args['excerpt']);
?>
<article class="card program-card">
    <a class="program-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
        <?php echo depo_thumb($id, 'depo-card', $icon, ['alt' => '']); ?>
    </a>
    <div class="program-card__body">
        <h3 class="program-card__title">
            <span class="badge-icon"><?php echo depo_icon($icon); ?></span>
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h3>
        <?php if ($show_excerpt && has_excerpt()) : ?>
            <p class="program-card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
        <?php endif; ?>
        <ul class="meta-list">
            <?php if ($type) : ?><li><?php echo depo_icon('cap'); ?><span><?php echo esc_html($type); ?></span></li><?php endif; ?>
            <?php if ($duration) : ?><li><?php echo depo_icon('clock'); ?><span>Срок обучения: <?php echo esc_html($duration); ?></span></li><?php endif; ?>
            <?php if ($form) : ?><li><?php echo depo_icon('users'); ?><span>Форма обучения: <?php echo esc_html(mb_strtolower($form)); ?></span></li><?php endif; ?>
            <?php if ($price && $show_excerpt) : ?><li><?php echo depo_icon('ruble'); ?><span>Стоимость: <strong><?php echo esc_html($price); ?></strong></span></li><?php endif; ?>
        </ul>
        <a class="btn btn--outline btn--block btn--sm" href="<?php the_permalink(); ?>">Подробнее<?php echo depo_icon('arrow-right'); ?><span class="sr-only"> о программе «<?php the_title(); ?>»</span></a>
    </div>
</article>
