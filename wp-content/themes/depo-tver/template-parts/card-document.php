<?php
if (!defined('ABSPATH')) {
    exit;
}
$id = get_the_ID();
$link = depo_doc_link($id);
$number = (string) depo_meta('doc_number', $id);
$approved = function_exists('depo_date') ? depo_date(depo_meta('approved_date', $id)) : '';
$updated = function_exists('depo_date') ? depo_date(depo_meta('updated_date', $id)) : '';
?>
<article class="doc-row">
    <span class="doc-row__icon"><?php echo depo_icon('doc'); ?><?php if ($link) : ?><small><?php echo esc_html($link['ext']); ?></small><?php endif; ?></span>
    <div class="doc-row__body">
        <h3 class="doc-row__title">
            <?php if ($link) : ?>
                <a href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener"><?php the_title(); ?></a>
            <?php else : ?>
                <?php the_title(); ?>
            <?php endif; ?>
        </h3>
        <p class="doc-row__meta">
            <?php if ($number) : ?><span>№ <?php echo esc_html($number); ?></span><?php endif; ?>
            <?php if ($approved) : ?><span>Утвержден: <?php echo esc_html($approved); ?></span><?php endif; ?>
            <?php if ($updated) : ?><span>Обновлен: <?php echo esc_html($updated); ?></span><?php endif; ?>
            <?php if (!empty($link['size'])) : ?><span><?php echo esc_html($link['size']); ?></span><?php endif; ?>
            <?php if (!$link) : ?><span class="muted">Файл будет размещен</span><?php endif; ?>
        </p>
    </div>
    <?php if ($link) : ?>
        <div class="doc-row__actions">
            <a class="btn btn--outline btn--sm" href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener"><?php echo depo_icon('eye'); ?>Открыть</a>
            <?php if ($link['ext'] !== 'Ссылка') : ?>
                <a class="btn btn--ghost btn--sm" href="<?php echo esc_url($link['url']); ?>" download><?php echo depo_icon('download'); ?>Скачать</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</article>
