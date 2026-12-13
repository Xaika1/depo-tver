<?php
/**
 * Plugin Name: ДЕПО-ТВЕРЬ.РФ — ядро сайта
 * Description: Типы записей (программы, преподаватели, документы, отзывы, заявки), поля ACF, глобальные настройки организации, формы заявок, шорткоды.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: ДЕПО-ТВЕРЬ.РФ
 * Text Domain: depo-core
 */

if (!defined('ABSPATH')) {
    exit;
}

define('DEPO_CORE_VERSION', '1.0.0');
define('DEPO_CORE_DIR', plugin_dir_path(__FILE__));
define('DEPO_CORE_URL', plugin_dir_url(__FILE__));

require_once DEPO_CORE_DIR . 'inc/helpers.php';
require_once DEPO_CORE_DIR . 'inc/class-fields.php';
require_once DEPO_CORE_DIR . 'inc/post-types.php';
require_once DEPO_CORE_DIR . 'inc/schema.php';
require_once DEPO_CORE_DIR . 'inc/forms.php';
require_once DEPO_CORE_DIR . 'inc/shortcodes.php';
require_once DEPO_CORE_DIR . 'inc/admin.php';

if (defined('WP_CLI') && WP_CLI) {
    require_once DEPO_CORE_DIR . 'inc/cli-seed.php';
}

register_activation_hook(__FILE__, function () {
    depo_register_post_types();
    depo_set_default_options();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, 'flush_rewrite_rules');
