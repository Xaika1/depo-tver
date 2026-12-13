<?php
if (!defined('ABSPATH')) {
    exit;
}

add_filter('manage_depo_lead_posts_columns', function ($cols) {
    return [
        'cb' => $cols['cb'],
        'title' => 'Заявка',
        'lead_phone' => 'Телефон',
        'lead_email' => 'Email',
        'lead_program' => 'Программа',
        'lead_status' => 'Статус',
        'date' => 'Дата',
    ];
});

function depo_lead_statuses(): array
{
    return ['new' => 'Новая', 'work' => 'В работе', 'done' => 'Обработана', 'spam' => 'Спам'];
}

add_action('manage_depo_lead_posts_custom_column', function ($col, $post_id) {
    switch ($col) {
        case 'lead_phone':
            $phone = get_post_meta($post_id, 'phone', true);
            echo $phone ? '<a href="' . esc_attr(depo_phone_href($phone)) . '">' . esc_html($phone) . '</a>' : '—';
            break;
        case 'lead_email':
            echo esc_html(get_post_meta($post_id, 'email', true) ?: '—');
            break;
        case 'lead_program':
            echo esc_html(get_post_meta($post_id, 'program', true) ?: '—');
            break;
        case 'lead_status':
            $s = get_post_meta($post_id, 'lead_status', true) ?: 'new';
            echo '<span class="depo-status depo-status--' . esc_attr($s) . '">' . esc_html(depo_lead_statuses()[$s] ?? $s) . '</span>';
            break;
    }
}, 10, 2);

add_action('add_meta_boxes_depo_lead', function () {
    add_meta_box('depo_lead_data', 'Данные заявки', function ($post) {
        $rows = [
            'form_type' => 'Форма', 'name' => 'Имя', 'phone' => 'Телефон', 'email' => 'Email',
            'program' => 'Программа', 'comment' => 'Комментарий', 'page_url' => 'Страница отправки',
            'consent_at' => 'Согласие на обработку ПДн', 'mail_sent' => 'Письмо отправлено',
        ];
        echo '<table class="widefat striped"><tbody>';
        foreach ($rows as $k => $label) {
            $v = get_post_meta($post->ID, $k, true);
            if ($k === 'form_type') {
                $v = depo_form_types()[$v]['title'] ?? $v;
            }
            if ($k === 'mail_sent') {
                $v = $v ? 'да' : 'нет — проверьте настройки WP Mail SMTP';
            }
            echo '<tr><th style="width:220px">' . esc_html($label) . '</th><td>' . nl2br(esc_html((string) $v)) . '</td></tr>';
        }
        echo '</tbody></table>';
    }, 'depo_lead', 'normal', 'high');

    add_meta_box('depo_lead_status', 'Статус', function ($post) {
        wp_nonce_field('depo_lead_status', '_depo_lead_status');
        $cur = get_post_meta($post->ID, 'lead_status', true) ?: 'new';
        echo '<select name="lead_status" style="width:100%">';
        foreach (depo_lead_statuses() as $k => $label) {
            echo '<option value="' . esc_attr($k) . '" ' . selected($cur, $k, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
    }, 'depo_lead', 'side');
});

add_action('save_post_depo_lead', function ($post_id) {
    if (!isset($_POST['_depo_lead_status']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_depo_lead_status'])), 'depo_lead_status')) {
        return;
    }
    $s = sanitize_key(wp_unslash($_POST['lead_status'] ?? 'new'));
    if (isset(depo_lead_statuses()[$s])) {
        update_post_meta($post_id, 'lead_status', $s);
    }
});

add_filter('add_menu_classes', function ($menu) {
    $count = (new WP_Query(['post_type' => 'depo_lead', 'post_status' => 'private', 'meta_key' => 'lead_status', 'meta_value' => 'new', 'fields' => 'ids', 'posts_per_page' => 1]))->found_posts;
    if (!$count) {
        return $menu;
    }
    foreach ($menu as $i => $item) {
        if (($item[2] ?? '') === 'edit.php?post_type=depo_lead') {
            $menu[$i][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $count . '</span></span>';
        }
    }
    return $menu;
});

add_action('admin_notices', function () {
    $screen = get_current_screen();
    if (!$screen) {
        return;
    }
    if ($screen->id === 'edit-review' || $screen->id === 'review') {
        echo '<div class="notice notice-warning"><p><strong>Публикуйте только реальные отзывы.</strong> Фото слушателя — только при наличии согласия на публикацию. Поле «Источник» помогает подтвердить происхождение отзыва.</p></div>';
    }
    if (depo_is_demo() && in_array($screen->id, ['dashboard', 'toplevel_page_depo-settings'], true)) {
        echo '<div class="notice notice-info"><p>Сайт в <strong>демонстрационном режиме</strong>: показатели, программы и новости заполнены примерами из макета. Перед запуском подтвердите данные у заказчика и отключите режим в «Настройки ДЕПО → Заявки и аналитика».</p></div>';
    }
});

add_filter('manage_edu_program_posts_columns', function ($cols) {
    $cols['program_duration'] = 'Срок';
    $cols['program_popular'] = 'На главной';
    return $cols;
});
add_action('manage_edu_program_posts_custom_column', function ($col, $post_id) {
    if ($col === 'program_duration') {
        echo esc_html(get_post_meta($post_id, 'duration', true) ?: '—');
    }
    if ($col === 'program_popular') {
        echo get_post_meta($post_id, 'popular', true) ? '★' : '';
    }
}, 10, 2);
