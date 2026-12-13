<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="a11y-panel" id="a11y-panel" role="region" aria-label="Настройки версии для слабовидящих" hidden>
    <div class="container a11y-panel__inner">
        <div class="a11y-group" role="group" aria-label="Размер шрифта">
            <span class="a11y-group__label">Шрифт</span>
            <button type="button" data-a11y="fs" data-value="1" aria-label="Обычный размер шрифта">A</button>
            <button type="button" data-a11y="fs" data-value="2" aria-label="Увеличенный размер шрифта" class="a11y-fs2">A</button>
            <button type="button" data-a11y="fs" data-value="3" aria-label="Крупный размер шрифта" class="a11y-fs3">A</button>
        </div>
        <div class="a11y-group" role="group" aria-label="Цветовая схема">
            <span class="a11y-group__label">Цвет</span>
            <button type="button" data-a11y="c" data-value="wb" class="a11y-c a11y-c--wb" aria-label="Черным по белому">Ц</button>
            <button type="button" data-a11y="c" data-value="bw" class="a11y-c a11y-c--bw" aria-label="Белым по черному">Ц</button>
            <button type="button" data-a11y="c" data-value="blue" class="a11y-c a11y-c--blue" aria-label="Темно-синим по голубому">Ц</button>
            <button type="button" data-a11y="c" data-value="brown" class="a11y-c a11y-c--brown" aria-label="Коричневым по бежевому">Ц</button>
        </div>
        <div class="a11y-group" role="group" aria-label="Межстрочный интервал">
            <span class="a11y-group__label">Интервал</span>
            <button type="button" data-a11y="lh" data-value="1" aria-label="Обычный интервал">1</button>
            <button type="button" data-a11y="lh" data-value="2" aria-label="Увеличенный интервал">1.5</button>
            <button type="button" data-a11y="lh" data-value="3" aria-label="Большой интервал">2</button>
        </div>
        <div class="a11y-group" role="group" aria-label="Изображения">
            <span class="a11y-group__label">Изображения</span>
            <button type="button" data-a11y="img" data-value="1">Вкл</button>
            <button type="button" data-a11y="img" data-value="0">Выкл</button>
        </div>
        <button type="button" class="btn btn--outline a11y-reset" data-a11y-reset>Обычная версия</button>
    </div>
</div>
