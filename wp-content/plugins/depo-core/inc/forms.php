<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_form_types(): array
{
    return [
        'consult' => ['title' => 'Получить консультацию', 'button' => 'Получить консультацию', 'fields' => ['name', 'phone', 'email', 'program', 'comment']],
        'enroll' => ['title' => 'Записаться на обучение', 'button' => 'Записаться', 'fields' => ['name', 'phone', 'email', 'program', 'comment']],
        'callback' => ['title' => 'Заказать звонок', 'button' => 'Жду звонка', 'fields' => ['name', 'phone']],
        'question' => ['title' => 'Задать вопрос', 'button' => 'Отправить вопрос', 'fields' => ['name', 'phone', 'email', 'comment']],
        'review' => ['title' => 'Оставить отзыв', 'button' => 'Отправить на модерацию', 'fields' => ['name', 'phone', 'program', 'comment']],
    ];
}

function depo_legal_url(string $kind): string
{
    $id = (int) depo_opt($kind === 'privacy' ? 'privacy_page' : 'consent_page', 0);
    if (!$id) {
        $page = get_page_by_path($kind === 'privacy' ? 'privacy-policy' : 'consent');
        $id = $page ? $page->ID : 0;
    }
    return $id ? (string) get_permalink($id) : home_url('/');
}

function depo_form_token(): string
{
    $ts = time();
    return $ts . '.' . substr(wp_hash('depo_form|' . $ts), 0, 16);
}

