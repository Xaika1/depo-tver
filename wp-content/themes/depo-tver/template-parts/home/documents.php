<?php
if (!defined('ABSPATH')) {
    exit;
}
$docs = get_posts([
    'post_type' => 'edu_document',
    'numberposts' => 4,
    'meta_key' => 'home_featured',
    'meta_value' => '1',
    'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
]);
$license = depo_opt('license_number');
$license_date = depo_opt('license_date');
$license_date = $license_date && function_exists('depo_date') ? depo_date($license_date) : $license_date;
$text = depo_opt('license_text');
if (!$text) {
    $text = $license
        ? 'Учебный центр осуществляет образовательную деятельность на основании лицензии № ' . $license . ($license_date ? ' от ' . $license_date : '') . '.'
        : 'Учебный центр осуществляет образовательную деятельность на основании лицензии. Сведения о лицензии, образовательные программы и локальные акты опубликованы в разделе документов.';
}
?>
<section class="section">
    <div class="container docs-block">
        <div class="docs-block__intro">
            <p class="eyebrow">Документы</p>
            <h2 class="section-title">Лицензия и основные документы</h2>
            <p><?php echo esc_html($text); ?></p>
            <a class="btn btn--primary" href="<?php echo esc_url(get_post_type_archive_link('edu_document') ?: home_url('/documents/')); ?>">Перейти к документам<?php echo depo_icon('arrow-right'); ?></a>
        </div>
        <?php if ($docs) : ?>
            <div class="docs-block__list">
                <?php foreach ($docs as $doc) :
                    $link = depo_doc_link($doc->ID);
                    $href = $link['url'] ?? get_permalink($doc);
                    ?>
                    <a class="doc-tile" href="<?php echo esc_url($href); ?>" <?php echo $link ? 'target="_blank" rel="noopener"' : ''; ?>>
                        <span class="doc-tile__sheet">
                            <?php if (has_post_thumbnail($doc)) : ?>
                                <?php echo get_the_post_thumbnail($doc, 'depo-card', ['alt' => '', 'loading' => 'lazy']); ?>
                            <?php else : ?>
                                <span class="doc-tile__lines" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span>
                                <?php echo depo_icon('doc'); ?>
                            <?php endif; ?>
                        </span>
                        <span class="doc-tile__title"><?php echo esc_html(get_the_title($doc)); ?></span>
                        <?php if ($link) : ?><span class="doc-tile__ext"><?php echo esc_html($link['ext']); ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
