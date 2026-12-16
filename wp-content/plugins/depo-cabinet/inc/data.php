<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_cab_caps(): array
{
    $caps = [];
    foreach (['edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts'] as $cap) {
        $caps[$cap] = DEPO_CAB_CAP;
    }
    return $caps;
}

function depo_cab_register_types(): void
{
    $base = [
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => 'depo-students',
        'show_in_rest' => false,
        'exclude_from_search' => true,
        'capabilities' => depo_cab_caps(),
        'map_meta_cap' => false,
        'rewrite' => false,
        'query_var' => false,
    ];

    register_post_type('depo_enrollment', $base + [
        'labels' => ['all_items' => 'Заявки на обучение'] + depo_labels('Заявка на обучение', 'Заявки на обучение', 'заявок', 'заявку'),
        'supports' => ['title'],
    ]);
    register_post_type('depo_material', $base + [
        'labels' => ['all_items' => 'Учебные материалы'] + depo_labels('Учебный материал', 'Учебные материалы', 'материалов', 'материал'),
        'supports' => ['title', 'editor'],
    ]);
    register_post_type('depo_student_file', $base + [
        'labels' => ['all_items' => 'Документы слушателей'] + depo_labels('Документ слушателя', 'Документы слушателей', 'документов', 'документ'),
        'supports' => ['title'],
    ]);
}
add_action('init', 'depo_cab_register_types', 6);

function depo_cab_enrollment_statuses(): array
{
    return [
        'new' => 'Подана',
        'review' => 'На рассмотрении',
        'accepted' => 'Зачислен(а) в группу',
        'studying' => 'Идёт обучение',
        'completed' => 'Обучение завершено',
        'rejected' => 'Отклонена',
        'cancelled' => 'Отозвана слушателем',
    ];
}

function depo_cab_active_statuses(): array
{
    return ['accepted', 'studying', 'completed'];
}

function depo_cab_material_kinds(): array
{
    return [
        'lecture' => 'Учебный материал',
        'schedule' => 'Расписание',
        'test' => 'Задания и тесты',
        'contract' => 'Договор и документы на оплату',
        'certificate' => 'Документ об обучении',
        'other' => 'Прочее',
    ];
}

function depo_cab_student_file_kinds(): array
{
    return [
        'passport' => 'Паспорт (страница с фотографией)',
        'snils' => 'СНИЛС',
        'education' => 'Документ об образовании',
        'medical' => 'Медицинская справка',
        'photo' => 'Фотография 3×4',
        'other' => 'Другой документ',
    ];
}

function depo_cab_file_review_statuses(): array
{
    return ['new' => 'На проверке', 'accepted' => 'Принят', 'rejected' => 'Нужно заменить'];
}

function depo_cab_status_label(string $status): string
{
    return depo_cab_enrollment_statuses()[$status] ?? $status;
}

function depo_cab_user_enrollments(int $user_id, array $statuses = []): array
{
    $args = [
        'post_type' => 'depo_enrollment',
        'post_status' => 'private',
        'posts_per_page' => 100,
        'orderby' => 'date',
        'order' => 'DESC',
        'meta_query' => [['key' => 'user_id', 'value' => $user_id, 'type' => 'NUMERIC']],
        'no_found_rows' => true,
    ];
    if ($statuses) {
        $args['meta_query'][] = ['key' => 'status', 'value' => $statuses, 'compare' => 'IN'];
    }
    return get_posts($args);
}

function depo_cab_user_program_ids(int $user_id, ?array $statuses = null): array
{
    $ids = [];
    foreach (depo_cab_user_enrollments($user_id, $statuses ?? depo_cab_active_statuses()) as $e) {
        $ids[] = (int) get_post_meta($e->ID, 'program_id', true);
    }
    return array_values(array_unique(array_filter($ids)));
}

function depo_cab_has_open_enrollment(int $user_id, int $program_id): bool
{
    foreach (depo_cab_user_enrollments($user_id, ['new', 'review', 'accepted', 'studying']) as $e) {
        if ((int) get_post_meta($e->ID, 'program_id', true) === $program_id) {
            return true;
        }
    }
    return false;
}

