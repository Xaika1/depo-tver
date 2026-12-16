<?php
if (!defined('ABSPATH')) {
    exit;
}

require_once DEPO_CAB_DIR . 'inc/admin-students.php';

add_action('admin_enqueue_scripts', function () {
    wp_enqueue_style('depo-cab-admin', DEPO_CAB_URL . 'assets/admin.css', [], filemtime(DEPO_CAB_DIR . 'assets/admin.css'));
});

function depo_cab_count_enrollments(string $status): int
{
    return (int) (new WP_Query([
        'post_type' => 'depo_enrollment',
        'post_status' => 'private',
        'fields' => 'ids',
        'posts_per_page' => 1,
        'meta_query' => [['key' => 'status', 'value' => $status]],
    ]))->found_posts;
}

function depo_cab_count_files(string $status): int
{
    return (int) (new WP_Query([
        'post_type' => 'depo_student_file',
        'post_status' => 'private',
        'fields' => 'ids',
        'posts_per_page' => 1,
        'meta_query' => [['key' => 'review_status', 'value' => $status]],
    ]))->found_posts;
}

add_action('admin_menu', function () {
    $new = depo_cab_count_enrollments('new');
    $bubble = $new ? ' <span class="awaiting-mod"><span class="pending-count">' . $new . '</span></span>' : '';
    add_menu_page('Слушатели', 'Слушатели' . $bubble, DEPO_CAB_CAP, 'depo-students', 'depo_cab_students_page', 'dashicons-id', 5);
    add_submenu_page('depo-students', 'Слушатели', 'Все слушатели', DEPO_CAB_CAP, 'depo-students', 'depo_cab_students_page');
    add_submenu_page('depo-students', 'Настройки личного кабинета', 'Настройки кабинета', 'manage_options', 'depo-cabinet-settings', 'depo_cab_settings_page');
}, 9);

add_action('admin_menu', function () {
    global $submenu;
    if (empty($submenu['depo-students'])) {
        return;
    }
    $order = ['depo-students', 'edit.php?post_type=depo_enrollment', 'edit.php?post_type=depo_student_file', 'edit.php?post_type=depo_material', 'depo-cabinet-settings'];
    $pos = function ($slug) use ($order) {
        $i = array_search($slug, $order, true);
        return $i === false ? 99 : $i;
    };
    usort($submenu['depo-students'], fn($a, $b) => $pos($a[2]) <=> $pos($b[2]));
    foreach ($submenu['depo-students'] as &$item) {
        if ($item[2] === 'edit.php?post_type=depo_enrollment' && ($n = depo_cab_count_enrollments('new'))) {
            $item[0] .= ' <span class="awaiting-mod"><span class="pending-count">' . $n . '</span></span>';
        }
        if ($item[2] === 'edit.php?post_type=depo_student_file' && ($n = depo_cab_count_files('new'))) {
            $item[0] .= ' <span class="awaiting-mod"><span class="pending-count">' . $n . '</span></span>';
        }
    }
}, 99);

