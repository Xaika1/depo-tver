<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$base = get_post_type_archive_link('edu_program');
$filters = [
    'direction' => ['program_direction', 'Направление', 'Все направления'],
    'type' => ['program_type', 'Вид обучения', 'Все виды'],
    'form' => ['program_form', 'Форма обучения', 'Все формы'],
];
$current = [];
foreach ($filters as $param => [$tax]) {
    $current[$param] = isset($_GET[$param]) ? sanitize_title(wp_unslash($_GET[$param])) : '';
}
if (is_tax()) {
    $term = get_queried_object();
    $map = array_flip(array_map(fn($f) => $f[0], $filters));
    if (isset($map[$term->taxonomy])) {
        $current[$map[$term->taxonomy]] = $term->slug;
    }
}
$q = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
global $wp_query;
$title = is_tax() ? single_term_title('', false) : 'Каталог образовательных программ';
?>
<main id="content" class="site-main">
    <?php depo_page_hero($title, 'Профессиональное обучение, переподготовка и повышение квалификации по рабочим профессиям в Твери и Тверской области.'); ?>
    <section class="section section--tight">
        <div class="container">
            <form class="catalog-filter card" method="get" action="<?php echo esc_url($base); ?>" data-catalog-filter role="search" aria-label="Поиск и фильтр программ">
                <div class="field field--search">
                    <label for="catalog-q">Поиск по названию профессии</label>
                    <div class="input-icon">
                        <?php echo depo_icon('search'); ?>
                        <input id="catalog-q" type="search" name="q" value="<?php echo esc_attr($q); ?>" placeholder="Например: сварщик">
                    </div>
                </div>
                <?php foreach ($filters as $param => [$tax, $label, $all]) :
                    $terms = get_terms(['taxonomy' => $tax, 'hide_empty' => true]);
                    if (is_wp_error($terms) || !$terms) {
                        continue;
                    }
                    ?>
                    <div class="field">
                        <label for="catalog-<?php echo esc_attr($param); ?>"><?php echo esc_html($label); ?></label>
                        <select id="catalog-<?php echo esc_attr($param); ?>" name="<?php echo esc_attr($param); ?>">
                            <option value=""><?php echo esc_html($all); ?></option>
                            <?php foreach ($terms as $t) : ?>
                                <option value="<?php echo esc_attr($t->slug); ?>" <?php selected($current[$param], $t->slug); ?>><?php echo esc_html($t->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
                <div class="catalog-filter__actions">
                    <button class="btn btn--primary" type="submit"><?php echo depo_icon('filter'); ?>Показать</button>
                    <?php if ($q || array_filter($current)) : ?>
                        <a class="btn btn--ghost" href="<?php echo esc_url($base); ?>">Сбросить</a>
                    <?php endif; ?>
                </div>
            </form>

            <p class="catalog-count" role="status"><?php echo esc_html(sprintf('Найдено программ: %d', (int) $wp_query->found_posts)); ?></p>

            <?php if (have_posts()) : ?>
                <div class="cards-grid cards-grid--3" data-load-more-list>
                    <?php
                    while (have_posts()) {
                        the_post();
                        get_template_part('template-parts/card-program', null, ['excerpt' => true]);
                    }
                    ?>
                </div>
                <?php
                $next = get_next_posts_page_link();
                if ($wp_query->max_num_pages > max(1, (int) get_query_var('paged'))) :
                    ?>
                    <div class="load-more">
                        <a class="btn btn--outline" href="<?php echo esc_url($next); ?>" data-load-more>Показать еще</a>
                    </div>
                <?php endif; ?>
                <noscript><?php depo_pagination(); ?></noscript>
            <?php else : ?>
                <div class="empty-state card">
                    <?php echo depo_icon('search'); ?>
                    <p>По вашему запросу программ не найдено. Попробуйте изменить условия или получите консультацию — подберем подходящее обучение.</p>
                    <?php echo depo_modal_button('consult', 'Получить консультацию'); ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php get_template_part('template-parts/home/cta'); ?>
</main>
<?php
get_footer();
