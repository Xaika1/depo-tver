<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_icon(string $name, string $class = ''): string
{
    return '<svg class="icon icon--' . esc_attr($name) . ($class ? ' ' . esc_attr($class) : '') . '" aria-hidden="true" focusable="false"><use href="#i-' . esc_attr($name) . '"></use></svg>';
}

function depo_icon_sprite(): void
{
    $icons = [
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'chevron-left' => '<path d="M15 18l-6-6 6-6"/>',
        'chevron-right' => '<path d="M9 18l6-6-6-6"/>',
        'chevron-down' => '<path d="M6 9l6 6 6-6"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'doc' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'doc-check' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m9 15 2 2 4-4"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="7"/><path d="M12 2v3M12 19v3M4.93 4.93l2.12 2.12M16.95 16.95l2.12 2.12M2 12h3M19 12h3M4.93 19.07l2.12-2.12M16.95 7.05l2.12-2.12"/>',
        'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'book' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2zM22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'cap' => '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
        'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.48 12.89 17 22l-5-3-5 3 1.52-9.11"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'external' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'monitor' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'ruble' => '<path d="M7 21V3h7a5 5 0 0 1 0 10H5M5 17h10"/>',
        'filter' => '<path d="M22 3H2l8 9.46V19l4 2v-8.54z"/>',
        'flame' => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.07-2.14-.22-4.05 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.15.43-2.29 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
        'excavator' => '<path d="M2 17h11v-5H4zM6 12V9h4l3 3M13 12l4-6 4 3-2 3h-3"/><circle cx="5" cy="19.5" r="1.5"/><circle cx="10" cy="19.5" r="1.5"/>',
        'bolt' => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
        'hardhat' => '<path d="M2 18h20M4 18v-3a8 8 0 0 1 16 0v3M10 7V5h4v2M10 7v4M14 7v4"/>',
        'crane' => '<path d="M5 22V3h2v19M7 3h13l-3 4M7 7h10M17 7v6M15 13h4v3h-4zM2 22h8"/>',
        'quote' => '<path d="M3 21c3 0 7-1 7-8V5H3v7h4c0 4-2 6-4 6zM14 21c3 0 7-1 7-8V5h-7v7h4c0 4-2 6-4 6z"/>',
        'star' => '<path fill="currentColor" stroke="none" d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
        'vk' => '<path fill="currentColor" stroke="none" d="M12.8 18c-6.4 0-10-4.4-10.2-11.7h3.2c.1 5.4 2.5 7.6 4.3 8.1V6.3h3v4.6c1.8-.2 3.7-2.3 4.3-4.6h3c-.5 2.8-2.6 4.9-4.1 5.8 1.5.7 3.9 2.6 4.8 5.9h-3.3c-.7-2.2-2.5-3.9-4.7-4.2V18z"/>',
        'telegram' => '<path fill="currentColor" stroke="none" d="m21.9 4.3-3.3 15.5c-.2 1.1-.9 1.4-1.8.9l-5-3.7-2.4 2.3c-.3.3-.5.5-1 .5l.4-5.1 9.3-8.4c.4-.4-.1-.6-.6-.2L6 13.3l-5-1.6c-1.1-.3-1.1-1.1.2-1.6L20.5 2.7c.9-.3 1.7.2 1.4 1.6z"/>',
        'youtube' => '<path fill="currentColor" stroke="none" d="M22.5 7.2a2.8 2.8 0 0 0-2-2C18.7 4.7 12 4.7 12 4.7s-6.7 0-8.5.5a2.8 2.8 0 0 0-2 2C1 9 1 12 1 12s0 3 .5 4.8a2.8 2.8 0 0 0 2 2c1.8.5 8.5.5 8.5.5s6.7 0 8.5-.5a2.8 2.8 0 0 0 2-2c.5-1.8.5-4.8.5-4.8s0-3-.5-4.8zM9.8 15.3V8.7l5.7 3.3z"/>',
        'max' => '<path fill="currentColor" stroke="none" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm4.7 14h-2v-4.6L12 15l-2.7-3.6V16h-2V8h1.8l2.9 4 2.9-4h1.8z"/>',
    ];
    echo '<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">';
    foreach ($icons as $id => $paths) {
        echo '<symbol id="i-' . esc_attr($id) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</symbol>';
    }
    echo '</svg>';
}
add_action('wp_body_open', 'depo_icon_sprite', 1);

function depo_logo(string $class = 'site-logo', bool $eager = true): string
{
    $id = (int) depo_opt('logo', 0);
    $alt = depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ') . ' — учебный центр';
    if ($id) {
        return wp_get_attachment_image($id, 'medium', false, ['class' => $class, 'alt' => $alt, 'loading' => $eager ? 'eager' : 'lazy']);
    }
    $img = DEPO_THEME_URI . '/assets/img/';
    return sprintf(
        '<picture><source type="image/webp" srcset="%1$slogo-96.webp 96w, %1$slogo-192.webp 192w, %1$slogo-400.webp 400w" sizes="(max-width: 767px) 56px, 76px"><img class="%2$s" src="%1$slogo-192.png" srcset="%1$slogo-96.png 96w, %1$slogo-192.png 192w, %1$slogo-400.png 400w" sizes="(max-width: 767px) 56px, 76px" width="192" height="179" alt="%3$s" loading="%4$s" decoding="async"></picture>',
        esc_url($img), esc_attr($class), esc_attr($alt), $eager ? 'eager' : 'lazy'
    );
}

