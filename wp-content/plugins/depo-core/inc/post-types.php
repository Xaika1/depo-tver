<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_labels(string $one, string $many, string $gen_many, string $acc_one, string $new = 'Добавить'): array
{
    return [
        'name' => $many,
        'singular_name' => $one,
        'menu_name' => $many,
        'add_new' => $new,
        'add_new_item' => $new . ' ' . mb_strtolower($acc_one),
        'edit_item' => 'Редактировать ' . mb_strtolower($acc_one),
        'new_item' => $one,
        'view_item' => 'Просмотреть',
        'view_items' => 'Просмотреть ' . mb_strtolower($many),
        'search_items' => 'Поиск',
        'not_found' => 'Не найдено',
        'not_found_in_trash' => 'В корзине пусто',
        'all_items' => 'Все ' . mb_strtolower($many),
        'archives' => $many,
        'items_list' => 'Список ' . mb_strtolower($gen_many),
    ];
}

function depo_register_post_types(): void
{
    register_post_type('edu_program', [
        'labels' => depo_labels('Программа', 'Программы обучения', 'программ', 'программу'),
        'public' => true,
        'has_archive' => 'programs',
        'rewrite' => ['slug' => 'programs', 'with_front' => false],
        'menu_icon' => 'dashicons-welcome-learn-more',
        'menu_position' => 5,
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions'],
        'show_in_rest' => true,
    ]);

    register_post_type('teacher', [
        'labels' => depo_labels('Преподаватель', 'Преподаватели', 'преподавателей', 'преподавателя'),
        'public' => true,
        'has_archive' => 'teachers',
        'rewrite' => ['slug' => 'teachers', 'with_front' => false],
        'menu_icon' => 'dashicons-groups',
        'menu_position' => 6,
        'supports' => ['title', 'editor', 'thumbnail', 'page-attributes'],
        'show_in_rest' => true,
        'exclude_from_search' => true,
    ]);

    register_post_type('edu_document', [
        'labels' => depo_labels('Документ', 'Документы', 'документов', 'документ'),
        'public' => true,
        'has_archive' => 'documents',
        'rewrite' => ['slug' => 'documents', 'with_front' => false],
        'menu_icon' => 'dashicons-media-document',
        'menu_position' => 7,
        'supports' => ['title', 'excerpt', 'thumbnail', 'page-attributes'],
        'show_in_rest' => true,
    ]);

    register_post_type('review', [
        'labels' => depo_labels('Отзыв', 'Отзывы', 'отзывов', 'отзыв'),
        'public' => true,
        'publicly_queryable' => true,
        'has_archive' => 'reviews',
        'rewrite' => ['slug' => 'reviews', 'with_front' => false],
        'menu_icon' => 'dashicons-format-quote',
        'menu_position' => 8,
        'supports' => ['title', 'editor', 'thumbnail'],
        'show_in_rest' => true,
        'exclude_from_search' => true,
    ]);

    register_post_type('depo_lead', [
        'labels' => depo_labels('Заявка', 'Заявки', 'заявок', 'заявку'),
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_icon' => 'dashicons-email-alt',
        'menu_position' => 4,
        'supports' => ['title'],
        'capability_type' => 'post',
        'capabilities' => ['create_posts' => 'do_not_allow'],
        'map_meta_cap' => true,
    ]);

    register_taxonomy('program_direction', ['edu_program'], [
        'labels' => ['name' => 'Направления', 'singular_name' => 'Направление', 'add_new_item' => 'Добавить направление', 'menu_name' => 'Направления'],
        'hierarchical' => true,
        'public' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'rewrite' => ['slug' => 'programs/direction', 'with_front' => false],
    ]);

    register_taxonomy('program_type', ['edu_program'], [
        'labels' => ['name' => 'Виды обучения', 'singular_name' => 'Вид обучения', 'add_new_item' => 'Добавить вид обучения', 'menu_name' => 'Виды обучения'],
        'hierarchical' => true,
        'public' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'rewrite' => ['slug' => 'programs/type', 'with_front' => false],
    ]);

    register_taxonomy('program_form', ['edu_program'], [
        'labels' => ['name' => 'Формы обучения', 'singular_name' => 'Форма обучения', 'add_new_item' => 'Добавить форму обучения', 'menu_name' => 'Формы обучения'],
        'hierarchical' => true,
        'public' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'rewrite' => ['slug' => 'programs/form', 'with_front' => false],
    ]);

    register_taxonomy('doc_category', ['edu_document'], [
        'labels' => ['name' => 'Категории документов', 'singular_name' => 'Категория', 'add_new_item' => 'Добавить категорию', 'menu_name' => 'Категории'],
        'hierarchical' => true,
        'public' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'rewrite' => ['slug' => 'documents/category', 'with_front' => false],
    ]);
}
add_action('init', 'depo_register_post_types', 5);

add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() || !$q->is_main_query()) {
        return;
    }
    if ($q->is_post_type_archive('edu_program') || $q->is_tax(['program_direction', 'program_type', 'program_form'])) {
        $q->set('posts_per_page', 9);
        $q->set('orderby', ['menu_order' => 'ASC', 'title' => 'ASC']);
        $tax_query = [];
        foreach (['direction' => 'program_direction', 'type' => 'program_type', 'form' => 'program_form'] as $param => $tax) {
            if (!empty($_GET[$param])) {
                $tax_query[] = ['taxonomy' => $tax, 'field' => 'slug', 'terms' => sanitize_title(wp_unslash($_GET[$param]))];
            }
        }
        if ($tax_query) {
            $q->set('tax_query', array_merge(['relation' => 'AND'], $tax_query));
        }
        if (!empty($_GET['q'])) {
            $q->set('s', sanitize_text_field(wp_unslash($_GET['q'])));
        }
    }
    if ($q->is_post_type_archive('edu_document') || $q->is_tax('doc_category')) {
        $q->set('posts_per_page', -1);
        $q->set('orderby', ['menu_order' => 'ASC', 'title' => 'ASC']);
    }
    if ($q->is_post_type_archive('teacher')) {
        $q->set('posts_per_page', -1);
        $q->set('orderby', ['menu_order' => 'ASC', 'title' => 'ASC']);
    }
    if ($q->is_post_type_archive('review')) {
        $q->set('posts_per_page', 12);
    }
    if ($q->is_search() && empty($q->get('post_type'))) {
        $q->set('post_type', ['edu_program', 'post', 'page', 'edu_document']);
    }
});

add_action('template_redirect', function () {
    if (is_singular('review')) {
        wp_safe_redirect(get_post_type_archive_link('review'), 301);
        exit;
    }
});
