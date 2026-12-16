<?php
if (!defined('ABSPATH')) {
    exit;
}

const DEPO_CAB_LOGIN_LIMIT = 5;
const DEPO_CAB_LOGIN_WINDOW = 15 * MINUTE_IN_SECONDS;

$GLOBALS['depo_cab_result'] = null;

function depo_cab_result(?array $set = null): ?array
{
    if ($set !== null) {
        $GLOBALS['depo_cab_result'] = $set;
    }
    return $GLOBALS['depo_cab_result'];
}

function depo_cab_fail(string $message, array $errors = []): void
{
    depo_cab_result(['ok' => false, 'message' => $message, 'errors' => $errors, 'action' => sanitize_key(wp_unslash($_POST['depo_cab_action'] ?? ''))]);
}

function depo_cab_old(string $key): string
{
    return isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
}

function depo_cab_redirect(string $section, string $msg, array $args = []): void
{
    wp_safe_redirect(depo_cab_url($section, ['msg' => $msg] + $args));
    exit;
}

function depo_cab_throttle_key(string $scope, string $extra = ''): string
{
    $ip = function_exists('depo_client_ip') ? depo_client_ip() : sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
    return 'depo_cab_' . $scope . '_' . md5($ip . '|' . strtolower($extra));
}

function depo_cab_throttled(string $key, int $limit): bool
{
    return (int) get_transient($key) >= $limit;
}

function depo_cab_hit(string $key, int $ttl): void
{
    set_transient($key, (int) get_transient($key) + 1, $ttl);
}

function depo_cab_password_errors(string $pass, string $pass2): array
{
    $errors = [];
    if (mb_strlen($pass) < 8) {
        $errors['password'] = 'Пароль должен быть не короче 8 символов.';
    } elseif (!preg_match('/\p{L}/u', $pass) || !preg_match('/\d/', $pass)) {
        $errors['password'] = 'Пароль должен содержать буквы и цифры.';
    }
    if ($pass !== $pass2) {
        $errors['password2'] = 'Пароли не совпадают.';
    }
    return $errors;
}

function depo_cab_check_token(): bool
{
    if (!empty($_POST['website'])) {
        return false;
    }
    $token = sanitize_text_field(wp_unslash($_POST['token'] ?? ''));
    [$ts, $sig] = array_pad(explode('.', $token, 2), 2, '');
    return $ts && hash_equals(substr(wp_hash('depo_form|' . $ts), 0, 16), $sig) && (time() - (int) $ts) >= 2;
}

function depo_cab_safe_redirect_to(): string
{
    $to = isset($_REQUEST['redirect_to']) ? rawurldecode(wp_unslash($_REQUEST['redirect_to'])) : '';
    $to = wp_validate_redirect(esc_url_raw($to), '');
    return $to ?: depo_cab_url();
}

function depo_cab_do_login(): void
{
    $login = sanitize_text_field(wp_unslash($_POST['login'] ?? ''));
    $pass = (string) wp_unslash($_POST['password'] ?? '');
    $ip_key = depo_cab_throttle_key('login');
    $acc_key = depo_cab_throttle_key('login_acc', $login);
    if (depo_cab_throttled($ip_key, DEPO_CAB_LOGIN_LIMIT * 3) || depo_cab_throttled($acc_key, DEPO_CAB_LOGIN_LIMIT)) {
        depo_cab_fail('Слишком много неудачных попыток входа. Попробуйте через 15 минут или восстановите пароль.');
        return;
    }
    if ($login === '' || $pass === '') {
        depo_cab_fail('Введите email и пароль.', array_filter(['login' => $login === '' ? 'Введите email.' : '', 'password' => $pass === '' ? 'Введите пароль.' : '']));
        return;
    }
    $user = wp_signon([
        'user_login' => $login,
        'user_password' => $pass,
        'remember' => !empty($_POST['remember']),
    ], is_ssl());
    if (is_wp_error($user)) {
        depo_cab_hit($ip_key, DEPO_CAB_LOGIN_WINDOW);
        depo_cab_hit($acc_key, DEPO_CAB_LOGIN_WINDOW);
        depo_cab_fail('Неверный email или пароль.');
        return;
    }
    if (get_user_meta($user->ID, 'depo_blocked', true)) {
        wp_logout();
        depo_cab_fail('Доступ к личному кабинету приостановлен. Обратитесь в учебный центр.');
        return;
    }
    delete_transient($acc_key);
    update_user_meta($user->ID, 'depo_last_login', current_time('mysql'));
    $to = in_array('depo_student', (array) $user->roles, true) ? depo_cab_safe_redirect_to() : admin_url();
    wp_safe_redirect($to);
    exit;
}

