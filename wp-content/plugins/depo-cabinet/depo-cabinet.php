<?php
/**
 * Plugin Name: ДЕПО-ТВЕРЬ.РФ — личный кабинет слушателя
 * Description: Регистрация и вход слушателей, восстановление пароля, заявки на обучение и статусы, учебные материалы и документы, управление слушателями в админ-панели.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Requires Plugins: depo-core
 * Author: ДЕПО-ТВЕРЬ.РФ
 * Text Domain: depo-cabinet
 */

if (!defined('ABSPATH')) {
    exit;
}

define('DEPO_CAB_VERSION', '1.0.0');
define('DEPO_CAB_DIR', plugin_dir_path(__FILE__));
define('DEPO_CAB_URL', plugin_dir_url(__FILE__));

require_once DEPO_CAB_DIR . 'inc/roles.php';
require_once DEPO_CAB_DIR . 'inc/data.php';
require_once DEPO_CAB_DIR . 'inc/storage.php';
require_once DEPO_CAB_DIR . 'inc/routing.php';
require_once DEPO_CAB_DIR . 'inc/auth.php';
require_once DEPO_CAB_DIR . 'inc/actions.php';
require_once DEPO_CAB_DIR . 'inc/render.php';
require_once DEPO_CAB_DIR . 'inc/notify.php';
require_once DEPO_CAB_DIR . 'inc/privacy.php';
require_once DEPO_CAB_DIR . 'inc/integration.php';

if (is_admin()) {
    require_once DEPO_CAB_DIR . 'inc/admin.php';
}

if (defined('WP_CLI') && WP_CLI) {
    require_once DEPO_CAB_DIR . 'inc/cli.php';
}

register_activation_hook(__FILE__, function () {
    depo_cab_add_roles();
    depo_cab_register_types();
    depo_cab_rewrite();
    depo_cab_storage_dir();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, 'flush_rewrite_rules');
