<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_cab_action_apply(int $user_id): void
{
    $program_id = absint($_POST['program_id'] ?? 0);
    $comment = sanitize_textarea_field(wp_unslash($_POST['comment'] ?? ''));
    if (get_post_type($program_id) !== 'edu_program' || get_post_status($program_id) !== 'publish') {
        depo_cab_fail('Выберите программу обучения.', ['program_id' => 'Выберите программу.']);
        return;
    }
    if (depo_cab_has_open_enrollment($user_id, $program_id)) {
        depo_cab_fail('Заявка на эту программу уже подана — её статус виден в разделе «Заявки и статусы».');
        return;
    }
    $rl = 'depo_cab_apply_' . $user_id;
    if ((int) get_transient($rl) >= 5) {
        depo_cab_fail('Слишком много заявок за короткое время. Попробуйте позже или позвоните нам.');
        return;
    }
    if (!depo_cab_create_enrollment($user_id, $program_id, mb_substr($comment, 0, 2000))) {
        depo_cab_fail('Не удалось сохранить заявку. Попробуйте позже.');
        return;
    }
    set_transient($rl, (int) get_transient($rl) + 1, HOUR_IN_SECONDS);
    depo_cab_redirect('applications', 'applied');
}

function depo_cab_action_cancel(int $user_id): void
{
    $id = absint($_POST['enrollment_id'] ?? 0);
    if (get_post_type($id) !== 'depo_enrollment' || (int) get_post_meta($id, 'user_id', true) !== $user_id) {
        depo_cab_fail('Заявка не найдена.');
        return;
    }
    if (!in_array(get_post_meta($id, 'status', true), ['new', 'review'], true)) {
        depo_cab_fail('Эту заявку уже нельзя отозвать — свяжитесь с учебным центром.');
        return;
    }
    depo_cab_set_status($id, 'cancelled', $user_id);
    depo_cab_redirect('applications', 'cancelled');
}

function depo_cab_action_upload(int $user_id): void
{
    $kind = sanitize_key(wp_unslash($_POST['kind'] ?? ''));
    $kinds = depo_cab_student_file_kinds();
    if (!isset($kinds[$kind])) {
        depo_cab_fail('Выберите вид документа.', ['kind' => 'Выберите вид документа.']);
        return;
    }
    if (count(depo_cab_user_files($user_id)) >= 30) {
        depo_cab_fail('Загружено максимальное количество документов. Удалите ненужные.');
        return;
    }
    if (empty($_POST['consent'])) {
        depo_cab_fail('Подтвердите согласие на обработку персональных данных.', ['consent' => 'Нужно согласие.']);
        return;
    }
    $stored = depo_cab_store_upload($_FILES['file'] ?? [], 'student', $user_id);
    if (is_wp_error($stored)) {
        depo_cab_fail($stored->get_error_message(), ['file' => $stored->get_error_message()]);
        return;
    }
    $id = wp_insert_post([
        'post_type' => 'depo_student_file',
        'post_status' => 'private',
        'post_title' => sprintf('%s — %s', depo_cab_full_name($user_id), $kinds[$kind]),
        'post_author' => $user_id,
    ]);
    if (!$id || is_wp_error($id)) {
        depo_cab_fail('Не удалось сохранить документ.');
        return;
    }
    depo_cab_save_file_meta($id, $stored);
    update_post_meta($id, 'user_id', $user_id);
    update_post_meta($id, 'kind', $kind);
    update_post_meta($id, 'review_status', 'new');
    update_post_meta($id, 'note', mb_substr(sanitize_text_field(wp_unslash($_POST['note'] ?? '')), 0, 200));
    do_action('depo_cab_file_uploaded', $id, $user_id);
    depo_cab_redirect('documents', 'uploaded');
}

function depo_cab_action_delete_file(int $user_id): void
{
    $id = absint($_POST['file_id'] ?? 0);
    if (get_post_type($id) !== 'depo_student_file' || (int) get_post_meta($id, 'user_id', true) !== $user_id) {
        depo_cab_fail('Документ не найден.');
        return;
    }
    if (get_post_meta($id, 'review_status', true) === 'accepted') {
        depo_cab_fail('Принятый документ удалить нельзя. Если он устарел — загрузите новый и сообщите менеджеру.');
        return;
    }
    wp_delete_post($id, true);
    depo_cab_redirect('documents', 'deleted');
}

