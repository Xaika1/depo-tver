<?php
if (!defined('ABSPATH')) {
    exit;
}
$items = apply_filters('depo_advantages', [
    ['doc-check', 'Официальные документы', 'Выдача документов установленного образца по итогам обучения.'],
    ['wrench', 'Практическое обучение', 'Занятия на оборудовании и в условиях, приближенных к реальным.'],
    ['clock', 'Удобный формат', 'Очная, очно-заочная и дистанционная формы — в зависимости от программы.'],
    ['briefcase', 'Востребованные профессии', 'Программы по рабочим профессиям, нужным работодателям региона.'],
]);
?>
<section class="section section--tint">
    <div class="container">
        <?php depo_section_head('Почему выбирают нас', 'Преимущества обучения в ' . depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ')); ?>
        <div class="cards-grid cards-grid--4">
            <?php foreach ($items as [$icon, $title, $text]) : ?>
                <div class="card feature-card">
                    <span class="feature-card__icon"><?php echo depo_icon($icon); ?></span>
                    <div>
                        <h3 class="feature-card__title"><?php echo esc_html($title); ?></h3>
                        <p><?php echo esc_html($text); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
