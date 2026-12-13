<?php
if (!defined('ABSPATH')) {
    exit;
}
$types = function_exists('depo_form_types') ? depo_form_types() : [];
?>
<div class="search-overlay" data-search hidden>
    <div class="container">
        <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="search-form">
            <label class="sr-only" for="site-search">Поиск по сайту</label>
            <?php echo depo_icon('search'); ?>
            <input id="site-search" type="search" name="s" placeholder="Например: сварщик, электромонтер…" autocomplete="off">
            <button class="btn btn--accent" type="submit">Найти</button>
            <button type="button" class="icon-btn" data-search-close aria-label="Закрыть поиск"><?php echo depo_icon('close'); ?></button>
        </form>
    </div>
</div>

<?php get_template_part('template-parts/a11y-panel'); ?>

<?php if ($types) : ?>
<dialog class="modal" id="depo-modal" aria-labelledby="depo-modal-title">
    <div class="modal__box">
        <button type="button" class="modal__close icon-btn" data-modal-close aria-label="Закрыть"><?php echo depo_icon('close'); ?></button>
        <?php foreach (['consult', 'callback', 'question', 'enroll', 'review'] as $type) : ?>
            <div class="modal__pane" data-modal-pane="<?php echo esc_attr($type); ?>" hidden>
                <p class="modal__title" id="depo-modal-title-<?php echo esc_attr($type); ?>"><?php echo esc_html($types[$type]['title']); ?></p>
                <p class="modal__lead">
                    <?php
                    echo esc_html([
                        'consult' => 'Оставьте контакты — специалист поможет подобрать программу и расскажет об условиях обучения.',
                        'callback' => 'Перезвоним в рабочее время и ответим на вопросы.',
                        'question' => 'Напишите вопрос — ответим по телефону или на почту.',
                        'enroll' => 'Оставьте заявку на обучение — уточним даты ближайшей группы и документы.',
                        'review' => 'Расскажите о своем опыте обучения. Отзыв появится на сайте после проверки.',
                    ][$type]);
                    ?>
                </p>
                <?php echo depo_render_form($type); ?>
            </div>
        <?php endforeach; ?>
    </div>
</dialog>
<?php endif; ?>
