<?php
if (!defined('ABSPATH')) {
    exit;
}

const DEPO_CAB_MAX_FILE = 10 * MB_IN_BYTES;

function depo_cab_storage_dir(): string
{
    $dir = defined('DEPO_PRIVATE_DIR') ? rtrim(DEPO_PRIVATE_DIR, '/\\') : WP_CONTENT_DIR . '/uploads/depo-private';
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    if (!file_exists($dir . '/.htaccess')) {
        file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    if (!file_exists($dir . '/index.php')) {
        file_put_contents($dir . '/index.php', "<?php\nhttp_response_code(403);\n");
    }
    return $dir;
}

function depo_cab_allowed_mimes(string $context): array
{
    $docs = [
        'pdf' => 'application/pdf',
        'jpg|jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];
    if ($context === 'material') {
        $docs += [
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'zip' => 'application/zip',
            'mp4' => 'video/mp4',
        ];
    }
    return $docs;
}

function depo_cab_store_upload(array $file, string $context, int $user_id)
{
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return new WP_Error('no_file', 'Выберите файл.');
    }
    if (!empty($file['error'])) {
        return new WP_Error('upload', 'Файл не загрузился. Попробуйте ещё раз.');
    }
    $max = $context === 'material' ? 50 * MB_IN_BYTES : DEPO_CAB_MAX_FILE;
    if ((int) $file['size'] > $max || (int) $file['size'] <= 0) {
        return new WP_Error('size', sprintf('Размер файла — не больше %s.', size_format($max)));
    }
    $mimes = depo_cab_allowed_mimes($context);
    $name = sanitize_file_name(wp_basename((string) $file['name']));
    $check = wp_check_filetype_and_ext($file['tmp_name'], $name, $mimes);
    if (empty($check['ext']) || empty($check['type'])) {
        return new WP_Error('type', $context === 'material'
            ? 'Недопустимый тип файла.'
            : 'Допустимые форматы: PDF, JPG, PNG.');
    }
    $sub = $context === 'material' ? 'materials' : 'students/' . $user_id;
    $dir = depo_cab_storage_dir() . '/' . $sub;
    wp_mkdir_p($dir);
    $stored = wp_generate_password(24, false) . '.' . $check['ext'];
    if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
        return new WP_Error('move', 'Не удалось сохранить файл.');
    }
    @chmod($dir . '/' . $stored, 0640);
    return [
        'path' => $sub . '/' . $stored,
        'name' => $name,
        'size' => (int) $file['size'],
        'mime' => $check['type'],
        'hash' => hash_file('sha256', $dir . '/' . $stored),
    ];
}

function depo_cab_save_file_meta(int $post_id, array $stored): void
{
    foreach (['file_path' => $stored['path'], 'file_name' => $stored['name'], 'file_size' => $stored['size'], 'file_mime' => $stored['mime'], 'file_hash' => $stored['hash']] as $k => $v) {
        update_post_meta($post_id, $k, $v);
    }
}

function depo_cab_file_abs(int $post_id): string
{
    $rel = (string) get_post_meta($post_id, 'file_path', true);
    if ($rel === '' || str_contains($rel, '..')) {
        return '';
    }
    $abs = depo_cab_storage_dir() . '/' . $rel;
    return is_file($abs) ? $abs : '';
}

function depo_cab_delete_file(int $post_id): void
{
    $abs = depo_cab_file_abs($post_id);
    if ($abs) {
        wp_delete_file($abs);
    }
}

add_action('before_delete_post', function ($post_id) {
    if (in_array(get_post_type($post_id), ['depo_material', 'depo_student_file'], true)) {
        depo_cab_delete_file((int) $post_id);
    }
});

function depo_cab_download_url(int $post_id): string
{
    return add_query_arg([
        'action' => 'depo_cab_download',
        'id' => $post_id,
        '_wpnonce' => wp_create_nonce('depo_cab_download_' . $post_id),
    ], admin_url('admin-post.php'));
}

function depo_cab_user_can_download(int $user_id, int $post_id): bool
{
    if (!$user_id) {
        return false;
    }
    if (user_can($user_id, DEPO_CAB_CAP)) {
        return true;
    }
    $type = get_post_type($post_id);
    if ($type === 'depo_student_file') {
        return (int) get_post_meta($post_id, 'user_id', true) === $user_id;
    }
    if ($type === 'depo_material') {
        return depo_cab_user_can_material($user_id, $post_id);
    }
    return false;
}

function depo_cab_handle_download(): void
{
    $id = absint($_GET['id'] ?? 0);
    $nonce = sanitize_text_field(wp_unslash($_GET['_wpnonce'] ?? ''));
    if (!is_user_logged_in()) {
        wp_safe_redirect(depo_cab_url('login'));
        exit;
    }
    if (!$id || !wp_verify_nonce($nonce, 'depo_cab_download_' . $id) || !depo_cab_user_can_download(get_current_user_id(), $id)) {
        wp_die('Нет доступа к файлу.', 'Доступ запрещён', ['response' => 403]);
    }
    $abs = depo_cab_file_abs($id);
    if (!$abs) {
        wp_die('Файл не найден.', 'Файл не найден', ['response' => 404]);
    }
    $name = (string) get_post_meta($id, 'file_name', true) ?: basename($abs);
    $mime = (string) get_post_meta($id, 'file_mime', true) ?: 'application/octet-stream';
    $inline = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true) && empty($_GET['dl']);

    if (get_post_type($id) === 'depo_material' && !depo_cab_can_manage()) {
        $seen = get_user_meta(get_current_user_id(), 'depo_seen_materials', true);
        $seen = is_array($seen) ? $seen : [];
        $seen[$id] = current_time('mysql');
        update_user_meta(get_current_user_id(), 'depo_seen_materials', $seen);
    }

    while (ob_get_level()) {
        ob_end_clean();
    }
    nocache_headers();
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($abs));
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($name));
    readfile($abs);
    exit;
}
add_action('admin_post_depo_cab_download', 'depo_cab_handle_download');
add_action('admin_post_nopriv_depo_cab_download', 'depo_cab_handle_download');
