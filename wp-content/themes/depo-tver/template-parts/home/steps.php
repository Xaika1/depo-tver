<?php
if (!defined('ABSPATH')) {
    exit;
}
$steps = [
    ['doc', 'Выбор программы', 'Подберем программу под ваши цели и уровень подготовки.'],
    ['doc-check', 'Заключение договора', 'Оформляем договор и согласовываем график обучения.'],
    ['cap', 'Прохождение обучения', 'Теория и практика под руководством опытных преподавателей.'],
    ['clipboard', 'Итоговая аттестация', 'Проверка знаний и практических навыков.'],
    ['award', 'Получение документов', 'Выдача документа установленного образца.'],
];
?>
<section class="section section--tint">
    <div class="container">
        <?php depo_section_head('Как проходит обучение', 'Этапы обучения'); ?>
        <ol class="steps">
            <?php foreach ($steps as $i => [$icon, $title, $text]) : ?>
                <li class="step">
                    <div class="step__head">
                        <span class="step__num"><?php echo sprintf('%02d', $i + 1); ?></span>
                        <span class="step__icon"><?php echo depo_icon($icon); ?></span>
                    </div>
                    <h3 class="step__title"><?php echo esc_html($title); ?></h3>
                    <p class="step__text"><?php echo esc_html($text); ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
