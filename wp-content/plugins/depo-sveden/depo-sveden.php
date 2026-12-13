<?php
/**
 * Plugin Name: ДЕПО — Сведения об образовательной организации
 * Description: Раздел /sveden/ со специальной разметкой itemprop. Данные берутся из ACF (или встроенных полей), преподавателей и документов. Не зависит от Elementor: вывод через шаблон темы sveden.php, шорткоды [sveden section="..."] и [sveden_menu].
 * Version: 1.0.0
 * Requires PHP: 8.1
 * Author: ДЕПО-ТВЕРЬ.РФ
 */

if (!defined('ABSPATH')) {
    exit;
}

define('DEPO_SVEDEN_DIR', plugin_dir_path(__FILE__));
define('DEPO_SVEDEN_URL', plugin_dir_url(__FILE__));

require_once DEPO_SVEDEN_DIR . 'inc/sections.php';
require_once DEPO_SVEDEN_DIR . 'inc/fields.php';
require_once DEPO_SVEDEN_DIR . 'inc/render.php';
require_once DEPO_SVEDEN_DIR . 'inc/routing.php';

register_activation_hook(__FILE__, function () {
    depo_sveden_rewrite();
    flush_rewrite_rules();
});
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');

add_action('admin_notices', function () {
    if (!function_exists('depo_opt')) {
        echo '<div class="notice notice-error"><p>Плагин «Сведения об ОО» требует активный плагин «ДЕПО-ТВЕРЬ.РФ — ядро сайта».</p></div>';
    }
});
