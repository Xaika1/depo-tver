<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_cab_mail(string $to, string $subject, array $lines): bool
{
    $brand = function_exists('depo_opt') ? depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ') : get_bloginfo('name');
    $lines[] = '';
    $lines[] = '—';
    $lines[] = 'Учебный центр ' . $brand;
    $lines[] = 'Личный кабинет: ' . depo_cab_url();
    return wp_mail($to, '[' . $brand . '] ' . $subject, implode("\n", $lines));
}

function depo_cab_staff_email(): string
{
    return (string) depo_opt('notify_email', depo_opt('email', get_option('admin_email')));
}

function depo_cab_wants_mail(int $user_id): bool
{
    $v = get_user_meta($user_id, 'notify_email', true);
    return $v === '' || (int) $v === 1;
}

add_action('depo_cab_registered', function ($user_id) {
    $u = get_userdata($user_id);
    depo_cab_mail($u->user_email, 'Регистрация в личном кабинете', [
        'Здравствуйте, ' . $u->first_name . '!',
        '',
        'Вы зарегистрировались в личном кабинете слушателя.',
        'Логин для входа — ваш email: ' . $u->user_email,
        'В кабинете можно подать заявку на обучение, следить за её статусом, загрузить документы и получать учебные материалы.',
    ]);
    depo_cab_mail(depo_cab_staff_email(), 'Новый слушатель: ' . depo_cab_full_name($user_id), [
        'Зарегистрирован новый слушатель.',
        'ФИО: ' . depo_cab_full_name($user_id),
        'Телефон: ' . get_user_meta($user_id, 'phone', true),
        'Email: ' . $u->user_email,
        'Карточка: ' . admin_url('user-edit.php?user_id=' . $user_id),
    ]);
});

add_action('depo_cab_enrollment_created', function ($id, $user_id, $program_id) {
    $u = get_userdata($user_id);
    depo_cab_mail(depo_cab_staff_email(), 'Заявка из личного кабинета: ' . get_the_title($program_id), [
        'Слушатель: ' . depo_cab_full_name($user_id),
        'Телефон: ' . get_user_meta($user_id, 'phone', true),
        'Email: ' . $u->user_email,
        'Программа: ' . get_the_title($program_id),
        'Комментарий: ' . (get_post_meta($id, 'comment', true) ?: '—'),
        'Заявка: ' . admin_url('post.php?post=' . $id . '&action=edit'),
    ]);
}, 10, 3);

add_action('depo_cab_status_changed', function ($id, $status, $old) {
    $user_id = (int) get_post_meta($id, 'user_id', true);
    if (!$user_id || $status === 'cancelled' || !depo_cab_wants_mail($user_id)) {
        if ($status === 'cancelled') {
            depo_cab_mail(depo_cab_staff_email(), 'Слушатель отозвал заявку', [get_post_field('post_title', $id), admin_url('post.php?post=' . $id . '&action=edit')]);
        }
        return;
    }
    $u = get_userdata($user_id);
    $lines = [
        'Здравствуйте, ' . $u->first_name . '!',
        '',
        'Статус вашей заявки на программу «' . get_the_title((int) get_post_meta($id, 'program_id', true)) . '» изменён: ' . depo_cab_status_label($status) . '.',
    ];
    if ($note = get_post_meta($id, 'admin_note', true)) {
        $lines[] = 'Комментарий учебного центра: ' . $note;
    }
    $lines[] = 'Подробности — в личном кабинете: ' . depo_cab_url('applications');
    depo_cab_mail($u->user_email, 'Статус заявки: ' . depo_cab_status_label($status), $lines);
}, 10, 3);

add_action('depo_cab_file_uploaded', function ($id, $user_id) {
    depo_cab_mail(depo_cab_staff_email(), 'Слушатель загрузил документ', [
        depo_cab_full_name($user_id) . ' — ' . (depo_cab_student_file_kinds()[get_post_meta($id, 'kind', true)] ?? 'документ'),
        'Проверить: ' . admin_url('admin.php?page=depo-students&student=' . $user_id),
    ]);
}, 10, 2);

add_action('depo_cab_privacy_request', function ($request_id, $type, $user_id) {
    depo_cab_mail(depo_cab_staff_email(), $type === 'erase' ? 'Запрос на удаление персональных данных' : 'Запрос на выгрузку персональных данных', [
        'Слушатель: ' . depo_cab_full_name($user_id) . ' (' . get_userdata($user_id)->user_email . ')',
        'Обработайте запрос в разделе «Инструменты → ' . ($type === 'erase' ? 'Удалить' : 'Экспорт') . ' персональных данных»:',
        admin_url($type === 'erase' ? 'erase-personal-data.php' : 'export-personal-data.php'),
        'Срок ответа по 152-ФЗ — не более 10 рабочих дней.',
    ]);
}, 10, 3);

function depo_cab_notify_material(int $material_id): void
{
    if (get_post_meta($material_id, 'notified', true) || get_post_status($material_id) !== 'publish') {
        return;
    }
    update_post_meta($material_id, 'notified', current_time('mysql'));
    $owner = (int) get_post_meta($material_id, 'user_id', true);
    $users = [];
    if ($owner) {
        $users = [$owner];
    } else {
        foreach ((array) get_post_meta($material_id, 'program_ids', true) as $pid) {
            $enrollments = get_posts([
                'post_type' => 'depo_enrollment',
                'post_status' => 'private',
                'posts_per_page' => 500,
                'fields' => 'ids',
                'meta_query' => [
                    ['key' => 'program_id', 'value' => (int) $pid, 'type' => 'NUMERIC'],
                    ['key' => 'status', 'value' => ['accepted', 'studying'], 'compare' => 'IN'],
                ],
            ]);
            foreach ($enrollments as $eid) {
                $users[] = (int) get_post_meta($eid, 'user_id', true);
            }
        }
    }
    foreach (array_unique(array_filter($users)) as $uid) {
        $u = get_userdata($uid);
        if ($u && depo_cab_wants_mail($uid)) {
            depo_cab_mail($u->user_email, 'Новый материал в личном кабинете', [
                'Здравствуйте, ' . $u->first_name . '!',
                'В личном кабинете размещён новый материал: «' . get_the_title($material_id) . '».',
                depo_cab_url('materials'),
            ]);
        }
    }
}
