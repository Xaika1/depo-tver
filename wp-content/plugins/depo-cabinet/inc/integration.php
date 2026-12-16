<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_cab_link_leads(int $user_id, string $email): void
{
    foreach (depo_cab_privacy_leads($email) as $lead) {
        if (!get_post_meta($lead->ID, 'user_id', true)) {
            update_post_meta($lead->ID, 'user_id', $user_id);
        }
    }
}

add_filter('depo_form_defaults', function ($defaults) {
    if (!is_user_logged_in()) {
        return $defaults;
    }
    $u = wp_get_current_user();
    return [
        'name' => trim($u->first_name . ' ' . $u->last_name) ?: $u->display_name,
        'phone' => (string) get_user_meta($u->ID, 'phone', true),
        'email' => $u->user_email,
    ] + $defaults;
});

add_action('depo_lead_created', function ($lead_id, $type) {
    if (!is_user_logged_in()) {
        return;
    }
    $user_id = get_current_user_id();
    update_post_meta($lead_id, 'user_id', $user_id);
    $program_id = (int) get_post_meta($lead_id, 'program_id', true);
    if ($type === 'enroll' && $program_id && depo_cab_is_student($user_id) && !depo_cab_has_open_enrollment($user_id, $program_id)) {
        $eid = depo_cab_create_enrollment($user_id, $program_id, (string) get_post_meta($lead_id, 'comment', true), 'site_form');
        if ($eid) {
            update_post_meta($lead_id, 'enrollment_id', $eid);
            update_post_meta($eid, 'lead_id', $lead_id);
        }
    }
}, 10, 2);

add_filter('depo_form_success_message', function ($message, $type) {
    if ($type === 'enroll' && depo_cab_is_student()) {
        return 'Заявка отправлена. Статус заявки можно отслеживать в личном кабинете.';
    }
    return $message;
}, 10, 2);

function depo_cab_header_link(string $class = 'icon-btn icon-btn--cabinet'): string
{
    $logged = is_user_logged_in();
    $url = $logged && !depo_cab_is_student() && current_user_can('edit_posts') ? admin_url() : depo_cab_url($logged ? '' : 'login');
    $label = $logged ? 'Кабинет' : 'Войти';
    return '<a class="' . esc_attr($class) . '" href="' . esc_url($url) . '" aria-label="Личный кабинет слушателя">' . depo_cab_icon('users') . '<span class="icon-btn__text">' . esc_html($label) . '</span></a>';
}

function depo_cab_program_cta(int $program_id): string
{
    if (!is_user_logged_in()) {
        return '<p class="cab-program-cta">Есть учётная запись? <a href="' . esc_url(depo_cab_url('login', ['redirect_to' => rawurlencode(depo_cab_url('programs', ['program' => $program_id]))])) . '">Войдите</a>, чтобы подать заявку из личного кабинета и следить за её статусом.</p>';
    }
    if (!depo_cab_is_student()) {
        return '';
    }
    if (depo_cab_has_open_enrollment(get_current_user_id(), $program_id)) {
        return '<p class="cab-program-cta">Вы уже подали заявку на эту программу. <a href="' . esc_url(depo_cab_url('applications')) . '">Статус заявки</a></p>';
    }
    return '<p class="cab-program-cta"><a class="btn btn--outline btn--block" href="' . esc_url(depo_cab_url('programs', ['program' => $program_id]) . '#apply') . '">Подать заявку из личного кабинета</a></p>';
}

add_filter('wp_sitemaps_add_provider', function ($provider, $name) {
    return $name === 'users' ? false : $provider;
}, 10, 2);
