<?php
if (!defined('ABSPATH')) {
    exit;
}

final class Depo_Fields
{
    private static array $option_pages = [];
    private static array $boxes = [];
    private static bool $booted = false;

    public static function acf_pro(): bool
    {
        return function_exists('acf_add_options_page') && function_exists('acf_add_local_field_group');
    }

    public static function acf(): bool
    {
        return function_exists('acf_add_local_field_group');
    }

    public static function options_page(string $slug, string $title, array $tabs, string $parent = ''): void
    {
        self::$option_pages[$slug] = compact('slug', 'title', 'tabs', 'parent');
        self::boot();
    }

    public static function post_box(string $id, string $title, array $post_types, array $fields, string $context = 'normal'): void
    {
        self::$boxes[$id] = compact('id', 'title', 'post_types', 'fields', 'context');
        self::boot();
    }

    public static function option_fields(string $slug): array
    {
        $fields = [];
        foreach (self::$option_pages[$slug]['tabs'] ?? [] as $tab) {
            $fields = array_merge($fields, $tab['fields']);
        }
        return $fields;
    }

    private static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;
        add_action('acf/init', [self::class, 'register_acf']);
        add_action('admin_menu', [self::class, 'register_native_pages'], 20);
        add_action('admin_init', [self::class, 'save_native_page']);
        add_action('add_meta_boxes', [self::class, 'register_native_boxes']);
        add_action('save_post', [self::class, 'save_native_box'], 10, 2);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
    }

    public static function assets($hook): void
    {
        wp_enqueue_media();
        wp_enqueue_style('depo-admin', DEPO_CORE_URL . 'assets/admin.css', [], DEPO_CORE_VERSION);
        wp_enqueue_script('depo-admin', DEPO_CORE_URL . 'assets/admin.js', ['jquery'], DEPO_CORE_VERSION, true);
    }

    private static function acf_field(array $f, string $prefix): array
    {
        $base = [
            'key' => 'field_' . $prefix . '_' . $f['key'],
            'name' => $f['key'],
            'label' => $f['label'],
            'instructions' => $f['help'] ?? '',
            'required' => !empty($f['required']) ? 1 : 0,
            'default_value' => $f['default'] ?? '',
        ];
        switch ($f['type']) {
            case 'textarea':
                return $base + ['type' => 'textarea', 'rows' => $f['rows'] ?? 4, 'new_lines' => ''];
            case 'table':
                $cols = implode(' | ', $f['cols'] ?? []);
                $base['instructions'] = trim(($f['help'] ?? '') . "\nОдна строка — одна запись. Колонки разделяются символом «|»: " . $cols);
                return $base + ['type' => 'textarea', 'rows' => 6, 'new_lines' => ''];
            case 'wysiwyg':
                return $base + ['type' => 'wysiwyg', 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1];
            case 'image':
                return $base + ['type' => 'image', 'return_format' => 'id', 'preview_size' => 'medium', 'library' => 'all'];
            case 'file':
                return $base + ['type' => 'file', 'return_format' => 'id', 'library' => 'all'];
            case 'date':
                return $base + ['type' => 'date_picker', 'display_format' => 'd.m.Y', 'return_format' => 'Y-m-d', 'first_day' => 1];
            case 'checkbox':
                return $base + ['type' => 'true_false', 'ui' => 1, 'message' => $f['message'] ?? ''];
            case 'select':
                return $base + ['type' => 'select', 'choices' => $f['choices'], 'allow_null' => 1, 'return_format' => 'value'];
            case 'number':
                return $base + ['type' => 'number'];
            case 'email':
                return $base + ['type' => 'email'];
            case 'url':
                return $base + ['type' => 'url'];
            default:
                return $base + ['type' => 'text'];
        }
    }

    public static function register_acf(): void
    {
        foreach (self::$boxes as $box) {
            $location = [];
            foreach ($box['post_types'] as $pt) {
                $location[] = [['param' => 'post_type', 'operator' => '==', 'value' => $pt]];
            }
            acf_add_local_field_group([
                'key' => 'group_depo_' . $box['id'],
                'title' => $box['title'],
                'fields' => array_map(fn($f) => self::acf_field($f, $box['id']), $box['fields']),
                'location' => $location,
                'position' => $box['context'] === 'side' ? 'side' : 'normal',
                'style' => 'default',
            ]);
        }
        if (!self::acf_pro()) {
            return;
        }
        foreach (self::$option_pages as $page) {
            $args = [
                'page_title' => $page['title'],
                'menu_title' => $page['title'],
                'menu_slug' => $page['slug'],
                'capability' => 'manage_options',
                'redirect' => false,
                'post_id' => 'options',
                'autoload' => true,
            ];
            if ($page['parent']) {
                $args['parent_slug'] = $page['parent'];
            } else {
                $args['icon_url'] = 'dashicons-building';
                $args['position'] = 3;
            }
            acf_add_options_page($args);
            $fields = [];
            foreach ($page['tabs'] as $tab_key => $tab) {
                $fields[] = ['key' => 'field_tab_' . $page['slug'] . '_' . $tab_key, 'label' => $tab['title'], 'type' => 'tab', 'placement' => 'left'];
                if (!empty($tab['note'])) {
                    $fields[] = ['key' => 'field_msg_' . $page['slug'] . '_' . $tab_key, 'label' => '', 'type' => 'message', 'message' => $tab['note']];
                }
                foreach ($tab['fields'] as $f) {
                    $fields[] = self::acf_field($f, $page['slug']);
                }
            }
            acf_add_local_field_group([
                'key' => 'group_depo_opt_' . $page['slug'],
                'title' => $page['title'],
                'fields' => $fields,
                'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => $page['slug']]]],
            ]);
        }
    }

    public static function register_native_pages(): void
    {
        if (self::acf_pro()) {
            return;
        }
        foreach (self::$option_pages as $page) {
            $cb = fn() => self::render_native_page($page['slug']);
            if ($page['parent']) {
                add_submenu_page($page['parent'], $page['title'], $page['title'], 'manage_options', $page['slug'], $cb);
            } else {
                add_menu_page($page['title'], $page['title'], 'manage_options', $page['slug'], $cb, 'dashicons-building', 3);
            }
        }
    }

    private static function render_native_page(string $slug): void
    {
        $page = self::$option_pages[$slug];
        $tabs = $page['tabs'];
        $current = isset($_GET['tab'], $tabs[$_GET['tab']]) ? sanitize_key($_GET['tab']) : array_key_first($tabs);
        echo '<div class="wrap depo-options"><h1>' . esc_html($page['title']) . '</h1>';
        if (isset($_GET['updated'])) {
            echo '<div class="notice notice-success is-dismissible"><p>Настройки сохранены.</p></div>';
        }
        echo '<nav class="nav-tab-wrapper">';
        foreach ($tabs as $key => $tab) {
            $url = add_query_arg(['page' => $slug, 'tab' => $key], admin_url('admin.php'));
            printf('<a href="%s" class="nav-tab %s">%s</a>', esc_url($url), $key === $current ? 'nav-tab-active' : '', esc_html($tab['title']));
        }
        echo '</nav><form method="post">';
        wp_nonce_field('depo_opts_' . $slug, '_depo_opts');
        printf('<input type="hidden" name="depo_opts_page" value="%s"><input type="hidden" name="depo_opts_tab" value="%s">', esc_attr($slug), esc_attr($current));
        if (!empty($tabs[$current]['note'])) {
            echo '<div class="notice notice-info inline"><p>' . wp_kses_post($tabs[$current]['note']) . '</p></div>';
        }
        echo '<table class="form-table" role="presentation">';
        foreach ($tabs[$current]['fields'] as $f) {
            self::render_row($f, get_option('options_' . $f['key'], $f['default'] ?? ''), 'depo_f');
        }
        echo '</table>';
        submit_button('Сохранить');
        echo '</form></div>';
    }

    public static function save_native_page(): void
    {
        if (empty($_POST['depo_opts_page']) || empty($_POST['_depo_opts'])) {
            return;
        }
        $slug = sanitize_key(wp_unslash($_POST['depo_opts_page']));
        if (!isset(self::$option_pages[$slug]) || !current_user_can('manage_options') || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_depo_opts'])), 'depo_opts_' . $slug)) {
            return;
        }
        $tab = sanitize_key(wp_unslash($_POST['depo_opts_tab'] ?? ''));
        $fields = self::$option_pages[$slug]['tabs'][$tab]['fields'] ?? [];
        $input = wp_unslash($_POST['depo_f'] ?? []);
        foreach ($fields as $f) {
            update_option('options_' . $f['key'], self::sanitize($f, $input[$f['key']] ?? ''), true);
        }
        wp_safe_redirect(add_query_arg(['page' => $slug, 'tab' => $tab, 'updated' => 1], admin_url('admin.php')));
        exit;
    }

    public static function register_native_boxes(): void
    {
        if (self::acf()) {
            return;
        }
        foreach (self::$boxes as $box) {
            add_meta_box('depo_' . $box['id'], $box['title'], function ($post) use ($box) {
                wp_nonce_field('depo_box_' . $box['id'], '_depo_box_' . $box['id']);
                echo '<table class="form-table depo-box" role="presentation">';
                foreach ($box['fields'] as $f) {
                    $value = metadata_exists('post', $post->ID, $f['key']) ? get_post_meta($post->ID, $f['key'], true) : ($f['default'] ?? '');
                    self::render_row($f, $value, 'depo_m');
                }
                echo '</table>';
            }, $box['post_types'], $box['context']);
        }
    }

    public static function save_native_box(int $post_id, WP_Post $post): void
    {
        if (self::acf() || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
            return;
        }
        $input = wp_unslash($_POST['depo_m'] ?? []);
        foreach (self::$boxes as $box) {
            $nonce = $_POST['_depo_box_' . $box['id']] ?? '';
            if (!in_array($post->post_type, $box['post_types'], true) || !$nonce || !wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), 'depo_box_' . $box['id'])) {
                continue;
            }
            foreach ($box['fields'] as $f) {
                update_post_meta($post_id, $f['key'], self::sanitize($f, $input[$f['key']] ?? ''));
            }
        }
    }

    private static function sanitize(array $f, $value)
    {
        switch ($f['type']) {
            case 'textarea':
            case 'table':
                return sanitize_textarea_field((string) $value);
            case 'wysiwyg':
                return wp_kses_post((string) $value);
            case 'image':
            case 'file':
                return absint($value) ?: '';
            case 'number':
                return $value === '' ? '' : (0 + str_replace(',', '.', (string) $value));
            case 'email':
                return sanitize_email((string) $value);
            case 'url':
                return esc_url_raw((string) $value);
            case 'checkbox':
                return $value ? 1 : 0;
            case 'date':
                return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value) ? $value : '';
            case 'select':
                return array_key_exists((string) $value, $f['choices']) ? (string) $value : '';
            default:
                return sanitize_text_field((string) $value);
        }
    }

    private static function render_row(array $f, $value, string $name_base): void
    {
        $id = 'depo-' . $f['key'];
        $name = $name_base . '[' . $f['key'] . ']';
        echo '<tr><th scope="row"><label for="' . esc_attr($id) . '">' . esc_html($f['label']) . '</label></th><td>';
        switch ($f['type']) {
            case 'textarea':
            case 'table':
                printf('<textarea id="%s" name="%s" rows="%d" class="large-text">%s</textarea>', esc_attr($id), esc_attr($name), $f['type'] === 'table' ? 6 : ($f['rows'] ?? 4), esc_textarea((string) $value));
                if ($f['type'] === 'table') {
                    echo '<p class="description">Одна строка — одна запись. Колонки через «|»: <code>' . esc_html(implode(' | ', $f['cols'] ?? [])) . '</code></p>';
                }
                break;
            case 'wysiwyg':
                wp_editor((string) $value, $id, ['textarea_name' => $name, 'textarea_rows' => 8, 'media_buttons' => true]);
                break;
            case 'image':
            case 'file':
                $url = $value ? wp_get_attachment_url((int) $value) : '';
                $preview = ($f['type'] === 'image' && $value) ? wp_get_attachment_image((int) $value, 'thumbnail') : ($url ? '<a href="' . esc_url($url) . '" target="_blank">' . esc_html(basename($url)) . '</a>' : '');
                printf(
                    '<div class="depo-media" data-type="%s"><input type="hidden" id="%s" name="%s" value="%s"><div class="depo-media__preview">%s</div><button type="button" class="button depo-media__pick">Выбрать</button> <button type="button" class="button-link-delete depo-media__clear">Удалить</button></div>',
                    esc_attr($f['type']), esc_attr($id), esc_attr($name), esc_attr((string) $value), $preview
                );
                break;
            case 'checkbox':
                printf('<label><input type="hidden" name="%2$s" value="0"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>', esc_attr($id), esc_attr($name), checked((bool) $value, true, false), esc_html($f['message'] ?? 'Да'));
                break;
            case 'select':
                printf('<select id="%s" name="%s"><option value="">—</option>', esc_attr($id), esc_attr($name));
                foreach ($f['choices'] as $k => $label) {
                    printf('<option value="%s" %s>%s</option>', esc_attr($k), selected((string) $value, (string) $k, false), esc_html($label));
                }
                echo '</select>';
                break;
            case 'date':
                printf('<input type="date" id="%s" name="%s" value="%s">', esc_attr($id), esc_attr($name), esc_attr(depo_normalize_date($value)));
                break;
            default:
                $type = in_array($f['type'], ['number', 'email', 'url'], true) ? $f['type'] : 'text';
                printf('<input type="%s" id="%s" name="%s" value="%s" class="regular-text" %s>', $type, esc_attr($id), esc_attr($name), esc_attr((string) $value), $type === 'number' ? 'step="any"' : '');
        }
        if (!empty($f['help'])) {
            echo '<p class="description">' . wp_kses_post($f['help']) . '</p>';
        }
        echo '</td></tr>';
    }
}