function depo_cab_do_register(): void
{
    if (!depo_cab_registration_open()) {
        depo_cab_fail('Регистрация временно закрыта.');
        return;
    }
    if (!depo_cab_check_token()) {
        depo_cab_fail('Форма устарела. Обновите страницу и попробуйте снова.');
        return;
    }
    $rl = depo_cab_throttle_key('register');
    if (depo_cab_throttled($rl, 3)) {
        depo_cab_fail('Слишком много регистраций с вашего адреса. Попробуйте позже.');
        return;
    }

    $last = depo_cab_old('last_name');
    $first = depo_cab_old('first_name');
    $middle = depo_cab_old('middle_name');
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $phone = depo_cab_old('phone');
    $pass = (string) wp_unslash($_POST['password'] ?? '');
    $pass2 = (string) wp_unslash($_POST['password2'] ?? '');

    $errors = [];
    foreach (['last_name' => $last, 'first_name' => $first] as $k => $v) {
        if (mb_strlen($v) < 2 || mb_strlen($v) > 60 || !preg_match('/^[\p{L}\s\-]+$/u', $v)) {
            $errors[$k] = $k === 'last_name' ? 'Укажите фамилию.' : 'Укажите имя.';
        }
    }
    if ($middle !== '' && !preg_match('/^[\p{L}\s\-]{2,60}$/u', $middle)) {
        $errors['middle_name'] = 'Проверьте отчество.';
    }
    if (!is_email($email)) {
        $errors['email'] = 'Укажите корректный email.';
    } elseif (email_exists($email) || username_exists($email)) {
        $errors['email'] = 'Пользователь с таким email уже зарегистрирован. Войдите или восстановите пароль.';
    }
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) < 10 || strlen($digits) > 15) {
        $errors['phone'] = 'Укажите телефон полностью.';
    }
    $errors += depo_cab_password_errors($pass, $pass2);
    if (empty($_POST['consent'])) {
        $errors['consent'] = 'Необходимо согласие на обработку персональных данных.';
    }
    if ($errors) {
        depo_cab_fail('Проверьте заполнение формы.', $errors);
        return;
    }

    $user_id = wp_insert_user([
        'user_login' => $email,
        'user_email' => $email,
        'user_pass' => $pass,
        'first_name' => $first,
        'last_name' => $last,
        'display_name' => trim($first . ' ' . $last),
        'role' => 'depo_student',
        'show_admin_bar_front' => 'false',
    ]);
    if (is_wp_error($user_id)) {
        depo_cab_fail('Не удалось создать учётную запись. Попробуйте позже.');
        return;
    }
    depo_cab_hit($rl, HOUR_IN_SECONDS);
    update_user_meta($user_id, 'middle_name', $middle);
    update_user_meta($user_id, 'phone', $phone);
    update_user_meta($user_id, 'consent_at', current_time('mysql'));
    update_user_meta($user_id, 'consent_policy', (string) depo_legal_url('privacy'));
    update_user_meta($user_id, 'registered_via', 'cabinet');

    depo_cab_link_leads($user_id, $email);
    do_action('depo_cab_registered', $user_id);

    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, false, is_ssl());
    depo_cab_redirect('', 'welcome');
}

