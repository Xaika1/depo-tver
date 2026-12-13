<?php
if (!defined('ABSPATH')) {
    exit;
}

define('DEPO_THEME_VERSION', '1.0.0');
define('DEPO_THEME_URI', get_stylesheet_directory_uri());
define('DEPO_THEME_DIR', get_stylesheet_directory());

if (!function_exists('depo_opt')) {
    function depo_opt(string $key, $default = '')
    {
        $v = get_option('options_' . $key, null);
        return ($v === null || $v === '' || $v === false) ? $default : $v;
    }
}
if (!function_exists('depo_meta')) {
    function depo_meta(string $key, $post_id = null)
    {
        return get_post_meta($post_id ?: get_the_ID(), $key, true);
    }
}
if (!function_exists('depo_phone_href')) {
    function depo_phone_href(string $phone): string
    {
        return 'tel:' . preg_replace('/[^\d+]/', '', $phone);
    }
}

require_once DEPO_THEME_DIR . '/inc/setup.php';
require_once DEPO_THEME_DIR . '/inc/template-tags.php';
require_once DEPO_THEME_DIR . '/inc/seo.php';
