<?php
if (!defined('ABSPATH')) {
    exit;
}

final class Depo_Cabinet_Command
{
    /**
     * Создаёт демонстрационного слушателя, заявки и учебные материалы.
     *
     * ## OPTIONS
     *
     * [--password=<password>]
     * : Пароль демо-слушателя.
     * ---
     * default: student123
     * ---
     *
     * ## EXAMPLES
     *
     *     wp depo cabinet-seed
     */
    public function __invoke($args, $assoc)
    {
        depo_cab_add_roles();
        $programs = get_posts(['post_type' => 'edu_program', 'numberposts' => 4, 'orderby' => 'menu_order title', 'order' => 'ASC']);
        if (count($programs) < 2) {
            WP_CLI::error('Сначала выполните wp depo seed: нужны программы обучения.');
        }
        $email = 'student@example.com';
        $user = get_user_by('email', $email);
        if (!$user) {
            $uid = wp_insert_user([
                'user_login' => $email,
                'user_email' => $email,
                'user_pass' => $assoc['password'] ?? 'student123',
                'first_name' => 'Иван',
                'last_name' => 'Петров',
                'display_name' => 'Иван Петров',
                'role' => 'depo_student',
            ]);
            if (is_wp_error($uid)) {
                WP_CLI::error($uid->get_error_message());
            }
            update_user_meta($uid, 'middle_name', 'Сергеевич');
            update_user_meta($uid, 'phone', '+7 (900) 000-00-01');
            update_user_meta($uid, 'consent_at', current_time('mysql'));
            update_user_meta($uid, 'registered_via', 'cabinet');
            WP_CLI::log("Слушатель: $email / " . ($assoc['password'] ?? 'student123'));
        } else {
            $uid = $user->ID;
        }

        if (!depo_cab_user_enrollments($uid)) {
            $e1 = depo_cab_create_enrollment($uid, $programs[0]->ID, 'Удобнее заниматься по вечерам.');
            depo_cab_set_status($e1, 'review', 1);
            depo_cab_set_status($e1, 'accepted', 1);
            depo_cab_set_status($e1, 'studying', 1);
            update_post_meta($e1, 'group', 'СВ-12');
            update_post_meta($e1, 'date_start', wp_date('Y-m-d', strtotime('-20 days')));
            update_post_meta($e1, 'date_end', wp_date('Y-m-d', strtotime('+40 days')));
            update_post_meta($e1, 'progress', 35);
            update_post_meta($e1, 'admin_note', 'Занятия по вторникам и четвергам с 18:00, ауд. 3. При себе иметь спецодежду.');
            $e2 = depo_cab_create_enrollment($uid, $programs[1]->ID, '');
            WP_CLI::log("Заявки: $e1, $e2");
        }

        if (!get_posts(['post_type' => 'depo_material', 'numberposts' => 1, 'post_status' => 'any'])) {
            $items = [
                ['Расписание занятий группы СВ-12', 'schedule', [$programs[0]->ID], 0, 'Актуальное расписание на месяц. Изменения публикуются здесь же.'],
                ['Конспект: охрана труда при сварочных работах', 'lecture', [$programs[0]->ID], 0, 'Прочитайте перед вторым занятием.'],
                ['Тест для самопроверки, модуль 1', 'test', [$programs[0]->ID], 0, ''],
                ['Договор на оказание образовательных услуг', 'contract', [], $uid, 'Распечатайте, подпишите и принесите на первое занятие.'],
            ];
            foreach ($items as $i => [$title, $kind, $progs, $owner, $text]) {
                $id = wp_insert_post(['post_type' => 'depo_material', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $text, 'menu_order' => $i]);
                update_post_meta($id, 'kind', $kind);
                update_post_meta($id, 'program_ids', array_map('strval', $progs));
                update_post_meta($id, 'user_id', $owner);
                update_post_meta($id, 'notified', current_time('mysql'));
                $this->attach_pdf($id, $title);
            }
            WP_CLI::log('Материалы: ' . count($items));
        }
        WP_CLI::success('Демо-данные личного кабинета созданы. Вход: ' . depo_cab_url('login'));
    }

    private function attach_pdf(int $post_id, string $title): void
    {
        $dir = depo_cab_storage_dir() . '/materials';
        wp_mkdir_p($dir);
        $name = wp_generate_password(24, false) . '.pdf';
        $text = 'DEPO-TVER: demo material #' . $post_id;
        $stream = "BT /F1 18 Tf 60 760 Td ($text) Tj ET";
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $i => $o) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n" . $o . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
        file_put_contents($dir . '/' . $name, $pdf);
        depo_cab_save_file_meta($post_id, [
            'path' => 'materials/' . $name,
            'name' => sanitize_file_name($title) . '.pdf',
            'size' => strlen($pdf),
            'mime' => 'application/pdf',
            'hash' => hash('sha256', $pdf),
        ]);
    }
}

WP_CLI::add_command('depo cabinet-seed', 'Depo_Cabinet_Command');
