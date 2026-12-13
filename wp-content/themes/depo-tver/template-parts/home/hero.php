<?php
if (!defined('ABSPATH')) {
    exit;
}
$title = depo_opt('hero_title', 'Обучаем востребованным рабочим профессиям');
$title_html = esc_html($title);
if (mb_strpos($title, 'рабочим профессиям') !== false) {
    $title_html = str_replace('рабочим профессиям', '<span class="accent">рабочим профессиям</span>', $title_html);
}
$features = [
    ['doc-check', 'Официальные документы'],
    ['users', 'Опытные преподаватели'],
    ['gear', 'Современное оборудование'],
    ['book', 'Практическое обучение'],
];
$image = (int) depo_opt('hero_image', 0);
?>
<section class="hero">
    <div class="container hero__grid">
        <div class="hero__content">
            <?php if ($eyebrow = depo_opt('hero_eyebrow')) : ?>
                <p class="eyebrow eyebrow--chip"><?php echo esc_html($eyebrow); ?></p>
            <?php endif; ?>
            <h1 class="hero__title"><?php echo $title_html; ?></h1>
            <p class="hero__lead"><?php echo esc_html(depo_opt('hero_subtitle', 'Профессиональная подготовка, переподготовка и повышение квалификации по рабочим профессиям в соответствии с действующими требованиями.')); ?></p>
            <div class="hero__actions">
                <a class="btn btn--accent btn--lg" href="<?php echo esc_url(get_post_type_archive_link('edu_program') ?: home_url('/programs/')); ?>">Выбрать программу<?php echo depo_icon('arrow-right'); ?></a>
                <?php echo depo_modal_button('consult', 'Получить консультацию', 'btn btn--outline btn--lg'); ?>
            </div>
            <ul class="hero__features">
                <?php foreach ($features as [$icon, $label]) : ?>
                    <li><span class="hero__feature-icon"><?php echo depo_icon($icon); ?></span><?php echo esc_html($label); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="hero__media">
            <?php if ($image) : ?>
                <?php echo wp_get_attachment_image($image, 'depo-hero', false, ['class' => 'hero__img', 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => 'Обучение рабочим профессиям в учебном центре', 'sizes' => '(max-width: 1024px) 100vw, 640px']); ?>
            <?php else : ?>
                <div class="hero__placeholder" role="img" aria-label="Фотография специалиста на производстве будет добавлена">
                    <?php echo depo_logo('hero__logo'); ?>
                </div>
            <?php endif; ?>
            <div class="hero__badge">
                <span class="hero__badge-icon"><?php echo depo_icon('monitor'); ?></span>
                <span><?php echo esc_html(depo_opt('hero_badge', 'Практическое обучение на современном оборудовании')); ?></span>
            </div>
        </div>
    </div>
</section>