function depo_render_form(string $type = 'consult', array $args = []): string
{
    $types = depo_form_types();
    $type = isset($types[$type]) ? $type : 'consult';
    $cfg = $types[$type];
    $fields = $cfg['fields'];
    $uid = 'f' . wp_rand(1000, 99999);
    $selected_program = (int) ($args['program'] ?? 0);
    $defaults = (array) apply_filters('depo_form_defaults', [], $type);
    $programs = in_array('program', $fields, true) ? get_posts(['post_type' => 'edu_program', 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids']) : [];

    ob_start();
    ?>
    <form class="depo-form depo-form--<?php echo esc_attr($type); ?>" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" novalidate data-depo-form>
        <input type="hidden" name="action" value="depo_form">
        <input type="hidden" name="form_type" value="<?php echo esc_attr($type); ?>">
        <input type="hidden" name="token" value="<?php echo esc_attr(depo_form_token()); ?>">
        <input type="hidden" name="elapsed" value="">
        <input type="hidden" name="page_url" value="">
        <div class="depo-form__hp" aria-hidden="true">
            <label>Сайт<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <div class="depo-form__grid">
            <div class="field">
                <label for="<?php echo $uid; ?>-name">Ваше имя <span class="req" aria-hidden="true">*</span></label>
                <input id="<?php echo $uid; ?>-name" type="text" name="name" required minlength="2" maxlength="80" autocomplete="name" value="<?php echo esc_attr($defaults['name'] ?? ''); ?>">
                <span class="field__error" role="alert"></span>
            </div>
            <div class="field">
                <label for="<?php echo $uid; ?>-phone">Телефон <span class="req" aria-hidden="true">*</span></label>
                <input id="<?php echo $uid; ?>-phone" type="tel" name="phone" required autocomplete="tel" inputmode="tel" placeholder="+7 (___) ___-__-__" data-phone-mask value="<?php echo esc_attr($defaults['phone'] ?? ''); ?>">
                <span class="field__error" role="alert"></span>
            </div>
            <?php if (in_array('email', $fields, true)) : ?>
                <div class="field">
                    <label for="<?php echo $uid; ?>-email">Email <span class="opt">(необязательно)</span></label>
                    <input id="<?php echo $uid; ?>-email" type="email" name="email" autocomplete="email" maxlength="120" value="<?php echo esc_attr($defaults['email'] ?? ''); ?>">
                    <span class="field__error" role="alert"></span>
                </div>
            <?php endif; ?>
            <?php if ($programs) : ?>
                <div class="field">
                    <label for="<?php echo $uid; ?>-program"><?php echo $type === 'review' ? 'Пройденная программа' : 'Интересующая программа'; ?></label>
                    <select id="<?php echo $uid; ?>-program" name="program">
                        <option value=""><?php echo $type === 'review' ? 'Выберите программу' : 'Пока не определился'; ?></option>
                        <?php foreach ($programs as $pid) : ?>
                            <option value="<?php echo (int) $pid; ?>" <?php selected($selected_program, $pid); ?>><?php echo esc_html(get_the_title($pid)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <?php if (in_array('comment', $fields, true)) : ?>
                <div class="field field--wide">
                    <label for="<?php echo $uid; ?>-comment"><?php echo $type === 'review' ? 'Текст отзыва <span class="req" aria-hidden="true">*</span>' : 'Комментарий <span class="opt">(необязательно)</span>'; ?></label>
                    <textarea id="<?php echo $uid; ?>-comment" name="comment" rows="<?php echo $type === 'review' ? 5 : 3; ?>" maxlength="3000" <?php echo $type === 'review' ? 'required minlength="20"' : ''; ?>></textarea>
                    <span class="field__error" role="alert"></span>
                </div>
            <?php endif; ?>
        </div>
        <div class="field field--check">
            <label>
                <input type="checkbox" name="consent" value="1" required>
                <span>Я даю <a href="<?php echo esc_url(depo_legal_url('consent')); ?>" target="_blank">согласие на обработку персональных данных</a> и ознакомлен(а) с <a href="<?php echo esc_url(depo_legal_url('privacy')); ?>" target="_blank">политикой обработки персональных данных</a> <span class="req" aria-hidden="true">*</span></span>
            </label>
            <span class="field__error" role="alert"></span>
        </div>
        <?php if ($type === 'review') : ?>
            <p class="depo-form__note">Отзыв публикуется после проверки администратором. Телефон на сайте не показывается.</p>
        <?php endif; ?>
        <button class="btn btn--accent btn--block" type="submit"><?php echo esc_html($cfg['button']); ?></button>
        <div class="depo-form__status" role="status" aria-live="polite"></div>
    </form>
    <?php
    return (string) ob_get_clean();
}

function depo_client_ip(): string
{
    return sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
}

function depo_handle_form(): array
{
    $types = depo_form_types();
    $type = sanitize_key(wp_unslash($_POST['form_type'] ?? ''));
    if (!isset($types[$type])) {
        return ['ok' => false, 'message' => 'Неизвестный тип формы.'];
    }
    if (!empty($_POST['website'])) {
        return ['ok' => true, 'message' => 'Спасибо! Заявка отправлена.'];
    }

    $token = sanitize_text_field(wp_unslash($_POST['token'] ?? ''));
    [$ts, $sig] = array_pad(explode('.', $token, 2), 2, '');
    if (!$ts || !hash_equals(substr(wp_hash('depo_form|' . $ts), 0, 16), $sig)) {
        return ['ok' => false, 'message' => 'Форма устарела. Обновите страницу и попробуйте снова.'];
    }
    $elapsed = (int) ($_POST['elapsed'] ?? 0);
    if ($elapsed > 0 ? $elapsed < 3 : (time() - (int) $ts) < 3) {
        return ['ok' => false, 'message' => 'Слишком быстро. Пожалуйста, попробуйте еще раз.'];
    }

    $ip_key = 'depo_rl_' . md5(depo_client_ip());
    $count = (int) get_transient($ip_key);
    if ($count >= 5) {
        return ['ok' => false, 'message' => 'Слишком много заявок. Позвоните нам или попробуйте позже.'];
    }

    $errors = [];
    $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
    $phone = sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $raw_email = trim((string) wp_unslash($_POST['email'] ?? ''));
    $comment = sanitize_textarea_field(wp_unslash($_POST['comment'] ?? ''));
    $program_id = absint($_POST['program'] ?? 0);
    $program = $program_id && get_post_type($program_id) === 'edu_program' ? get_the_title($program_id) : '';
    $page_url = esc_url_raw(wp_unslash($_POST['page_url'] ?? ''));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        $errors['name'] = 'Укажите имя.';
    }
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) < 10 || strlen($digits) > 15) {
        $errors['phone'] = 'Укажите телефон полностью.';
    }
    if ($raw_email !== '' && !is_email($email)) {
        $errors['email'] = 'Проверьте адрес почты.';
    }
    if ($type === 'review' && mb_strlen($comment) < 20) {
        $errors['comment'] = 'Напишите отзыв подробнее (от 20 символов).';
    }
    if (empty($_POST['consent'])) {
        $errors['consent'] = 'Необходимо согласие на обработку персональных данных.';
    }
    if ($errors) {
        return ['ok' => false, 'message' => 'Проверьте заполнение формы.', 'errors' => $errors];
    }

    set_transient($ip_key, $count + 1, 10 * MINUTE_IN_SECONDS);
    $type_title = $types[$type]['title'];

    if ($type === 'review') {
        $review_id = wp_insert_post([
            'post_type' => 'review',
            'post_status' => 'pending',
            'post_title' => $name,
            'post_content' => $comment,
        ]);
        if ($review_id && !is_wp_error($review_id)) {
            update_post_meta($review_id, 'program_name', $program);
            update_post_meta($review_id, 'review_date', current_time('Y-m-d'));
            update_post_meta($review_id, 'source', 'Форма на сайте, тел. ' . $phone);
        }
    }

    $lead_id = wp_insert_post([
        'post_type' => 'depo_lead',
        'post_status' => 'private',
        'post_title' => sprintf('%s — %s', $type_title, $name),
    ]);
    if ($lead_id && !is_wp_error($lead_id)) {
        foreach (['form_type' => $type, 'name' => $name, 'phone' => $phone, 'email' => $email, 'program' => $program, 'program_id' => $program ? $program_id : 0, 'comment' => $comment, 'page_url' => $page_url, 'consent_at' => current_time('mysql'), 'lead_status' => 'new'] as $k => $v) {
            update_post_meta($lead_id, $k, $v);
        }
        do_action('depo_lead_created', (int) $lead_id, $type);
    }

    $to = depo_opt('notify_email', depo_opt('email', get_option('admin_email')));
    $lines = [
        'Форма: ' . $type_title,
        'Имя: ' . $name,
        'Телефон: ' . $phone,
    ];
    if ($email) {
        $lines[] = 'Email: ' . $email;
    }
    if ($program) {
        $lines[] = 'Программа: ' . $program;
    }
    if ($comment) {
        $lines[] = ($type === 'review' ? 'Отзыв: ' : 'Комментарий: ') . $comment;
    }
    $lines[] = 'Страница: ' . $page_url;
    $lines[] = 'Согласие на обработку ПДн: получено ' . current_time('d.m.Y H:i');
    if ($lead_id) {
        $lines[] = 'Заявка в админ-панели: ' . admin_url('post.php?post=' . $lead_id . '&action=edit');
    }
    $headers = [];
    if ($email) {
        $headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
    }
    $sent = wp_mail($to, '[' . depo_opt('brand_name', 'Сайт') . '] ' . $type_title . ': ' . $name, implode("\n", $lines), $headers);
    if ($lead_id) {
        update_post_meta($lead_id, 'mail_sent', $sent ? 1 : 0);
    }

    $message = $type === 'review'
        ? 'Спасибо за отзыв! Он появится на сайте после проверки.'
        : ($type === 'callback' ? 'Спасибо! Мы перезвоним вам в рабочее время.' : 'Спасибо! Заявка отправлена, специалист свяжется с вами.');
    return ['ok' => true, 'message' => apply_filters('depo_form_success_message', $message, $type)];
}

function depo_ajax_form(): void
{
    $result = depo_handle_form();
    wp_send_json($result, $result['ok'] ? 200 : 422);
}
add_action('wp_ajax_depo_form', 'depo_ajax_form');
add_action('wp_ajax_nopriv_depo_form', 'depo_ajax_form');

function depo_post_form(): void
{
    $result = depo_handle_form();
    $back = wp_get_referer() ?: home_url('/');
    wp_safe_redirect(add_query_arg('form', $result['ok'] ? 'sent' : 'error', $back) . '#form-result');
    exit;
}
add_action('admin_post_depo_form', 'depo_post_form');
add_action('admin_post_nopriv_depo_form', 'depo_post_form');