function depo_cab_do_lost_password(): void
{
    $rl = depo_cab_throttle_key('lost');
    if (depo_cab_throttled($rl, 5)) {
        depo_cab_fail('Слишком много запросов. Попробуйте через час.');
        return;
    }
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    if (!is_email($email)) {
        depo_cab_fail('Укажите email, который вы использовали при регистрации.', ['email' => 'Укажите корректный email.']);
        return;
    }
    depo_cab_hit($rl, HOUR_IN_SECONDS);
    $user = get_user_by('email', $email);
    if ($user && !get_user_meta($user->ID, 'depo_blocked', true)) {
        $key = get_password_reset_key($user);
        if (!is_wp_error($key)) {
            $link = depo_cab_url('reset-password', ['key' => $key, 'login' => rawurlencode($user->user_login)]);
            depo_cab_mail($user->user_email, 'Восстановление пароля', [
                'Здравствуйте, ' . $user->first_name . '!',
                '',
                'Кто-то запросил восстановление пароля к личному кабинету слушателя.',
                'Чтобы задать новый пароль, перейдите по ссылке (действует 24 часа):',
                $link,
                '',
                'Если вы не запрашивали восстановление, просто проигнорируйте это письмо — пароль останется прежним.',
            ]);
        }
    }
    depo_cab_redirect('lost-password', 'sent');
}

function depo_cab_reset_user()
{
    $key = sanitize_text_field(wp_unslash($_REQUEST['key'] ?? ''));
    $login = sanitize_user(rawurldecode(wp_unslash($_REQUEST['login'] ?? '')));
    if ($key === '' || $login === '') {
        return new WP_Error('invalid', 'Ссылка недействительна.');
    }
    return check_password_reset_key($key, $login);
}

function depo_cab_do_reset_password(): void
{
    $user = depo_cab_reset_user();
    if (is_wp_error($user)) {
        depo_cab_fail('Ссылка для восстановления устарела или уже использована. Запросите новую.');
        return;
    }
    $pass = (string) wp_unslash($_POST['password'] ?? '');
    $pass2 = (string) wp_unslash($_POST['password2'] ?? '');
    $errors = depo_cab_password_errors($pass, $pass2);
    if ($errors) {
        depo_cab_fail('Проверьте пароль.', $errors);
        return;
    }
    reset_password($user, $pass);
    WP_Session_Tokens::get_instance($user->ID)->destroy_all();
    delete_transient(depo_cab_throttle_key('login_acc', $user->user_email));
    depo_cab_redirect('login', 'reset');
}

function depo_cab_registration_open(): bool
{
    return (bool) get_option('depo_cab_registration', 1);
}

function depo_cab_handle_post(): void
{
    if (!depo_cab_is_post_request()) {
        return;
    }
    $action = sanitize_key(wp_unslash($_POST['depo_cab_action'] ?? ''));
    $nonce = sanitize_text_field(wp_unslash($_POST['_depo_cab'] ?? ''));
    if (!$action) {
        return;
    }
    if (!wp_verify_nonce($nonce, 'depo_cab_' . $action)) {
        depo_cab_fail('Сессия формы истекла. Обновите страницу и повторите действие.');
        return;
    }
    $guest = [
        'login' => 'depo_cab_do_login',
        'register' => 'depo_cab_do_register',
        'lost_password' => 'depo_cab_do_lost_password',
        'reset_password' => 'depo_cab_do_reset_password',
    ];
    if (isset($guest[$action])) {
        $guest[$action]();
        return;
    }
    if (!is_user_logged_in()) {
        return;
    }
    $fn = 'depo_cab_action_' . $action;
    if (function_exists($fn)) {
        $fn(get_current_user_id());
    }
}

function depo_cab_is_post_request(): bool
{
    return depo_is_cabinet() && strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? 'GET'))) === 'POST';
}
add_action('template_redirect', 'depo_cab_handle_post', 10);

add_action('wp_logout', function () {
    if (isset($_GET['depo_cab'])) {
        wp_safe_redirect(depo_cab_url('login', ['msg' => 'logout']));
        exit;
    }
});

function depo_cab_logout_url(): string
{
    return add_query_arg('depo_cab', 1, wp_logout_url());
}

function depo_cab_form_open(string $action, string $extra = ''): string
{
    $GLOBALS['depo_cab_form'] = $action;
    $html = '<form class="cab-form" method="post" action="" novalidate ' . $extra . '>';
    $html .= '<input type="hidden" name="depo_cab_action" value="' . esc_attr($action) . '">';
    $html .= wp_nonce_field('depo_cab_' . $action, '_depo_cab', false, false);
    return $html;
}