function depo_cab_settings_page(): void
{
    if (isset($_POST['_depo_cab_settings']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_depo_cab_settings'])), 'depo_cab_settings') && current_user_can('manage_options')) {
        update_option('depo_cab_registration', empty($_POST['registration']) ? 0 : 1);
        update_option('depo_cab_welcome', sanitize_textarea_field(wp_unslash($_POST['welcome'] ?? '')));
        echo '<div class="notice notice-success"><p>Сохранено.</p></div>';
    }
    $dir = depo_cab_storage_dir();
    ?>
    <div class="wrap">
        <h1>Настройки личного кабинета</h1>
        <form method="post">
            <?php wp_nonce_field('depo_cab_settings', '_depo_cab_settings'); ?>
            <table class="form-table">
                <tr><th>Регистрация слушателей</th><td><label><input type="checkbox" name="registration" value="1" <?php checked(depo_cab_registration_open()); ?>> Разрешить самостоятельную регистрацию на сайте</label></td></tr>
                <tr><th>Адрес кабинета</th><td><a href="<?php echo esc_url(depo_cab_url()); ?>" target="_blank"><?php echo esc_html(depo_cab_url()); ?></a></td></tr>
                <tr><th>Закрытое хранилище файлов</th><td><code><?php echo esc_html($dir); ?></code><p class="description">Файлы отдаются только через проверку прав. Для nginx добавьте запрет прямого доступа к каталогу (см. deploy/nginx-site.conf). Каталог можно вынести за пределы сайта константой <code>DEPO_PRIVATE_DIR</code> в wp-config.php.</p></td></tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

add_filter('manage_depo_enrollment_posts_columns', function () {
    return [
        'cb' => '<input type="checkbox">',
        'title' => 'Заявка',
        'cab_student' => 'Слушатель',
        'cab_program' => 'Программа',
        'cab_status' => 'Статус',
        'cab_group' => 'Группа и сроки',
        'cab_source' => 'Источник',
        'date' => 'Дата',
    ];
});

add_action('manage_depo_enrollment_posts_custom_column', function ($col, $id) {
    $uid = (int) get_post_meta($id, 'user_id', true);
    switch ($col) {
        case 'cab_student':
            echo $uid ? '<a href="' . esc_url(admin_url('admin.php?page=depo-students&student=' . $uid)) . '">' . esc_html(depo_cab_full_name($uid)) . '</a><br><small>' . esc_html((string) get_user_meta($uid, 'phone', true)) . '</small>' : '—';
            break;
        case 'cab_program':
            echo esc_html(get_the_title((int) get_post_meta($id, 'program_id', true)));
            break;
        case 'cab_status':
            $s = (string) get_post_meta($id, 'status', true) ?: 'new';
            echo '<span class="cab-st cab-st--' . esc_attr($s) . '">' . esc_html(depo_cab_status_label($s)) . '</span>';
            break;
        case 'cab_group':
            $g = (string) get_post_meta($id, 'group', true);
            $s = (string) get_post_meta($id, 'date_start', true);
            $e = (string) get_post_meta($id, 'date_end', true);
            echo esc_html(trim(($g ? $g . ' ' : '') . ($s ? depo_date($s) : '') . ($e ? ' – ' . depo_date($e) : ''))) ?: '—';
            break;
        case 'cab_source':
            echo esc_html(['cabinet' => 'Личный кабинет', 'site_form' => 'Форма на сайте', 'admin' => 'Менеджер'][get_post_meta($id, 'source', true)] ?? '—');
            break;
    }
}, 10, 2);

add_action('restrict_manage_posts', function ($type) {
    if ($type !== 'depo_enrollment') {
        return;
    }
    $cur = sanitize_key(wp_unslash($_GET['cab_status'] ?? ''));
    echo '<select name="cab_status"><option value="">Все статусы</option>';
    foreach (depo_cab_enrollment_statuses() as $k => $v) {
        echo '<option value="' . esc_attr($k) . '" ' . selected($cur, $k, false) . '>' . esc_html($v) . '</option>';
    }
    echo '</select>';
    $pcur = absint($_GET['cab_program'] ?? 0);
    echo '<select name="cab_program"><option value="">Все программы</option>';
    foreach (depo_cab_programs_list() as $p) {
        echo '<option value="' . (int) $p->ID . '" ' . selected($pcur, $p->ID, false) . '>' . esc_html($p->post_title) . '</option>';
    }
    echo '</select>';
});

add_action('pre_get_posts', function (WP_Query $q) {
    if (!is_admin() || !$q->is_main_query()) {
        return;
    }
    $type = $q->get('post_type');
    $mq = [];
    if ($type === 'depo_enrollment') {
        if (!empty($_GET['cab_status'])) {
            $mq[] = ['key' => 'status', 'value' => sanitize_key(wp_unslash($_GET['cab_status']))];
        }
        if (!empty($_GET['cab_program'])) {
            $mq[] = ['key' => 'program_id', 'value' => absint($_GET['cab_program']), 'type' => 'NUMERIC'];
        }
    }
    if (in_array($type, ['depo_enrollment', 'depo_student_file'], true) && !empty($_GET['cab_user'])) {
        $mq[] = ['key' => 'user_id', 'value' => absint($_GET['cab_user']), 'type' => 'NUMERIC'];
    }
    if ($type === 'depo_student_file' && !empty($_GET['cab_review'])) {
        $mq[] = ['key' => 'review_status', 'value' => sanitize_key(wp_unslash($_GET['cab_review']))];
    }
    if ($mq) {
        $q->set('meta_query', $mq);
    }
});

add_filter('bulk_actions-edit-depo_enrollment', function ($actions) {
    unset($actions['edit']);
    foreach (['review', 'accepted', 'studying', 'completed', 'rejected'] as $s) {
        $actions['cab_set_' . $s] = 'Статус: ' . depo_cab_status_label($s);
    }
    return $actions;
});

add_filter('handle_bulk_actions-edit-depo_enrollment', function ($redirect, $action, $ids) {
    if (!str_starts_with($action, 'cab_set_') || !depo_cab_can_manage()) {
        return $redirect;
    }
    $status = substr($action, 8);
    $n = 0;
    foreach ($ids as $id) {
        $n += depo_cab_set_status((int) $id, $status) ? 1 : 0;
    }
    return add_query_arg('cab_updated', $n, $redirect);
}, 10, 3);

add_action('admin_notices', function () {
    if (isset($_GET['cab_updated'])) {
        echo '<div class="notice notice-success is-dismissible"><p>Статус изменён у заявок: ' . absint($_GET['cab_updated']) . '. Слушатели получили уведомления.</p></div>';
    }
});

function depo_cab_students_options(int $selected = 0): string
{
    $html = '<option value="0">— выберите слушателя —</option>';
    foreach (get_users(['role' => 'depo_student', 'orderby' => 'display_name', 'number' => 1000]) as $u) {
        $html .= '<option value="' . (int) $u->ID . '" ' . selected($selected, $u->ID, false) . '>' . esc_html(depo_cab_full_name($u->ID) . ' (' . $u->user_email . ')') . '</option>';
    }
    return $html;
}

add_action('add_meta_boxes_depo_enrollment', function ($post) {
    remove_meta_box('submitdiv', 'depo_enrollment', 'side');
    add_meta_box('depo_cab_enrollment', 'Заявка на обучение', 'depo_cab_enrollment_box', 'depo_enrollment', 'normal', 'high');
    add_meta_box('depo_cab_enrollment_side', 'Статус', 'depo_cab_enrollment_side', 'depo_enrollment', 'side', 'high');
    add_meta_box('depo_cab_enrollment_history', 'История', 'depo_cab_enrollment_history', 'depo_enrollment', 'side');
});

function depo_cab_enrollment_box(WP_Post $post): void
{
    wp_nonce_field('depo_cab_enrollment', '_depo_cab_enrollment');
    $m = fn($k) => (string) get_post_meta($post->ID, $k, true);
    $uid = (int) $m('user_id');
    ?>
    <table class="form-table depo-cab-form">
        <tr><th><label for="cab-user">Слушатель</label></th><td>
            <select id="cab-user" name="cab[user_id]" class="regular-text"><?php echo depo_cab_students_options($uid); ?></select>
            <?php if ($uid) : ?><p><a href="<?php echo esc_url(admin_url('admin.php?page=depo-students&student=' . $uid)); ?>">Карточка слушателя</a> · <?php echo esc_html((string) get_user_meta($uid, 'phone', true)); ?> · <?php echo esc_html((string) get_userdata($uid)?->user_email); ?></p><?php endif; ?>
        </td></tr>
        <tr><th><label for="cab-program">Программа</label></th><td><select id="cab-program" name="cab[program_id]" class="regular-text"><option value="0">— выберите программу —</option>
            <?php foreach (depo_cab_programs_list() as $p) : ?><option value="<?php echo (int) $p->ID; ?>" <?php selected((int) $m('program_id'), $p->ID); ?>><?php echo esc_html($p->post_title); ?></option><?php endforeach; ?>
        </select></td></tr>
        <?php if ($m('comment')) : ?><tr><th>Комментарий слушателя</th><td><?php echo nl2br(esc_html($m('comment'))); ?></td></tr><?php endif; ?>
        <tr><th><label for="cab-group">Группа</label></th><td><input id="cab-group" name="cab[group]" value="<?php echo esc_attr($m('group')); ?>" class="regular-text" placeholder="Например: СВ-12"></td></tr>
        <tr><th>Сроки обучения</th><td><input type="date" name="cab[date_start]" value="<?php echo esc_attr($m('date_start')); ?>"> — <input type="date" name="cab[date_end]" value="<?php echo esc_attr($m('date_end')); ?>"></td></tr>
        <tr><th><label for="cab-progress">Прогресс, %</label></th><td><input id="cab-progress" type="number" min="0" max="100" name="cab[progress]" value="<?php echo (int) $m('progress'); ?>" class="small-text"></td></tr>
        <tr><th><label for="cab-cert">№ документа об обучении</label></th><td><input id="cab-cert" name="cab[cert_number]" value="<?php echo esc_attr($m('cert_number')); ?>" class="regular-text"></td></tr>
        <tr><th><label for="cab-note">Комментарий для слушателя</label></th><td><textarea id="cab-note" name="cab[admin_note]" rows="3" class="large-text"><?php echo esc_textarea($m('admin_note')); ?></textarea><p class="description">Виден слушателю в личном кабинете и попадает в письмо о смене статуса.</p></td></tr>
        <tr><th><label for="cab-internal">Служебная заметка</label></th><td><textarea id="cab-internal" name="cab[internal_note]" rows="2" class="large-text"><?php echo esc_textarea($m('internal_note')); ?></textarea><p class="description">Видна только сотрудникам.</p></td></tr>
    </table>
    <?php
}

function depo_cab_enrollment_side(WP_Post $post): void
{
    $cur = (string) get_post_meta($post->ID, 'status', true) ?: 'new';
    echo '<p><select name="cab[status]" style="width:100%">';
    foreach (depo_cab_enrollment_statuses() as $k => $v) {
        echo '<option value="' . esc_attr($k) . '" ' . selected($cur, $k, false) . '>' . esc_html($v) . '</option>';
    }
    echo '</select></p><p class="description">При смене статуса слушатель получит письмо.</p>';
    echo '<input type="hidden" name="post_status" value="private">';
    submit_button($post->post_status === 'auto-draft' ? 'Создать заявку' : 'Сохранить', 'primary', 'save', false);
    if ($post->post_status !== 'auto-draft' && current_user_can('delete_post', $post->ID)) {
        echo ' <a class="submitdelete" style="color:#b32d2e;margin-left:8px" href="' . esc_url(get_delete_post_link($post->ID, '', true)) . '">Удалить</a>';
    }
}

function depo_cab_enrollment_history(WP_Post $post): void
{
    $log = get_post_meta($post->ID, 'history', true);
    if (!is_array($log) || !$log) {
        echo '<p>—</p>';
        return;
    }
    echo '<ul class="cab-history">';
    foreach (array_reverse($log) as $h) {
        $who = get_userdata((int) $h['by']);
        echo '<li><strong>' . esc_html(depo_cab_status_label($h['status'])) . '</strong><br><small>' . esc_html(depo_date($h['time'], 'd.m.Y H:i') . ($who ? ' · ' . $who->display_name : '')) . '</small></li>';
    }
    echo '</ul>';
}

add_action('save_post_depo_enrollment', function ($post_id, $post) {
    if (!isset($_POST['_depo_cab_enrollment']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_depo_cab_enrollment'])), 'depo_cab_enrollment') || !depo_cab_can_manage() || wp_is_post_revision($post_id)) {
        return;
    }
    $in = wp_unslash($_POST['cab'] ?? []);
    $is_new = !get_post_meta($post_id, 'status', true);
    $uid = absint($in['user_id'] ?? 0);
    $pid = absint($in['program_id'] ?? 0);
    update_post_meta($post_id, 'user_id', $uid);
    update_post_meta($post_id, 'program_id', $pid);
    update_post_meta($post_id, 'group', sanitize_text_field($in['group'] ?? ''));
    foreach (['date_start', 'date_end'] as $k) {
        $v = sanitize_text_field($in[$k] ?? '');
        update_post_meta($post_id, $k, preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '');
    }
    update_post_meta($post_id, 'progress', max(0, min(100, (int) ($in['progress'] ?? 0))));
    update_post_meta($post_id, 'cert_number', sanitize_text_field($in['cert_number'] ?? ''));
    update_post_meta($post_id, 'admin_note', sanitize_textarea_field($in['admin_note'] ?? ''));
    update_post_meta($post_id, 'internal_note', sanitize_textarea_field($in['internal_note'] ?? ''));
    if ($is_new) {
        update_post_meta($post_id, 'source', 'admin');
        update_post_meta($post_id, 'status', 'new');
        depo_cab_log_status($post_id, 'new', get_current_user_id());
    }
    $status = sanitize_key($in['status'] ?? 'new');
    depo_cab_set_status($post_id, $status);

    remove_all_actions('save_post_depo_enrollment');
    wp_update_post([
        'ID' => $post_id,
        'post_status' => 'private',
        'post_title' => ($uid ? depo_cab_full_name($uid) : 'Слушатель не выбран') . ' — ' . ($pid ? get_the_title($pid) : 'программа не выбрана'),
        'post_author' => $uid ?: $post->post_author,
    ]);
}, 10, 2);

add_filter('manage_depo_student_file_posts_columns', function () {
    return ['cb' => '<input type="checkbox">', 'title' => 'Документ', 'cab_student' => 'Слушатель', 'cab_file' => 'Файл', 'cab_review' => 'Проверка', 'date' => 'Загружен'];
});

add_action('manage_depo_student_file_posts_custom_column', function ($col, $id) {
    $uid = (int) get_post_meta($id, 'user_id', true);
    if ($col === 'cab_student') {
        echo '<a href="' . esc_url(admin_url('admin.php?page=depo-students&student=' . $uid)) . '">' . esc_html(depo_cab_full_name($uid)) . '</a>';
    }
    if ($col === 'cab_file') {
        echo '<a href="' . esc_url(depo_cab_download_url($id)) . '" target="_blank">' . esc_html((string) get_post_meta($id, 'file_name', true)) . '</a> <small>' . esc_html(size_format((int) get_post_meta($id, 'file_size', true), 1)) . '</small>';
    }
    if ($col === 'cab_review') {
        $s = (string) get_post_meta($id, 'review_status', true) ?: 'new';
        echo '<span class="cab-st cab-st--f' . esc_attr($s) . '">' . esc_html(depo_cab_file_review_statuses()[$s] ?? $s) . '</span>';
    }
}, 10, 2);

add_action('restrict_manage_posts', function ($type) {
    if ($type !== 'depo_student_file') {
        return;
    }
    $cur = sanitize_key(wp_unslash($_GET['cab_review'] ?? ''));
    echo '<select name="cab_review"><option value="">Все документы</option>';
    foreach (depo_cab_file_review_statuses() as $k => $v) {
        echo '<option value="' . esc_attr($k) . '" ' . selected($cur, $k, false) . '>' . esc_html($v) . '</option>';
    }
    echo '</select>';
});

add_action('add_meta_boxes_depo_student_file', function ($post) {
    remove_meta_box('submitdiv', 'depo_student_file', 'side');
    add_meta_box('depo_cab_file', 'Документ слушателя', function ($post) {
        wp_nonce_field('depo_cab_file', '_depo_cab_file');
        $uid = (int) get_post_meta($post->ID, 'user_id', true);
        $cur = (string) get_post_meta($post->ID, 'review_status', true) ?: 'new';
        echo '<table class="form-table">';
        echo '<tr><th>Слушатель</th><td><a href="' . esc_url(admin_url('admin.php?page=depo-students&student=' . $uid)) . '">' . esc_html(depo_cab_full_name($uid)) . '</a></td></tr>';
        echo '<tr><th>Вид</th><td>' . esc_html(depo_cab_student_file_kinds()[get_post_meta($post->ID, 'kind', true)] ?? '—') . '</td></tr>';
        echo '<tr><th>Файл</th><td><a class="button" href="' . esc_url(depo_cab_download_url($post->ID)) . '" target="_blank">Открыть «' . esc_html((string) get_post_meta($post->ID, 'file_name', true)) . '»</a> <small>SHA-256: ' . esc_html(substr((string) get_post_meta($post->ID, 'file_hash', true), 0, 16)) . '…</small></td></tr>';
        if ($note = get_post_meta($post->ID, 'note', true)) {
            echo '<tr><th>Комментарий слушателя</th><td>' . esc_html($note) . '</td></tr>';
        }
        echo '<tr><th>Результат проверки</th><td><select name="review_status">';
        foreach (depo_cab_file_review_statuses() as $k => $v) {
            echo '<option value="' . esc_attr($k) . '" ' . selected($cur, $k, false) . '>' . esc_html($v) . '</option>';
        }
        echo '</select></td></tr>';
        echo '<tr><th>Комментарий для слушателя</th><td><input class="large-text" name="review_note" value="' . esc_attr((string) get_post_meta($post->ID, 'review_note', true)) . '" placeholder="Например: скан нечитаемый, загрузите заново"></td></tr>';
        echo '</table><input type="hidden" name="post_status" value="private">';
        submit_button('Сохранить', 'primary', 'save', false);
    }, 'depo_student_file', 'normal', 'high');
});

function depo_cab_save_review(int $post_id, string $status, string $note): void
{
    if (!isset(depo_cab_file_review_statuses()[$status])) {
        return;
    }
    $old = (string) get_post_meta($post_id, 'review_status', true);
    update_post_meta($post_id, 'review_status', $status);
    update_post_meta($post_id, 'review_note', $note);
    update_post_meta($post_id, 'reviewed_by', get_current_user_id());
    if ($old !== $status && $status === 'rejected') {
        $uid = (int) get_post_meta($post_id, 'user_id', true);
        $u = get_userdata($uid);
        if ($u && depo_cab_wants_mail($uid)) {
            depo_cab_mail($u->user_email, 'Документ нужно заменить', [
                'Здравствуйте, ' . $u->first_name . '!',
                'Документ «' . (depo_cab_student_file_kinds()[get_post_meta($post_id, 'kind', true)] ?? '') . '» не принят.' . ($note ? ' Причина: ' . $note : ''),
                'Загрузите новый файл в личном кабинете: ' . depo_cab_url('documents'),
            ]);
        }
    }
}

add_action('save_post_depo_student_file', function ($post_id) {
    if (!isset($_POST['_depo_cab_file']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_depo_cab_file'])), 'depo_cab_file') || !depo_cab_can_manage()) {
        return;
    }
    depo_cab_save_review($post_id, sanitize_key(wp_unslash($_POST['review_status'] ?? 'new')), sanitize_text_field(wp_unslash($_POST['review_note'] ?? '')));
});

add_action('post_edit_form_tag', function ($post) {
    if ($post && $post->post_type === 'depo_material') {
        echo ' enctype="multipart/form-data"';
    }
});

add_action('add_meta_boxes_depo_material', function () {
    add_meta_box('depo_cab_material', 'Файл и доступ', function ($post) {
        wp_nonce_field('depo_cab_material', '_depo_cab_material');
        $kind = (string) get_post_meta($post->ID, 'kind', true);
        $programs = array_map('intval', (array) get_post_meta($post->ID, 'program_ids', true));
        $uid = (int) get_post_meta($post->ID, 'user_id', true);
        $preset_user = absint($_GET['cab_user'] ?? 0);
        echo '<table class="form-table depo-cab-form">';
        echo '<tr><th>Вид материала</th><td><select name="cab_kind">';
        foreach (depo_cab_material_kinds() as $k => $v) {
            echo '<option value="' . esc_attr($k) . '" ' . selected($kind, $k, false) . '>' . esc_html($v) . '</option>';
        }
        echo '</select></td></tr>';
        echo '<tr><th>Файл</th><td>';
        if ($name = get_post_meta($post->ID, 'file_name', true)) {
            echo '<p><a href="' . esc_url(depo_cab_download_url($post->ID)) . '" target="_blank">' . esc_html($name) . '</a> (' . esc_html(size_format((int) get_post_meta($post->ID, 'file_size', true), 1)) . ')</p><p class="description">Выберите новый файл, чтобы заменить текущий.</p>';
        }
        echo '<input type="file" name="cab_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.jpg,.jpeg,.png,.mp4"><p class="description">До 50 МБ. Файл сохраняется в закрытом хранилище и доступен только слушателям с доступом к материалу.</p></td></tr>';
        echo '<tr><th>Ссылка</th><td><input type="url" class="large-text" name="cab_link" value="' . esc_attr((string) get_post_meta($post->ID, 'link', true)) . '" placeholder="https://… (видеоурок, тест, вебинар)"></td></tr>';
        echo '<tr><th>Программы</th><td><fieldset class="cab-checklist">';
        foreach (depo_cab_programs_list() as $p) {
            echo '<label><input type="checkbox" name="cab_programs[]" value="' . (int) $p->ID . '" ' . checked(in_array($p->ID, $programs, true), true, false) . '> ' . esc_html($p->post_title) . '</label>';
        }
        echo '</fieldset><p class="description">Материал увидят слушатели, зачисленные на отмеченные программы.</p></td></tr>';
        echo '<tr><th>Только для слушателя</th><td><select name="cab_user">' . depo_cab_students_options($uid ?: $preset_user) . '</select><p class="description">Персональный документ (договор, счёт, удостоверение) — виден только выбранному слушателю.</p></td></tr>';
        echo '</table>';
    }, 'depo_material', 'normal', 'high');
});

add_action('save_post_depo_material', function ($post_id, $post) {
    if (!isset($_POST['_depo_cab_material']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_depo_cab_material'])), 'depo_cab_material') || !depo_cab_can_manage() || wp_is_post_revision($post_id)) {
        return;
    }
    $kind = sanitize_key(wp_unslash($_POST['cab_kind'] ?? 'lecture'));
    update_post_meta($post_id, 'kind', isset(depo_cab_material_kinds()[$kind]) ? $kind : 'other');
    update_post_meta($post_id, 'link', esc_url_raw(wp_unslash($_POST['cab_link'] ?? '')));
    $programs = array_map('strval', array_filter(array_map('absint', (array) wp_unslash($_POST['cab_programs'] ?? []))));
    update_post_meta($post_id, 'program_ids', array_values($programs));
    update_post_meta($post_id, 'user_id', absint($_POST['cab_user'] ?? 0));
    if (!empty($_FILES['cab_file']['name'])) {
        $stored = depo_cab_store_upload($_FILES['cab_file'], 'material', 0);
        if (is_wp_error($stored)) {
            set_transient('depo_cab_admin_error_' . get_current_user_id(), $stored->get_error_message(), 60);
        } else {
            depo_cab_delete_file($post_id);
            depo_cab_save_file_meta($post_id, $stored);
        }
    }
    if ($post->post_status === 'publish') {
        depo_cab_notify_material($post_id);
    }
}, 10, 2);

add_action('admin_notices', function () {
    $key = 'depo_cab_admin_error_' . get_current_user_id();
    if ($msg = get_transient($key)) {
        delete_transient($key);
        echo '<div class="notice notice-error"><p>Файл не загружен: ' . esc_html($msg) . '</p></div>';
    }
});

add_filter('manage_depo_material_posts_columns', function () {
    return ['cb' => '<input type="checkbox">', 'title' => 'Материал', 'cab_kind' => 'Вид', 'cab_access' => 'Доступ', 'cab_file' => 'Файл', 'date' => 'Дата'];
});

add_action('manage_depo_material_posts_custom_column', function ($col, $id) {
    if ($col === 'cab_kind') {
        echo esc_html(depo_cab_material_kinds()[get_post_meta($id, 'kind', true)] ?? '—');
    }
    if ($col === 'cab_access') {
        $uid = (int) get_post_meta($id, 'user_id', true);
        if ($uid) {
            echo 'Слушатель: ' . esc_html(depo_cab_full_name($uid));
        } else {
            echo esc_html(implode(', ', array_map(fn($p) => get_the_title((int) $p), (array) get_post_meta($id, 'program_ids', true))) ?: '—');
        }
    }
    if ($col === 'cab_file') {
        $name = (string) get_post_meta($id, 'file_name', true);
        echo $name ? '<a href="' . esc_url(depo_cab_download_url($id)) . '" target="_blank">' . esc_html($name) . '</a>' : (get_post_meta($id, 'link', true) ? 'ссылка' : '—');
    }
}, 10, 2);

add_filter('manage_users_columns', function ($cols) {
    $cols['cab_phone'] = 'Телефон';
    $cols['cab_enrollments'] = 'Заявки на обучение';
    return $cols;
});

add_filter('manage_users_custom_column', function ($out, $col, $user_id) {
    if ($col === 'cab_phone') {
        return esc_html((string) get_user_meta($user_id, 'phone', true));
    }
    if ($col === 'cab_enrollments' && depo_cab_is_student($user_id)) {
        $n = count(depo_cab_user_enrollments($user_id));
        return '<a href="' . esc_url(admin_url('admin.php?page=depo-students&student=' . $user_id)) . '">' . $n . ' — карточка слушателя</a>';
    }
    return $out;
}, 10, 3);

function depo_cab_user_fields(WP_User $user): void
{
    if (!in_array('depo_student', (array) $user->roles, true)) {
        return;
    }
    wp_nonce_field('depo_cab_user', '_depo_cab_user');
    ?>
    <h2>Слушатель учебного центра</h2>
    <table class="form-table">
        <tr><th><label for="cab-middle">Отчество</label></th><td><input id="cab-middle" class="regular-text" name="middle_name" value="<?php echo esc_attr((string) get_user_meta($user->ID, 'middle_name', true)); ?>"></td></tr>
        <tr><th><label for="cab-phone">Телефон</label></th><td><input id="cab-phone" class="regular-text" name="phone" value="<?php echo esc_attr((string) get_user_meta($user->ID, 'phone', true)); ?>"></td></tr>
        <tr><th>Согласие на обработку ПДн</th><td><?php echo esc_html(depo_date((string) get_user_meta($user->ID, 'consent_at', true), 'd.m.Y H:i') ?: 'нет данных'); ?></td></tr>
        <tr><th>Доступ в кабинет</th><td><label><input type="checkbox" name="depo_blocked" value="1" <?php checked((bool) get_user_meta($user->ID, 'depo_blocked', true)); ?>> Заблокировать вход</label></td></tr>
    </table>
    <?php
}
add_action('show_user_profile', 'depo_cab_user_fields');
add_action('edit_user_profile', 'depo_cab_user_fields');

function depo_cab_save_user_fields(int $user_id): void
{
    if (!isset($_POST['_depo_cab_user']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_depo_cab_user'])), 'depo_cab_user') || !current_user_can('edit_user', $user_id)) {
        return;
    }
    update_user_meta($user_id, 'middle_name', sanitize_text_field(wp_unslash($_POST['middle_name'] ?? '')));
    update_user_meta($user_id, 'phone', sanitize_text_field(wp_unslash($_POST['phone'] ?? '')));
    depo_cab_set_blocked($user_id, !empty($_POST['depo_blocked']));
}
add_action('personal_options_update', 'depo_cab_save_user_fields');
add_action('edit_user_profile_update', 'depo_cab_save_user_fields');

function depo_cab_set_blocked(int $user_id, bool $blocked): void
{
    if ($blocked) {
        update_user_meta($user_id, 'depo_blocked', 1);
        WP_Session_Tokens::get_instance($user_id)->destroy_all();
    } else {
        delete_user_meta($user_id, 'depo_blocked');
    }
}

add_action('wp_dashboard_setup', function () {
    if (!depo_cab_can_manage()) {
        return;
    }
    wp_add_dashboard_widget('depo_cab_dashboard', 'Личный кабинет слушателей', function () {
        $students = count_users()['avail_roles']['depo_student'] ?? 0;
        $rows = [
            ['Слушателей зарегистрировано', $students, admin_url('admin.php?page=depo-students')],
            ['Новых заявок на обучение', depo_cab_count_enrollments('new'), admin_url('edit.php?post_type=depo_enrollment&cab_status=new')],
            ['Идёт обучение', depo_cab_count_enrollments('studying'), admin_url('edit.php?post_type=depo_enrollment&cab_status=studying')],
            ['Документов на проверке', depo_cab_count_files('new'), admin_url('edit.php?post_type=depo_student_file&cab_review=new')],
        ];
        echo '<table class="widefat striped"><tbody>';
        foreach ($rows as [$label, $n, $url]) {
            echo '<tr><td>' . esc_html($label) . '</td><td style="text-align:right"><a href="' . esc_url($url) . '"><strong>' . (int) $n . '</strong></a></td></tr>';
        }
        echo '</tbody></table>';
    });
});

add_filter('manage_depo_lead_posts_columns', function ($cols) {
    $cols['cab_user'] = 'Слушатель';
    return $cols;
}, 20);

add_action('manage_depo_lead_posts_custom_column', function ($col, $id) {
    if ($col !== 'cab_user') {
        return;
    }
    $uid = (int) get_post_meta($id, 'user_id', true);
    echo $uid ? '<a href="' . esc_url(admin_url('admin.php?page=depo-students&student=' . $uid)) . '">' . esc_html(depo_cab_full_name($uid)) . '</a>' : '—';
}, 10, 2);

add_filter('post_row_actions', function ($actions, $post) {
    if (in_array($post->post_type, ['depo_enrollment', 'depo_student_file'], true)) {
        unset($actions['inline hide-if-no-js']);
    }
    return $actions;
}, 10, 2);