function depo_program_icon($post_id = null): string
{
    $icon = (string) depo_meta('icon', $post_id);
    return $icon ?: 'gear';
}

function depo_thumb(int $post_id, string $size = 'depo-card', string $icon = 'gear', array $attr = []): string
{
    if (has_post_thumbnail($post_id)) {
        return get_the_post_thumbnail($post_id, $size, $attr + ['loading' => 'lazy', 'decoding' => 'async']);
    }
    return '<div class="ph" role="img" aria-label="Изображение будет добавлено">' . depo_icon($icon) . '</div>';
}

function depo_image(int $id, string $size, string $icon = 'gear', array $attr = []): string
{
    if ($id && wp_attachment_is_image($id)) {
        return wp_get_attachment_image($id, $size, false, $attr + ['loading' => 'lazy', 'decoding' => 'async']);
    }
    return '<div class="ph" role="img" aria-label="Фотография будет добавлена">' . depo_icon($icon) . '</div>';
}

function depo_section_head(string $eyebrow, string $title, string $link = '', string $link_text = '', string $tag = 'h2'): void
{
    echo '<div class="section-head"><div>';
    if ($eyebrow) {
        echo '<p class="eyebrow">' . esc_html($eyebrow) . '</p>';
    }
    printf('<%1$s class="section-title">%2$s</%1$s>', $tag, esc_html($title));
    echo '</div>';
    if ($link) {
        echo '<a class="link-more" href="' . esc_url($link) . '">' . esc_html($link_text) . depo_icon('arrow-right') . '</a>';
    }
    echo '</div>';
}

function depo_breadcrumbs(): void
{
    if (is_front_page()) {
        return;
    }
    if (function_exists('rank_math_the_breadcrumbs') && apply_filters('depo_use_rankmath_breadcrumbs', false)) {
        rank_math_the_breadcrumbs();
        return;
    }
    $items = [['Главная', home_url('/')]];
    if (function_exists('depo_is_sveden') && depo_is_sveden()) {
        $section = depo_sveden_current();
        $items[] = ['Сведения об образовательной организации', $section ? depo_sveden_url() : ''];
        if ($section) {
            $items[] = [depo_sveden_title(), ''];
        }
    } elseif (function_exists('depo_is_cabinet') && depo_is_cabinet()) {
        $section = depo_cab_current();
        $items[] = ['Личный кабинет', $section !== '' && is_user_logged_in() ? depo_cab_url() : ''];
        if ($section !== '' && is_user_logged_in()) {
            $items[] = [depo_cab_title(), ''];
        }
    } elseif (is_singular('edu_program')) {
        $items[] = ['Обучение', get_post_type_archive_link('edu_program')];
        $terms = get_the_terms(get_the_ID(), 'program_direction');
        if ($terms && !is_wp_error($terms)) {
            $items[] = [$terms[0]->name, add_query_arg('direction', $terms[0]->slug, get_post_type_archive_link('edu_program'))];
        }
        $items[] = [get_the_title(), ''];
    } elseif (is_singular('edu_document')) {
        $items[] = ['Документы', get_post_type_archive_link('edu_document')];
        $items[] = [get_the_title(), ''];
    } elseif (is_singular('post')) {
        $news = (int) get_option('page_for_posts');
        $items[] = ['Новости', $news ? get_permalink($news) : home_url('/')];
        $items[] = [get_the_title(), ''];
    } elseif (is_page()) {
        foreach (array_reverse(get_post_ancestors(get_the_ID())) as $anc) {
            $items[] = [get_the_title($anc), get_permalink($anc)];
        }
        $items[] = [get_the_title(), ''];
    } elseif (is_tax()) {
        $term = get_queried_object();
        $tax = get_taxonomy($term->taxonomy);
        $pt = $tax->object_type[0] ?? '';
        if ($pt) {
            $items[] = [$pt === 'edu_program' ? 'Обучение' : (get_post_type_object($pt)->labels->name ?? ''), get_post_type_archive_link($pt)];
        }
        $items[] = [$term->name, ''];
    } elseif (is_post_type_archive()) {
        $items[] = [depo_archive_title(), ''];
    } elseif (is_home()) {
        $items[] = ['Новости', ''];
    } elseif (is_search()) {
        $items[] = ['Поиск', ''];
    } elseif (is_404()) {
        $items[] = ['Страница не найдена', ''];
    } elseif (is_archive()) {
        $items[] = [wp_strip_all_tags(get_the_archive_title()), ''];
    }

    $ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => []];
    echo '<nav class="breadcrumbs" aria-label="Хлебные крошки"><ol>';
    foreach ($items as $i => [$label, $url]) {
        $last = $i === count($items) - 1;
        echo '<li>';
        if ($url && !$last) {
            echo '<a href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
        } else {
            echo '<span' . ($last ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</span>';
        }
        echo '</li>';
        $entry = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label];
        if ($url) {
            $entry['item'] = $url;
        }
        $ld['itemListElement'][] = $entry;
    }
    echo '</ol></nav>';
    echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
}

