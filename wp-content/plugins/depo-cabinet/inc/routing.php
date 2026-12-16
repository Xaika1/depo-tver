<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_cab_sections(): array
{
    return [
        '' => ['title' => 'Личный кабинет', 'menu' => 'Обзор', 'icon' => 'users', 'auth' => true],
        'programs' => ['title' => 'Мои программы', 'menu' => 'Мои программы', 'icon' => 'cap', 'auth' => true],
        'applications' => ['title' => 'Заявки и статусы обучения', 'menu' => 'Заявки и статусы', 'icon' => 'clipboard', 'auth' => true],
        'materials' => ['title' => 'Учебные материалы', 'menu' => 'Учебные материалы', 'icon' => 'book', 'auth' => true],
        'documents' => ['title' => 'Мои документы', 'menu' => 'Мои документы', 'icon' => 'doc', 'auth' => true],
        'profile' => ['title' => 'Профиль и безопасность', 'menu' => 'Профиль', 'icon' => 'shield', 'auth' => true],
        'login' => ['title' => 'Вход в личный кабинет', 'auth' => false],
        'register' => ['title' => 'Регистрация слушателя', 'auth' => false],
        'lost-password' => ['title' => 'Восстановление пароля', 'auth' => false],
        'reset-password' => ['title' => 'Новый пароль', 'auth' => false],
    ];
}

function depo_cab_rewrite(): void
{
    add_rewrite_rule('^cabinet/?$', 'index.php?depo_cabinet=1', 'top');
    add_rewrite_rule('^cabinet/([a-z-]+)/?$', 'index.php?depo_cabinet=1&cab_section=$matches[1]', 'top');
}
add_action('init', 'depo_cab_rewrite');

add_filter('query_vars', function ($vars) {
    $vars[] = 'depo_cabinet';
    $vars[] = 'cab_section';
    return $vars;
});

function depo_cab_url(string $section = '', array $args = []): string
{
    $url = home_url('/cabinet/' . ($section !== '' ? $section . '/' : ''));
    return $args ? add_query_arg($args, $url) : $url;
}

function depo_is_cabinet(): bool
{
    return (bool) get_query_var('depo_cabinet');
}

function depo_cab_current(): string
{
    return (string) get_query_var('cab_section');
}

function depo_cab_title(): string
{
    return depo_cab_sections()[depo_cab_current()]['title'] ?? 'Личный кабинет';
}

add_action('parse_query', function (WP_Query $q) {
    if (!$q->is_main_query() || !$q->get('depo_cabinet')) {
        return;
    }
    $q->is_home = false;
    $q->is_page = false;
    $q->is_singular = false;
    $q->is_archive = false;
    if (!isset(depo_cab_sections()[(string) $q->get('cab_section')])) {
        $q->set_404();
    }
});

add_filter('posts_pre_query', function ($posts, WP_Query $q) {
    if ($q->is_main_query() && $q->get('depo_cabinet')) {
        $q->found_posts = 0;
        $q->max_num_pages = 0;
        return [];
    }
    return $posts;
}, 10, 2);

add_filter('pre_handle_404', function ($handled, $wp_query) {
    if ($wp_query->get('depo_cabinet')) {
        status_header($wp_query->is_404() ? 404 : 200);
        return true;
    }
    return $handled;
}, 10, 2);

add_action('template_redirect', function () {
    if (!depo_is_cabinet() || is_404()) {
        return;
    }
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow', true);
    $section = depo_cab_current();
    $needs_auth = depo_cab_sections()[$section]['auth'];
    if ($needs_auth && !is_user_logged_in()) {
        wp_safe_redirect(depo_cab_url('login', ['redirect_to' => rawurlencode(depo_cab_url($section))]));
        exit;
    }
    if (!$needs_auth && is_user_logged_in() && $section !== 'reset-password') {
        wp_safe_redirect(depo_cab_url());
        exit;
    }
}, 5);

add_filter('template_include', function ($template) {
    if (!depo_is_cabinet() || is_404()) {
        return $template;
    }
    return locate_template('cabinet.php') ?: DEPO_CAB_DIR . 'templates/cabinet.php';
}, 99);

add_filter('document_title_parts', function ($parts) {
    if (depo_is_cabinet() && !is_404()) {
        $parts['title'] = depo_cab_title();
    }
    return $parts;
});

add_filter('body_class', function ($classes) {
    if (depo_is_cabinet()) {
        $classes[] = 'is-cabinet';
    }
    return $classes;
});

add_filter('wp_robots', function ($robots) {
    if (depo_is_cabinet()) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
    }
    return $robots;
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('depo-cabinet', DEPO_CAB_URL . 'assets/cabinet.css', [], filemtime(DEPO_CAB_DIR . 'assets/cabinet.css'));
    if (depo_is_cabinet()) {
        wp_enqueue_script('depo-cabinet', DEPO_CAB_URL . 'assets/cabinet.js', [], filemtime(DEPO_CAB_DIR . 'assets/cabinet.js'), ['in_footer' => true, 'strategy' => 'defer']);
    }
}, 30);
