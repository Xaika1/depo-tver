<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_cab_privacy_leads(string $email): array
{
    return get_posts([
        'post_type' => 'depo_lead',
        'post_status' => 'any',
        'posts_per_page' => 200,
        'meta_query' => [['key' => 'email', 'value' => $email]],
    ]);
}

add_filter('wp_privacy_personal_data_exporters', function ($exporters) {
    $exporters['depo-cabinet'] = [
        'exporter_friendly_name' => 'Личный кабинет слушателя',
        'callback' => function ($email) {
            $data = [];
            $user = get_user_by('email', $email);
            if ($user) {
                $data[] = [
                    'group_id' => 'depo-profile',
                    'group_label' => 'Профиль слушателя',
                    'item_id' => 'profile-' . $user->ID,
                    'data' => [
                        ['name' => 'ФИО', 'value' => depo_cab_full_name($user->ID)],
                        ['name' => 'Телефон', 'value' => (string) get_user_meta($user->ID, 'phone', true)],
                        ['name' => 'Email', 'value' => $user->user_email],
                        ['name' => 'Дата регистрации', 'value' => $user->user_registered],
                        ['name' => 'Согласие на обработку ПДн', 'value' => (string) get_user_meta($user->ID, 'consent_at', true)],
                    ],
                ];
                foreach (depo_cab_user_enrollments($user->ID) as $e) {
                    $data[] = [
                        'group_id' => 'depo-enrollments',
                        'group_label' => 'Заявки на обучение',
                        'item_id' => 'enrollment-' . $e->ID,
                        'data' => [
                            ['name' => 'Программа', 'value' => get_the_title((int) get_post_meta($e->ID, 'program_id', true))],
                            ['name' => 'Дата', 'value' => $e->post_date],
                            ['name' => 'Статус', 'value' => depo_cab_status_label((string) get_post_meta($e->ID, 'status', true))],
                            ['name' => 'Комментарий', 'value' => (string) get_post_meta($e->ID, 'comment', true)],
                        ],
                    ];
                }
                foreach (depo_cab_user_files($user->ID) as $f) {
                    $data[] = [
                        'group_id' => 'depo-files',
                        'group_label' => 'Загруженные документы',
                        'item_id' => 'file-' . $f->ID,
                        'data' => [
                            ['name' => 'Вид', 'value' => depo_cab_student_file_kinds()[get_post_meta($f->ID, 'kind', true)] ?? ''],
                            ['name' => 'Имя файла', 'value' => (string) get_post_meta($f->ID, 'file_name', true)],
                            ['name' => 'Загружен', 'value' => $f->post_date],
                        ],
                    ];
                }
            }
            foreach (depo_cab_privacy_leads($email) as $lead) {
                $data[] = [
                    'group_id' => 'depo-leads',
                    'group_label' => 'Заявки с форм сайта',
                    'item_id' => 'lead-' . $lead->ID,
                    'data' => array_map(fn($k) => ['name' => $k, 'value' => (string) get_post_meta($lead->ID, $k, true)], ['name', 'phone', 'email', 'program', 'comment', 'consent_at']),
                ];
            }
            return ['data' => $data, 'done' => true];
        },
    ];
    return $exporters;
});

add_filter('wp_privacy_personal_data_erasers', function ($erasers) {
    $erasers['depo-cabinet'] = [
        'eraser_friendly_name' => 'Личный кабинет слушателя',
        'callback' => function ($email) {
            $removed = false;
            $retained = false;
            $messages = [];
            $user = get_user_by('email', $email);
            if ($user) {
                foreach (depo_cab_user_files($user->ID) as $f) {
                    wp_delete_post($f->ID, true);
                    $removed = true;
                }
                foreach (depo_cab_user_enrollments($user->ID) as $e) {
                    if (in_array(get_post_meta($e->ID, 'status', true), ['studying', 'completed'], true)) {
                        $retained = true;
                        continue;
                    }
                    wp_delete_post($e->ID, true);
                    $removed = true;
                }
                foreach (['phone', 'middle_name'] as $k) {
                    if (delete_user_meta($user->ID, $k)) {
                        $removed = true;
                    }
                }
                if ($retained) {
                    $messages[] = 'Сведения об обучении (статус «идёт обучение» или «завершено») сохранены: их хранение требуется законодательством об образовании.';
                }
            }
            foreach (depo_cab_privacy_leads($email) as $lead) {
                wp_delete_post($lead->ID, true);
                $removed = true;
            }
            return ['items_removed' => $removed, 'items_retained' => $retained, 'messages' => $messages, 'done' => true];
        },
    ];
    return $erasers;
});

add_action('delete_user', function ($user_id) {
    foreach (depo_cab_user_files((int) $user_id) as $f) {
        wp_delete_post($f->ID, true);
    }
    foreach (depo_cab_user_enrollments((int) $user_id) as $e) {
        update_post_meta($e->ID, 'user_deleted', current_time('mysql'));
    }
    $dir = depo_cab_storage_dir() . '/students/' . (int) $user_id;
    if (is_dir($dir)) {
        foreach (glob($dir . '/*') ?: [] as $file) {
            wp_delete_file($file);
        }
        @rmdir($dir);
    }
});

add_action('admin_init', function () {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }
    wp_add_privacy_policy_content('Личный кабинет слушателя', wp_kses_post(
        '<p>При регистрации в личном кабинете мы обрабатываем фамилию, имя, отчество, телефон и адрес электронной почты, а также сведения о поданных заявках и ходе обучения. '
        . 'Сканы документов, загруженные слушателем, хранятся в закрытом каталоге сервера и доступны только самому слушателю и уполномоченным сотрудникам учебного центра. '
        . 'Пароли хранятся только в виде хеша. Слушатель может запросить копию своих данных или их удаление в разделе «Профиль» личного кабинета.</p>'
    ));
});