function depo_archive_title(): string
{
    if (is_post_type_archive('edu_program')) {
        return 'Каталог образовательных программ';
    }
    if (is_post_type_archive('edu_document')) {
        return 'Документы';
    }
    if (is_post_type_archive('teacher')) {
        return 'Преподаватели';
    }
    if (is_post_type_archive('review')) {
        return 'Отзывы слушателей';
    }
    return wp_strip_all_tags(post_type_archive_title('', false) ?: get_the_archive_title());
}

function depo_page_hero(string $title, string $lead = ''): void
{
    echo '<section class="page-hero"><div class="container">';
    depo_breadcrumbs();
    echo '<h1 class="page-title">' . esc_html($title) . '</h1>';
    if ($lead) {
        echo '<p class="page-lead">' . esc_html($lead) . '</p>';
    }
    echo '</div></section>';
}

function depo_price($post_id = null): string
{
    $price = depo_meta('price', $post_id);
    if ($price === '' || $price === null || $price === false) {
        return '';
    }
    return number_format_i18n((float) $price) . ' ₽';
}

function depo_pagination(?WP_Query $q = null): void
{
    global $wp_query;
    $q = $q ?: $wp_query;
    if ($q->max_num_pages < 2) {
        return;
    }
    $links = paginate_links([
        'total' => $q->max_num_pages,
        'current' => max(1, (int) get_query_var('paged')),
        'prev_text' => depo_icon('chevron-left') . '<span class="sr-only">Назад</span>',
        'next_text' => depo_icon('chevron-right') . '<span class="sr-only">Вперед</span>',
        'type' => 'list',
    ]);
    echo '<nav class="pagination" aria-label="Страницы">' . $links . '</nav>';
}

function depo_doc_link(int $doc_id): array
{
    $file = get_post_meta($doc_id, 'file', true);
    $info = function_exists('depo_file_info') ? depo_file_info($file) : [];
    if (!$info && ($ext = get_post_meta($doc_id, 'external_url', true))) {
        $info = ['url' => $ext, 'ext' => 'Ссылка', 'size' => ''];
    }
    return $info;
}

function depo_legal_link(string $kind): string
{
    return function_exists('depo_legal_url') ? depo_legal_url($kind) : home_url('/');
}

function depo_modal_button(string $type, string $label, string $class = 'btn btn--accent', string $icon = ''): string
{
    return '<button type="button" class="' . esc_attr($class) . '" data-modal-open="' . esc_attr($type) . '">' . esc_html($label) . ($icon ? depo_icon($icon) : '') . '</button>';
}

function depo_socials(): string
{
    $out = '';
    foreach (['vk' => 'ВКонтакте', 'telegram' => 'Telegram', 'max' => 'MAX', 'youtube' => 'Видео'] as $k => $label) {
        $url = depo_opt('social_' . $k);
        if ($url) {
            $out .= '<a class="social" href="' . esc_url($url) . '" target="_blank" rel="noopener" aria-label="' . esc_attr($label) . '">' . depo_icon($k) . '</a>';
        }
    }
    return $out ? '<div class="socials">' . $out . '</div>' : '';
}

function depo_menu_fallback($args): void
{
    $items = [
        ['Главная', home_url('/')],
        ['Обучение', home_url('/programs/')],
        ['Сведения об образовательной организации', home_url('/sveden/')],
        ['Документы', home_url('/documents/')],
        ['О нас', home_url('/about/')],
        ['Контакты', home_url('/contacts/')],
    ];
    echo '<ul class="' . esc_attr($args['menu_class'] ?? 'menu') . '">';
    foreach ($items as [$label, $url]) {
        echo '<li class="menu-item"><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }
    echo '</ul>';
}

class Depo_Menu_Walker extends Walker_Nav_Menu
{
    public function start_lvl(&$output, $depth = 0, $args = null)
    {
        $output .= '<ul class="sub-menu">';
    }

    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
    {
        $classes = empty($item->classes) ? [] : (array) $item->classes;
        $has_children = in_array('menu-item-has-children', $classes, true);
        $class = implode(' ', array_map('sanitize_html_class', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args, $depth)));
        $output .= '<li class="' . esc_attr($class) . '">';
        $current = in_array('current-menu-item', $classes, true) ? ' aria-current="page"' : '';
        $output .= '<a href="' . esc_url($item->url) . '"' . $current . '>' . esc_html($item->title) . '</a>';
        if ($has_children) {
            $output .= '<button type="button" class="sub-toggle" aria-expanded="false" aria-label="Открыть подменю «' . esc_attr($item->title) . '»">' . depo_icon('chevron-down') . '</button>';
        }
    }
}