function depo_cab_action_profile(int $user_id): void
{
    $user = get_userdata($user_id);
    $last = depo_cab_old('last_name');
    $first = depo_cab_old('first_name');
    $middle = depo_cab_old('middle_name');
    $phone = depo_cab_old('phone');
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $current = (string) wp_unslash($_POST['current_password'] ?? '');
    $notify = !empty($_POST['notify_email']) ? 1 : 0;

    $errors = [];
    foreach (['last_name' => $last, 'first_name' => $first] as $k => $v) {
        if (mb_strlen($v) < 2 || mb_strlen($v) > 60 || !preg_match('/^[\p{L}\s\-]+$/u', $v)) {
            $errors[$k] = 'Проверьте поле.';
        }
    }
    if ($middle !== '' && !preg_match('/^[\p{L}\s\-]{2,60}$/u', $middle)) {
        $errors['middle_name'] = 'Проверьте отчество.';
    }
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) < 10 || strlen($digits) > 15) {
        $errors['phone'] = 'Укажите телефон полностью.';
    }
    $email_changed = strtolower($email) !== strtolower($user->user_email);
    if (!is_email($email)) {
        $errors['email'] = 'Укажите корректный email.';
    } elseif ($email_changed) {
        if (email_exists($email) || username_exists($email)) {
            $errors['email'] = 'Этот email уже используется.';
        } elseif (!wp_check_password($current, $user->user_pass, $user_id)) {
            $errors['current_password'] = 'Для смены email введите текущий пароль.';
        }
    }
    if ($errors) {
        depo_cab_fail('Проверьте заполнение формы.', $errors);
        return;
    }
    $data = ['ID' => $user_id, 'first_name' => $first, 'last_name' => $last, 'display_name' => trim($first . ' ' . $last)];
    if ($email_changed) {
        $data['user_email'] = $email;
    }
    wp_update_user($data);
    update_user_meta($user_id, 'middle_name', $middle);
    update_user_meta($user_id, 'phone', $phone);
    update_user_meta($user_id, 'notify_email', $notify);
    if ($email_changed) {
        depo_cab_mail($user->user_email, 'Изменён email личного кабинета', [
            'Здравствуйте!',
            'Email вашего личного кабинета изменён на ' . $email . '.',
            'Если это сделали не вы — срочно свяжитесь с учебным центром.',
        ]);
    }
    depo_cab_redirect('profile', 'saved');
}

function depo_cab_action_password(int $user_id): void
{
    $user = get_userdata($user_id);
    $current = (string) wp_unslash($_POST['current_password'] ?? '');
    $pass = (string) wp_unslash($_POST['password'] ?? '');
    $pass2 = (string) wp_unslash($_POST['password2'] ?? '');
    $errors = [];
    if (!wp_check_password($current, $user->user_pass, $user_id)) {
        $errors['current_password'] = 'Текущий пароль введён неверно.';
    }
    $errors += depo_cab_password_errors($pass, $pass2);
    if ($errors) {
        depo_cab_fail('Пароль не изменён.', $errors);
        return;
    }
    wp_set_password($pass, $user_id);
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, false, is_ssl());
    depo_cab_redirect('profile', 'password');
}

function depo_cab_action_privacy(int $user_id): void
{
    $type = sanitize_key(wp_unslash($_POST['request'] ?? ''));
    $map = ['export' => 'export_personal_data', 'erase' => 'remove_personal_data'];
    if (!isset($map[$type])) {
        return;
    }
    $user = get_userdata($user_id);
    $request_id = wp_create_user_request($user->user_email, $map[$type], [], 'confirmed');
    if (is_wp_error($request_id)) {
        depo_cab_fail($request_id->get_error_code() === 'duplicate_request'
            ? 'Такой запрос уже отправлен и ожидает обработки.'
            : 'Не удалось создать запрос.');
        return;
    }
    do_action('depo_cab_privacy_request', $request_id, $type, $user_id);
    depo_cab_redirect('profile', 'privacy');
}

function depo_cab_messages(): array
{
    return [
        'welcome' => 'Регистрация завершена. Добро пожаловать в личный кабинет!',
        'applied' => 'Заявка отправлена. Менеджер учебного центра свяжется с вами и изменит статус заявки.',
        'cancelled' => 'Заявка отозвана.',
        'uploaded' => 'Документ загружен и отправлен на проверку.',
        'deleted' => 'Документ удалён.',
        'saved' => 'Профиль сохранён.',
        'password' => 'Пароль изменён.',
        'privacy' => 'Запрос отправлен администратору. Ответ придёт на ваш email.',
        'sent' => 'Если такой email зарегистрирован, на него отправлено письмо со ссылкой для восстановления пароля.',
        'reset' => 'Пароль изменён. Войдите с новым паролем.',
        'logout' => 'Вы вышли из личного кабинета.',
    ];
}
