<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_cab_students_page(): void
{
    if (!depo_cab_can_manage()) {
        wp_die('Недостаточно прав.');
    }
    $student = absint($_GET['student'] ?? 0);
    if ($student && depo_cab_is_student($student)) {
        depo_cab_student_card($student);
        return;
    }
    depo_cab_students_list();
}

function depo_cab_admin_msg(): void
{
    $msgs = [
        'created' => 'Слушатель создан, ему отправлено письмо со ссылкой для установки пароля.',
        'exists' => 'Пользователь с таким email уже существует.',
        'invalid' => 'Проверьте ФИО, email и телефон.',
        'status' => 'Статус заявки изменён.',
        'review' => 'Результат проверки документа сохранён.',
        'blocked' => 'Доступ в кабинет заблокирован.',
        'unblocked' => 'Доступ в кабинет восстановлен.',
        'reset' => 'Слушателю отправлена ссылка для смены пароля.',
    ];
    $m = sanitize_key(wp_unslash($_GET['cab_msg'] ?? ''));
    if (isset($msgs[$m])) {
        $type = in_array($m, ['exists', 'invalid'], true) ? 'error' : 'success';
        echo '<div class="notice notice-' . $type . ' is-dismissible"><p>' . esc_html($msgs[$m]) . '</p></div>';
    }
}