function depo_cab_create_enrollment(int $user_id, int $program_id, string $comment = '', string $source = 'cabinet'): int
{
    $user = get_userdata($user_id);
    if (!$user || get_post_type($program_id) !== 'edu_program') {
        return 0;
    }
    $id = wp_insert_post([
        'post_type' => 'depo_enrollment',
        'post_status' => 'private',
        'post_title' => sprintf('%s — %s', depo_cab_full_name($user_id), get_the_title($program_id)),
        'post_author' => $user_id,
    ]);
    if (!$id || is_wp_error($id)) {
        return 0;
    }
    foreach (['user_id' => $user_id, 'program_id' => $program_id, 'status' => 'new', 'comment' => $comment, 'source' => $source, 'progress' => 0] as $k => $v) {
        update_post_meta($id, $k, $v);
    }
    depo_cab_log_status($id, 'new', $user_id);
    do_action('depo_cab_enrollment_created', $id, $user_id, $program_id);
    return (int) $id;
}

function depo_cab_set_status(int $enrollment_id, string $status, int $by = 0): bool
{
    if (!isset(depo_cab_enrollment_statuses()[$status]) || get_post_type($enrollment_id) !== 'depo_enrollment') {
        return false;
    }
    $old = (string) get_post_meta($enrollment_id, 'status', true);
    if ($old === $status) {
        return false;
    }
    update_post_meta($enrollment_id, 'status', $status);
    if ($status === 'completed') {
        update_post_meta($enrollment_id, 'progress', 100);
    }
    depo_cab_log_status($enrollment_id, $status, $by ?: get_current_user_id());
    do_action('depo_cab_status_changed', $enrollment_id, $status, $old);
    return true;
}

function depo_cab_log_status(int $enrollment_id, string $status, int $by): void
{
    $log = get_post_meta($enrollment_id, 'history', true);
    $log = is_array($log) ? $log : [];
    $log[] = ['time' => current_time('mysql'), 'status' => $status, 'by' => $by];
    update_post_meta($enrollment_id, 'history', $log);
}

function depo_cab_full_name(int $user_id): string
{
    $u = get_userdata($user_id);
    if (!$u) {
        return '';
    }
    $name = trim(implode(' ', array_filter([$u->last_name, $u->first_name, get_user_meta($user_id, 'middle_name', true)])));
    return $name ?: $u->display_name;
}

function depo_cab_user_materials(int $user_id): array
{
    $programs = depo_cab_user_program_ids($user_id);
    $clauses = ['relation' => 'OR', ['key' => 'user_id', 'value' => $user_id, 'type' => 'NUMERIC']];
    foreach ($programs as $pid) {
        $clauses[] = [
            'relation' => 'AND',
            ['key' => 'program_ids', 'value' => '"' . $pid . '"', 'compare' => 'LIKE'],
            ['relation' => 'OR', ['key' => 'user_id', 'compare' => 'NOT EXISTS'], ['key' => 'user_id', 'value' => 0, 'type' => 'NUMERIC']],
        ];
    }
    return get_posts([
        'post_type' => 'depo_material',
        'post_status' => 'publish',
        'posts_per_page' => 200,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'DESC'],
        'meta_query' => $clauses,
        'no_found_rows' => true,
    ]);
}

function depo_cab_user_can_material(int $user_id, int $material_id): bool
{
    if (get_post_type($material_id) !== 'depo_material' || get_post_status($material_id) !== 'publish') {
        return false;
    }
    $owner = (int) get_post_meta($material_id, 'user_id', true);
    if ($owner) {
        return $owner === $user_id;
    }
    $programs = array_map('intval', (array) get_post_meta($material_id, 'program_ids', true));
    return (bool) array_intersect($programs, depo_cab_user_program_ids($user_id));
}

function depo_cab_user_files(int $user_id): array
{
    return get_posts([
        'post_type' => 'depo_student_file',
        'post_status' => 'private',
        'posts_per_page' => 100,
        'meta_query' => [['key' => 'user_id', 'value' => $user_id, 'type' => 'NUMERIC']],
        'no_found_rows' => true,
    ]);
}

function depo_cab_programs_list(): array
{
    return get_posts([
        'post_type' => 'edu_program',
        'post_status' => 'publish',
        'numberposts' => 200,
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
    ]);
}
