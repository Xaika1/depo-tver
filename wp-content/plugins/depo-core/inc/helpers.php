<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('depo_opt')) {
    function depo_opt(string $key, $default = '')
    {
        $value = get_option('options_' . $key, null);
        if ($value === null || $value === '' || $value === false) {
            return $default;
        }
        return $value;
    }
}

if (!function_exists('depo_meta')) {
    function depo_meta(string $key, $post_id = null)
    {
        $post_id = $post_id ?: get_the_ID();
        return $post_id ? get_post_meta($post_id, $key, true) : '';
    }
}

if (!function_exists('depo_phone_href')) {
    function depo_phone_href(string $phone): string
    {
        return 'tel:' . preg_replace('/[^\d+]/', '', $phone);
    }
}

function depo_normalize_date($value): string
{
    if (!$value) {
        return '';
    }
    $value = (string) $value;
    if (preg_match('/^\d{8}$/', $value)) {
        return substr($value, 0, 4) . '-' . substr($value, 4, 2) . '-' . substr($value, 6, 2);
    }
    return $value;
}

function depo_date($value, string $format = 'd.m.Y'): string
{
    $value = depo_normalize_date($value);
    if (!$value) {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date_i18n($format, $ts) : $value;
}

function depo_file_url($value): string
{
    if (!$value) {
        return '';
    }
    if (is_array($value)) {
        $value = $value['ID'] ?? ($value['id'] ?? '');
    }
    if (is_numeric($value)) {
        return (string) wp_get_attachment_url((int) $value);
    }
    return esc_url_raw((string) $value);
}

function depo_image_id($value): int
{
    if (is_array($value)) {
        return (int) ($value['ID'] ?? ($value['id'] ?? 0));
    }
    return (int) $value;
}

function depo_table_rows($text, int $cols = 0): array
{
    $rows = [];
    foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $cells = array_map('trim', explode('|', $line));
        if ($cols > 0) {
            $cells = array_pad(array_slice($cells, 0, $cols), $cols, '');
        }
        $rows[] = $cells;
    }
    return $rows;
}

function depo_lines($text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text))));
}

function depo_term_names($post_id, string $taxonomy): string
{
    $terms = get_the_terms($post_id, $taxonomy);
    if (!$terms || is_wp_error($terms)) {
        return '';
    }
    return implode(', ', wp_list_pluck($terms, 'name'));
}

function depo_file_info($attachment): array
{
    $id = depo_image_id($attachment);
    if (!$id) {
        return [];
    }
    $path = get_attached_file($id);
    $url = wp_get_attachment_url($id);
    if (!$url) {
        return [];
    }
    $ext = strtoupper(pathinfo($path ?: $url, PATHINFO_EXTENSION));
    $size = ($path && file_exists($path)) ? size_format(filesize($path), 1) : '';
    return ['url' => $url, 'ext' => $ext, 'size' => $size];
}

function depo_translit(string $text): string
{
    static $map = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e', 'ж' => 'zh',
        'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
        'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'kh', 'ц' => 'ts',
        'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu',
        'я' => 'ya',
    ];
    $text = mb_strtolower($text, 'UTF-8');
    return strtr($text, $map);
}

add_filter('sanitize_title', function ($title, $raw_title = '', $context = 'display') {
    if ($context === 'save' && preg_match('/[а-яё]/iu', (string) $raw_title)) {
        return sanitize_title_with_dashes(depo_translit((string) $raw_title), '', 'save');
    }
    return $title;
}, 9, 3);

add_filter('sanitize_file_name', function ($name) {
    if (preg_match('/[а-яё]/iu', $name)) {
        $name = depo_translit($name);
    }
    return $name;
}, 9);

function depo_set_default_options(): void
{
    $defaults = [
        'brand_name' => 'ДЕПО-ТВЕРЬ.РФ',
        'brand_tagline' => "Профессиональное обучение\nРабочие профессии\nПовышение квалификации",
        'ip_full_name' => 'Индивидуальный предприниматель Бакланов Александр Геннадьевич',
        'ip_short_name' => 'ИП Бакланов Александр Геннадьевич',
        'inn' => '691503988752',
        'ogrnip' => '326690000024354',
        'address' => 'г. Тверь, улица Левитана, дом 52, нежилое помещение XI',
        'address_short' => 'г. Тверь, ул. Левитана, 52, нежилое помещение XI',
        'phone' => '+7 (915) 733-35-34',
        'email' => 'avtoprodir@mail.ru',
        'notify_email' => 'avtoprodir@mail.ru',
        'work_hours' => '',
        'footer_about' => 'Профессиональное обучение рабочим профессиям, переподготовка и повышение квалификации в Твери.',
        'map_link' => 'https://yandex.ru/maps/?text=' . rawurlencode('Тверь, улица Левитана, 52'),
    ];
    foreach ($defaults as $key => $value) {
        if (get_option('options_' . $key, null) === null) {
            update_option('options_' . $key, $value, true);
        }
    }
}

function depo_is_demo(): bool
{
    return (bool) depo_opt('demo_mode', 0);
}