function depo_cab_students_list(): void
{
    $search = sanitize_text_field(wp_unslash($_GET['s'] ?? ''));
    $paged = max(1, absint($_GET['paged'] ?? 1));
    $per = 20;
    $args = ['role' => 'depo_student', 'number' => $per, 'paged' => $paged, 'orderby' => 'registered', 'order' => 'DESC', 'count_total' => true];
    if ($search !== '') {
        $args['search'] = '*' . $search . '*';
        $args['search_columns'] = ['user_email', 'display_name', 'user_login'];
        $ids_by_phone = get_users(['role' => 'depo_student', 'fields' => 'ID', 'meta_query' => ['relation' => 'OR', ['key' => 'phone', 'value' => $search, 'compare' => 'LIKE'], ['key' => 'last_name', 'value' => $search, 'compare' => 'LIKE']]]);
        if ($ids_by_phone) {
            unset($args['search'], $args['search_columns']);
            $by_text = get_users(['role' => 'depo_student', 'fields' => 'ID', 'search' => '*' . $search . '*', 'search_columns' => ['user_email', 'display_name']]);
            $args['include'] = array_unique(array_merge($ids_by_phone, $by_text));
        }
    }
    $q = new WP_User_Query($args);
    $total = (int) $q->get_total();
    $statuses = depo_cab_enrollment_statuses();
    ?>
    <div class="wrap depo-cab-admin">
        <h1 class="wp-heading-inline">Слушатели</h1>
        <a class="page-title-action" href="#cab-new-student">Добавить слушателя</a>
        <hr class="wp-header-end">
        <?php depo_cab_admin_msg(); ?>
        <form method="get" class="cab-search">
            <input type="hidden" name="page" value="depo-students">
            <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="ФИО, email или телефон">
            <?php submit_button('Найти', '', '', false); ?>
            <span class="cab-total">Всего: <?php echo $total; ?></span>
        </form>
        <table class="widefat striped cab-table">
            <thead><tr><th>Слушатель</th><th>Контакты</th><th>Заявки и обучение</th><th>Документы</th><th>Регистрация</th><th>Последний вход</th></tr></thead>
            <tbody>
            <?php if (!$q->get_results()) : ?>
                <tr><td colspan="6">Слушатели не найдены.</td></tr>
            <?php endif; ?>
            <?php foreach ($q->get_results() as $u) :
                $en = depo_cab_user_enrollments($u->ID);
                $files = depo_cab_user_files($u->ID);
                $unchecked = count(array_filter($files, fn($f) => get_post_meta($f->ID, 'review_status', true) === 'new'));
                ?>
                <tr>
                    <td><a class="row-title" href="<?php echo esc_url(admin_url('admin.php?page=depo-students&student=' . $u->ID)); ?>"><?php echo esc_html(depo_cab_full_name($u->ID)); ?></a><?php echo get_user_meta($u->ID, 'depo_blocked', true) ? ' <span class="cab-st cab-st--rejected">заблокирован</span>' : ''; ?></td>
                    <td><?php echo esc_html($u->user_email); ?><br><?php echo esc_html((string) get_user_meta($u->ID, 'phone', true)); ?></td>
                    <td>
                        <?php if (!$en) : ?>—<?php endif; ?>
                        <?php foreach ($en as $e) : $s = (string) get_post_meta($e->ID, 'status', true); ?>
                            <div><?php echo esc_html(get_the_title((int) get_post_meta($e->ID, 'program_id', true))); ?> — <span class="cab-st cab-st--<?php echo esc_attr($s); ?>"><?php echo esc_html($statuses[$s] ?? $s); ?></span></div>
                        <?php endforeach; ?>
                    </td>
                    <td><?php echo count($files); ?><?php echo $unchecked ? ' <span class="cab-st cab-st--new">на проверке: ' . $unchecked . '</span>' : ''; ?></td>
                    <td><?php echo esc_html(depo_date($u->user_registered, 'd.m.Y')); ?></td>
                    <td><?php echo esc_html(depo_date((string) get_user_meta($u->ID, 'depo_last_login', true), 'd.m.Y H:i') ?: '—'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
        $pages = (int) ceil($total / $per);
        if ($pages > 1) {
            echo '<div class="tablenav"><div class="tablenav-pages">' . paginate_links(['base' => add_query_arg('paged', '%#%'), 'format' => '', 'current' => $paged, 'total' => $pages]) . '</div></div>';
        }
        ?>
        <h2 id="cab-new-student">Добавить слушателя</h2>
        <p class="description">Например, если человек записался по телефону. Слушатель получит письмо со ссылкой для установки пароля.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="cab-inline-form">
            <input type="hidden" name="action" value="depo_cab_admin">
            <input type="hidden" name="op" value="create">
            <?php wp_nonce_field('depo_cab_admin'); ?>
            <input name="last_name" placeholder="Фамилия" required>
            <input name="first_name" placeholder="Имя" required>
            <input name="middle_name" placeholder="Отчество">
            <input type="email" name="email" placeholder="Email" required>
            <input name="phone" placeholder="Телефон" required>
            <?php submit_button('Создать', 'primary', '', false); ?>
        </form>
    </div>
    <?php
}

function depo_cab_admin_form(string $op, int $student, array $fields, string $button, string $class = 'button'): string
{
    $html = '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="cab-inline-form">';
    $html .= '<input type="hidden" name="action" value="depo_cab_admin"><input type="hidden" name="op" value="' . esc_attr($op) . '"><input type="hidden" name="student" value="' . $student . '">';
    $html .= wp_nonce_field('depo_cab_admin', '_wpnonce', true, false);
    foreach ($fields as $k => $v) {
        $html .= is_string($k) ? '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr((string) $v) . '">' : $v;
    }
    return $html . '<button type="submit" class="' . esc_attr($class) . '">' . esc_html($button) . '</button></form>';
}

function depo_cab_student_card(int $uid): void
{
    $u = get_userdata($uid);
    $statuses = depo_cab_enrollment_statuses();
    $blocked = (bool) get_user_meta($uid, 'depo_blocked', true);
    ?>
    <div class="wrap depo-cab-admin">
        <p><a href="<?php echo esc_url(admin_url('admin.php?page=depo-students')); ?>">← Все слушатели</a></p>
        <h1 class="wp-heading-inline"><?php echo esc_html(depo_cab_full_name($uid)); ?></h1>
        <?php if ($blocked) : ?><span class="cab-st cab-st--rejected">вход заблокирован</span><?php endif; ?>
        <hr class="wp-header-end">
        <?php depo_cab_admin_msg(); ?>
        <div class="cab-cards">
            <div class="postbox"><div class="inside">
                <h2>Профиль</h2>
                <table class="cab-props">
                    <tr><th>Email</th><td><a href="mailto:<?php echo esc_attr($u->user_email); ?>"><?php echo esc_html($u->user_email); ?></a></td></tr>
                    <tr><th>Телефон</th><td><?php echo esc_html((string) get_user_meta($uid, 'phone', true)); ?></td></tr>
                    <tr><th>Регистрация</th><td><?php echo esc_html(depo_date($u->user_registered, 'd.m.Y H:i')); ?> (<?php echo esc_html(get_user_meta($uid, 'registered_via', true) === 'cabinet' ? 'сам на сайте' : 'менеджер'); ?>)</td></tr>
                    <tr><th>Согласие на ПДн</th><td><?php echo esc_html(depo_date((string) get_user_meta($uid, 'consent_at', true), 'd.m.Y H:i') ?: '—'); ?></td></tr>
                    <tr><th>Последний вход</th><td><?php echo esc_html(depo_date((string) get_user_meta($uid, 'depo_last_login', true), 'd.m.Y H:i') ?: '—'); ?></td></tr>
                </table>
                <p class="cab-buttons">
                    <a class="button" href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . $uid)); ?>">Редактировать</a>
                    <?php echo depo_cab_admin_form('reset', $uid, [], 'Отправить ссылку для смены пароля'); ?>
                    <?php echo depo_cab_admin_form($blocked ? 'unblock' : 'block', $uid, [], $blocked ? 'Разблокировать' : 'Заблокировать вход'); ?>
                </p>
            </div></div>
            <div class="postbox"><div class="inside">
                <h2>Заявки на обучение</h2>
                <?php $en = depo_cab_user_enrollments($uid); ?>
                <?php if (!$en) : ?><p>Заявок нет.</p><?php endif; ?>
                <?php foreach ($en as $e) : $s = (string) get_post_meta($e->ID, 'status', true); ?>
                    <div class="cab-item">
                        <p><strong><?php echo esc_html(get_the_title((int) get_post_meta($e->ID, 'program_id', true))); ?></strong> · от <?php echo esc_html(get_the_date('d.m.Y', $e)); ?> · <span class="cab-st cab-st--<?php echo esc_attr($s); ?>"><?php echo esc_html($statuses[$s] ?? $s); ?></span></p>
                        <?php
                        $select = '<select name="status">';
                        foreach ($statuses as $k => $v) {
                            $select .= '<option value="' . esc_attr($k) . '" ' . selected($s, $k, false) . '>' . esc_html($v) . '</option>';
                        }
                        $select .= '</select>';
                        echo depo_cab_admin_form('status', $uid, ['enrollment' => $e->ID, $select], 'Изменить статус');
                        ?>
                        <a href="<?php echo esc_url(get_edit_post_link($e->ID)); ?>">Группа, сроки, комментарий →</a>
                    </div>
                <?php endforeach; ?>
                <p><a class="button button-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=depo_enrollment')); ?>">Новая заявка</a></p>
            </div></div>
        </div>
        <div class="postbox"><div class="inside">
            <h2>Документы слушателя</h2>
            <?php $files = depo_cab_user_files($uid); ?>
            <?php if (!$files) : ?><p>Документы не загружены.</p><?php else : ?>
                <table class="widefat striped">
                    <thead><tr><th>Вид</th><th>Файл</th><th>Загружен</th><th>Проверка</th></tr></thead>
                    <tbody>
                    <?php foreach ($files as $f) :
                        $rs = (string) get_post_meta($f->ID, 'review_status', true) ?: 'new';
                        $sel = '<select name="review_status">';
                        foreach (depo_cab_file_review_statuses() as $k => $v) {
                            $sel .= '<option value="' . esc_attr($k) . '" ' . selected($rs, $k, false) . '>' . esc_html($v) . '</option>';
                        }
                        $sel .= '</select><input name="review_note" placeholder="Комментарий" value="' . esc_attr((string) get_post_meta($f->ID, 'review_note', true)) . '">';
                        ?>
                        <tr>
                            <td><?php echo esc_html(depo_cab_student_file_kinds()[get_post_meta($f->ID, 'kind', true)] ?? ''); ?></td>
                            <td><a href="<?php echo esc_url(depo_cab_download_url($f->ID)); ?>" target="_blank"><?php echo esc_html((string) get_post_meta($f->ID, 'file_name', true)); ?></a></td>
                            <td><?php echo esc_html(get_the_date('d.m.Y H:i', $f)); ?></td>
                            <td><?php echo depo_cab_admin_form('review', $uid, ['file' => $f->ID, $sel], 'Сохранить'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div></div>
        <div class="postbox"><div class="inside">
            <h2>Персональные материалы</h2>
            <?php
            $own = get_posts(['post_type' => 'depo_material', 'post_status' => 'any', 'posts_per_page' => 50, 'meta_query' => [['key' => 'user_id', 'value' => $uid, 'type' => 'NUMERIC']]]);
            if (!$own) {
                echo '<p>Нет персональных материалов.</p>';
            } else {
                echo '<ul>';
                foreach ($own as $m) {
                    echo '<li><a href="' . esc_url(get_edit_post_link($m->ID)) . '">' . esc_html($m->post_title) . '</a> — ' . esc_html(depo_cab_material_kinds()[get_post_meta($m->ID, 'kind', true)] ?? '') . '</li>';
                }
                echo '</ul>';
            }
            ?>
            <p><a class="button" href="<?php echo esc_url(admin_url('post-new.php?post_type=depo_material&cab_user=' . $uid)); ?>">Разместить документ для слушателя</a></p>
        </div></div>
    </div>
    <?php
}

