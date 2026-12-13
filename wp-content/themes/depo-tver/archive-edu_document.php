<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$groups = [];
while (have_posts()) {
    the_post();
    $terms = get_the_terms(get_the_ID(), 'doc_category');
    $term = ($terms && !is_wp_error($terms)) ? $terms[0] : null;
    $key = $term ? $term->term_id : 0;
    if (!isset($groups[$key])) {
        $groups[$key] = ['term' => $term, 'ids' => []];
    }
    $groups[$key]['ids'][] = get_the_ID();
}
uasort($groups, function ($a, $b) {
    if (!$a['term']) {
        return 1;
    }
    if (!$b['term']) {
        return -1;
    }
    $oa = (int) get_term_meta($a['term']->term_id, 'order', true);
    $ob = (int) get_term_meta($b['term']->term_id, 'order', true);
    return $oa <=> $ob ?: strcmp($a['term']->name, $b['term']->name);
});
$title = is_tax() ? single_term_title('', false) : 'Документы';
?>
<main id="content" class="site-main">
    <?php depo_page_hero($title, 'Лицензия, образовательные программы, локальные акты и другие документы учебного центра. Документы открываются без регистрации и доступны для скачивания.'); ?>
    <section class="section section--tight">
        <div class="container docs-layout">
            <?php if (count($groups) > 1) : ?>
                <nav class="docs-toc card" aria-label="Категории документов">
                    <p class="footer-title">Категории</p>
                    <ul>
                        <?php foreach ($groups as $key => $g) : ?>
                            <li><a href="#cat-<?php echo (int) $key; ?>"><?php echo esc_html($g['term'] ? $g['term']->name : 'Прочие документы'); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                    <a class="link-more link-more--sm" href="<?php echo esc_url(home_url('/sveden/')); ?>">Сведения об образовательной организации<?php echo depo_icon('arrow-right'); ?></a>
                </nav>
            <?php endif; ?>
            <div class="docs-groups">
                <?php if (!$groups) : ?>
                    <div class="empty-state card"><p>Документы будут опубликованы в ближайшее время.</p></div>
                <?php endif; ?>
                <?php foreach ($groups as $key => $g) : ?>
                    <section class="docs-group" id="cat-<?php echo (int) $key; ?>">
                        <h2 class="docs-group__title"><?php echo esc_html($g['term'] ? $g['term']->name : 'Прочие документы'); ?></h2>
                        <div class="card docs-group__list">
                            <?php
                            global $post;
                            foreach ($g['ids'] as $doc_id) {
                                $post = get_post($doc_id);
                                setup_postdata($post);
                                get_template_part('template-parts/card-document');
                            }
                            wp_reset_postdata();
                            ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>
<?php
get_footer();
