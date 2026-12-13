<?php
if (!defined('ABSPATH')) {
    exit;
}
$layout = $args['layout'] ?? 'card';
?>
<article class="card news-card news-card--<?php echo esc_attr($layout); ?>">
    <a class="news-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
        <?php echo depo_thumb(get_the_ID(), $layout === 'row' ? 'depo-square' : 'depo-card', 'calendar', ['alt' => '']); ?>
    </a>
    <div class="news-card__body">
        <time class="news-card__date" datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('j F Y')); ?></time>
        <h3 class="news-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
        <?php if ($layout !== 'row') : ?>
            <p class="news-card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
        <?php endif; ?>
        <a class="link-more link-more--sm" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">Подробнее<?php echo depo_icon('arrow-right'); ?></a>
    </div>
</article>