add_action('admin_post_depo_cab_admin', function () {
    check_admin_referer('depo_cab_admin');
    if (!depo_cab_can_manage()) {
        wp_die('Недостаточно прав.', '', ['response' => 403]);
    }
    $op = sanitize_key(wp_unslash($_POST['op'] ?? ''));
    $uid = absint($_POST['student'] ?? 0);
    $back = function (string $msg, int $student = 0): void {
        wp_safe_redirect(admin_url('admin.php?page=depo-students' . ($student ? '&student=' . $student : '') . '&cab_msg=' . $msg));
        exit;
    };

    if ($op === 'create') {
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        $last = sanitize_text_field(wp_unslash($_POST['last_name'] ?? ''));
        $first = sanitize_text_field(wp_unslash($_POST['first_name'] ?? ''));
        $phone = sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));
        if (!is_email($email) || mb_strlen($last) < 2 || mb_strlen($first) < 2 || strlen(preg_replace('/\D/', '', $phone)) < 10) {
            $back('invalid');
        }
        if (email_exists($email) || username_exists($email)) {
            $back('exists');
        }
        $new = wp_insert_user(['user_login' => $email, 'user_email' => $email, 'user_pass' => wp_generate_password(20), 'first_name' => $first, 'last_name' => $last, 'display_name' => $first . ' ' . $last, 'role' => 'depo_student']);
        if (is_wp_error($new)) {
            $back('invalid');
        }
        update_user_meta($new, 'middle_name', sanitize_text_field(wp_unslash($_POST['middle_name'] ?? '')));
        update_user_meta($new, 'phone', $phone);
        update_user_meta($new, 'registered_via', 'manager');
        depo_cab_link_leads($new, $email);
        depo_cab_send_set_password($new, true);
        $back('created', (int) $new);
    }
    if (!depo_cab_is_student($uid)) {
        $back('invalid');
    }
    switch ($op) {
        case 'status':
            $eid = absint($_POST['enrollment'] ?? 0);
            if ((int) get_post_meta($eid, 'user_id', true) === $uid) {
                depo_cab_set_status($eid, sanitize_key(wp_unslash($_POST['status'] ?? '')));
            }
            $back('status', $uid);
            break;
        case 'review':
            $fid = absint($_POST['file'] ?? 0);
            if ((int) get_post_meta($fid, 'user_id', true) === $uid) {
                depo_cab_save_review($fid, sanitize_key(wp_unslash($_POST['review_status'] ?? '')), sanitize_text_field(wp_unslash($_POST['review_note'] ?? '')));
            }
            $back('review', $uid);
            break;
        case 'block':
        case 'unblock':
            depo_cab_set_blocked($uid, $op === 'block');
            $back($op === 'block' ? 'blocked' : 'unblocked', $uid);
            break;
        case 'reset':
            depo_cab_send_set_password($uid, false);
            $back('reset', $uid);
            break;
    }
    $back('invalid', $uid);
});

function depo_cab_send_set_password(int $user_id, bool $welcome): void
{
    $u = get_userdata($user_id);
    $key = get_password_reset_key($u);
    if (is_wp_error($key)) {
        return;
    }
    $link = depo_cab_url('reset-password', ['key' => $key, 'login' => rawurlencode($u->user_login)]);
    depo_cab_mail($u->user_email, $welcome ? 'Доступ в личный кабинет слушателя' : 'Смена пароля личного кабинета', [
        'Здравствуйте, ' . $u->first_name . '!',
        '',
        $welcome ? 'Для вас создан личный кабинет слушателя учебного центра. Логин — ваш email: ' . $u->user_email : 'Учебный центр отправил вам ссылку для смены пароля.',
        'Чтобы задать пароль, перейдите по ссылке (действует 24 часа):',
        $link,
    ]);
}
