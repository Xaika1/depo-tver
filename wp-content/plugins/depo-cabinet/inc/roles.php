<?php
if (!defined('ABSPATH')) {
    exit;
}

const DEPO_CAB_CAP = 'depo_manage_students';

function depo_cab_add_roles(): void
{
    add_role('depo_student', 'Слушатель', ['read' => true]);

    $manager_caps = [
        'read' => true,
        'list_users' => true,
        'upload_files' => true,
        'edit_posts' => true,
        'edit_others_posts' => true,
        'read_private_posts' => true,
        'edit_private_posts' => true,
        DEPO_CAB_CAP => true,
    ];
    remove_role('depo_manager');
    add_role('depo_manager', 'Менеджер учебного центра', $manager_caps);

    $admin = get_role('administrator');
    if ($admin && !$admin->has_cap(DEPO_CAB_CAP)) {
        $admin->add_cap(DEPO_CAB_CAP);
    }
    update_option('depo_cab_roles_version', DEPO_CAB_VERSION);
}

add_action('init', function () {
    if (get_option('depo_cab_roles_version') !== DEPO_CAB_VERSION) {
        depo_cab_add_roles();
    }
}, 1);

function depo_cab_is_student(?int $user_id = null): bool
{
    $user = $user_id ? get_userdata($user_id) : wp_get_current_user();
    return $user && $user->exists() && in_array('depo_student', (array) $user->roles, true);
}

function depo_cab_can_manage(): bool
{
    return current_user_can(DEPO_CAB_CAP);
}

add_action('admin_init', function () {
    if (wp_doing_ajax() || !is_user_logged_in()) {
        return;
    }
    $script = basename(sanitize_text_field(wp_unslash($_SERVER['SCRIPT_NAME'] ?? '')));
    if ($script === 'admin-post.php') {
        return;
    }
    $user = wp_get_current_user();
    if (array_intersect((array) $user->roles, ['depo_student', 'subscriber']) && !current_user_can('edit_posts')) {
        wp_safe_redirect(depo_cab_url());
        exit;
    }
});

add_filter('show_admin_bar', function ($show) {
    return depo_cab_is_student() ? false : $show;
});

add_filter('login_redirect', function ($redirect, $requested, $user) {
    if ($user instanceof WP_User && in_array('depo_student', (array) $user->roles, true)) {
        return depo_cab_url();
    }
    return $redirect;
}, 10, 3);

add_filter('rest_endpoints', function ($endpoints) {
    if (!current_user_can('list_users')) {
        unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }
    return $endpoints;
});

add_action('template_redirect', function () {
    if (is_author()) {
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }
});

add_filter('map_meta_cap', function ($caps, $cap, $user_id, $args) {
    if (!in_array($cap, ['edit_user', 'delete_user', 'promote_user', 'remove_user'], true) || empty($args[0])) {
        return $caps;
    }
    $actor = get_userdata($user_id);
    $target = get_userdata((int) $args[0]);
    if (!$actor || !$target || !in_array('depo_manager', (array) $actor->roles, true)) {
        return $caps;
    }
    if ($cap === 'edit_user' && (in_array('depo_student', (array) $target->roles, true) || $target->ID === $user_id)) {
        return [DEPO_CAB_CAP];
    }
    return ['do_not_allow'];
}, 10, 4);

add_filter('editable_roles', function ($roles) {
    $user = wp_get_current_user();
    if (in_array('depo_manager', (array) $user->roles, true)) {
        return array_intersect_key($roles, ['depo_student' => true]);
    }
    return $roles;
});
