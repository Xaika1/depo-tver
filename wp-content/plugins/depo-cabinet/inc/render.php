<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_cab_icon(string $name): string
{
    return function_exists('depo_icon') ? depo_icon($name) : '';
}

function depo_cab_same_form(): bool
{
    $res = depo_cab_result();
    return $res && ($res['action'] ?? '') === ($GLOBALS['depo_cab_form'] ?? '');
}

function depo_cab_error(string $field): string
{
    return depo_cab_same_form() ? (string) (depo_cab_result()['errors'][$field] ?? '') : '';
}

function depo_cab_field(string $name, string $label, array $o = []): string
{
    $type = $o['type'] ?? 'text';
    $id = $o['id'] ?? 'cab-' . $name;
    $value = array_key_exists('value', $o) ? (string) $o['value'] : ($type === 'password' || !depo_cab_same_form() ? '' : depo_cab_old($name));
    $err = depo_cab_error($name);
    $req = !empty($o['required']);
    $attrs = '';
    foreach (($o['attrs'] ?? []) as $k => $v) {
        $attrs .= ' ' . esc_attr($k) . '="' . esc_attr((string) $v) . '"';
    }
    $html = '<div class="field' . ($err ? ' has-error' : '') . (!empty($o['wide']) ? ' field--wide' : '') . '">';
    $html .= '<label for="' . esc_attr($id) . '">' . esc_html($label) . ($req ? ' <span class="req" aria-hidden="true">*</span>' : (!empty($o['optional']) ? ' <span class="opt">(необязательно)</span>' : '')) . '</label>';
    if ($type === 'select') {
        $html .= '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '"' . ($req ? ' required' : '') . $attrs . '>';
        foreach ($o['options'] as $k => $v) {
            $html .= '<option value="' . esc_attr((string) $k) . '"' . selected($value, (string) $k, false) . '>' . esc_html($v) . '</option>';
        }
        $html .= '</select>';
    } elseif ($type === 'textarea') {
        $html .= '<textarea id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" rows="3"' . $attrs . '>' . esc_textarea($value) . '</textarea>';
    } else {
        $html .= '<input id="' . esc_attr($id) . '" type="' . esc_attr($type) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"' . ($req ? ' required' : '') . $attrs . ($err ? ' aria-invalid="true" aria-describedby="' . esc_attr($id) . '-err"' : '') . '>';
    }
    if (!empty($o['hint'])) {
        $html .= '<span class="field__hint">' . esc_html($o['hint']) . '</span>';
    }
    $html .= '<span class="field__error" id="' . esc_attr($id) . '-err" role="alert">' . esc_html($err) . '</span></div>';
    return $html;
}

function depo_cab_consent(string $text = ''): string
{
    $err = depo_cab_error('consent');
    $text = $text ?: 'Я даю <a href="' . esc_url(depo_legal_url('consent')) . '" target="_blank">согласие на обработку персональных данных</a> и ознакомлен(а) с <a href="' . esc_url(depo_legal_url('privacy')) . '" target="_blank">политикой обработки персональных данных</a>';
    return '<div class="field field--check' . ($err ? ' has-error' : '') . '"><label><input type="checkbox" name="consent" value="1" required><span>' . $text . ' <span class="req" aria-hidden="true">*</span></span></label><span class="field__error" role="alert">' . esc_html($err) . '</span></div>';
}

function depo_cab_notice(): string
{
    $res = depo_cab_result();
    if ($res) {
        return '<div class="cab-alert cab-alert--' . ($res['ok'] ? 'ok' : 'error') . '" role="alert">' . esc_html($res['message']) . '</div>';
    }
    $msg = sanitize_key(wp_unslash($_GET['msg'] ?? ''));
    $all = depo_cab_messages();
    if ($msg && isset($all[$msg])) {
        return '<div class="cab-alert cab-alert--ok" role="status">' . esc_html($all[$msg]) . '</div>';
    }
    return '';
}

function depo_cab_badge(string $status, array $labels = []): string
{
    $labels = $labels ?: depo_cab_enrollment_statuses();
    return '<span class="cab-badge cab-badge--' . esc_attr($status) . '">' . esc_html($labels[$status] ?? $status) . '</span>';
}

function depo_cab_nav(string $current): string
{
    $user = wp_get_current_user();
    $html = '<div class="cab-user"><span class="cab-user__avatar" aria-hidden="true">' . esc_html(mb_strtoupper(mb_substr($user->first_name ?: $user->display_name, 0, 1))) . '</span>';
    $html .= '<span><strong>' . esc_html(depo_cab_full_name($user->ID)) . '</strong><small>' . esc_html($user->user_email) . '</small></span></div>';
    $html .= '<nav class="cab-nav" aria-label="Разделы личного кабинета"><ul>';
    foreach (depo_cab_sections() as $slug => $s) {
        if (empty($s['auth'])) {
            continue;
        }
        $active = $slug === $current;
        $html .= '<li><a href="' . esc_url(depo_cab_url($slug)) . '"' . ($active ? ' class="is-active" aria-current="page"' : '') . '>' . depo_cab_icon($s['icon']) . esc_html($s['menu']) . '</a></li>';
    }
    if (depo_cab_can_manage()) {
        $html .= '<li><a href="' . esc_url(admin_url('admin.php?page=depo-students')) . '">' . depo_cab_icon('gear') . 'Админ-панель</a></li>';
    }
    $html .= '<li><a href="' . esc_url(depo_cab_logout_url()) . '">' . depo_cab_icon('external') . 'Выйти</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

function depo_cab_render(): string
{
    $section = depo_cab_current();
    $fn = 'depo_cab_view_' . str_replace('-', '_', $section ?: 'overview');
    return function_exists($fn) ? $fn() : '';
}

function depo_cab_program_meta(int $program_id): string
{
    $items = [];
    if ($d = get_post_meta($program_id, 'duration', true)) {
        $items[] = depo_cab_icon('clock') . esc_html($d);
    }
    if ($h = get_post_meta($program_id, 'hours', true)) {
        $items[] = depo_cab_icon('book') . esc_html($h) . ' ак. ч.';
    }
    if (function_exists('depo_term_names') && ($f = depo_term_names($program_id, 'program_form'))) {
        $items[] = depo_cab_icon('monitor') . esc_html($f);
    }
    return $items ? '<ul class="cab-meta"><li>' . implode('</li><li>', $items) . '</li></ul>' : '';
}

function depo_cab_view_overview(): string
{
    $uid = get_current_user_id();
    $user = wp_get_current_user();
    $enrollments = depo_cab_user_enrollments($uid);
    $active = array_filter($enrollments, fn($e) => in_array(get_post_meta($e->ID, 'status', true), ['new', 'review', 'accepted', 'studying'], true));
    $materials = depo_cab_user_materials($uid);
    $seen = (array) get_user_meta($uid, 'depo_seen_materials', true);
    $new_materials = count(array_filter($materials, fn($m) => !isset($seen[$m->ID])));
    $files = depo_cab_user_files($uid);
    $to_fix = count(array_filter($files, fn($f) => get_post_meta($f->ID, 'review_status', true) === 'rejected'));

    ob_start();
    ?>
    <h2 class="cab-title">Здравствуйте, <?php echo esc_html($user->first_name ?: $user->display_name); ?>!</h2>
    <p class="muted">Здесь собрана вся информация о вашем обучении в учебном центре.</p>
    <div class="cab-stats">
        <a class="cab-stat card" href="<?php echo esc_url(depo_cab_url('applications')); ?>"><span class="cab-stat__num"><?php echo count($active); ?></span><span>активных заявок и программ</span></a>
        <a class="cab-stat card" href="<?php echo esc_url(depo_cab_url('materials')); ?>"><span class="cab-stat__num"><?php echo count($materials); ?></span><span>учебных материалов<?php echo $new_materials ? ', новых: ' . (int) $new_materials : ''; ?></span></a>
        <a class="cab-stat card<?php echo $to_fix ? ' cab-stat--warn' : ''; ?>" href="<?php echo esc_url(depo_cab_url('documents')); ?>"><span class="cab-stat__num"><?php echo count($files); ?></span><span>загруженных документов<?php echo $to_fix ? ', нужно заменить: ' . (int) $to_fix : ''; ?></span></a>
    </div>
    <?php if ($enrollments) : ?>
        <h3>Последние заявки</h3>
        <div class="card cab-list">
            <?php foreach (array_slice($enrollments, 0, 3) as $e) : ?>
                <?php echo depo_cab_enrollment_row($e, false); ?>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <div class="card cab-empty">
            <p><strong>У вас пока нет заявок на обучение.</strong></p>
            <p class="muted">Выберите программу в каталоге или подайте заявку прямо из личного кабинета.</p>
            <p class="cab-actions"><a class="btn btn--accent" href="<?php echo esc_url(depo_cab_url('programs') . '#apply'); ?>">Подать заявку</a> <a class="btn btn--outline" href="<?php echo esc_url(get_post_type_archive_link('edu_program')); ?>">Каталог программ</a></p>
        </div>
    <?php endif; ?>
    <?php
    return (string) ob_get_clean();
}

function depo_cab_enrollment_row(WP_Post $e, bool $full = true): string
{
    $pid = (int) get_post_meta($e->ID, 'program_id', true);
    $status = (string) get_post_meta($e->ID, 'status', true) ?: 'new';
    $note = (string) get_post_meta($e->ID, 'admin_note', true);
    $start = (string) get_post_meta($e->ID, 'date_start', true);
    $end = (string) get_post_meta($e->ID, 'date_end', true);
    $group = (string) get_post_meta($e->ID, 'group', true);
    $progress = (int) get_post_meta($e->ID, 'progress', true);

    $html = '<div class="cab-row">';
    $html .= '<div class="cab-row__body"><p class="cab-row__title">' . ($pid && get_post_status($pid) === 'publish' ? '<a href="' . esc_url(get_permalink($pid)) . '">' . esc_html(get_the_title($pid)) . '</a>' : esc_html(get_the_title($pid) ?: 'Программа удалена')) . '</p>';
    $html .= '<p class="cab-row__meta">Заявка от ' . esc_html(get_the_date('d.m.Y', $e)) . ($group ? ' · группа ' . esc_html($group) : '') . ($start ? ' · начало ' . esc_html(depo_date($start)) : '') . ($end ? ' · окончание ' . esc_html(depo_date($end)) : '') . '</p>';
    if (in_array($status, ['studying', 'completed'], true)) {
        $html .= '<div class="cab-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $progress . '" aria-label="Прогресс обучения"><span style="width:' . $progress . '%"></span></div><p class="cab-row__meta">Пройдено ' . $progress . '%</p>';
    }
    if ($note) {
        $html .= '<p class="cab-note">' . depo_cab_icon('info') . '<span>' . nl2br(esc_html($note)) . '</span></p>';
    }
    if ($full) {
        $history = get_post_meta($e->ID, 'history', true);
        if (is_array($history) && count($history) > 1) {
            $html .= '<details class="cab-history"><summary>История статусов</summary><ol>';
            foreach ($history as $h) {
                $html .= '<li><time>' . esc_html(depo_date($h['time'], 'd.m.Y H:i')) . '</time> — ' . esc_html(depo_cab_status_label($h['status'])) . '</li>';
            }
            $html .= '</ol></details>';
        }
    }
    $html .= '</div><div class="cab-row__side">' . depo_cab_badge($status);
    if ($full && in_array($status, ['new', 'review'], true)) {
        $html .= depo_cab_form_open('cancel', 'data-confirm="Отозвать заявку?"') . '<input type="hidden" name="enrollment_id" value="' . (int) $e->ID . '"><button class="btn btn--ghost btn--sm" type="submit">Отозвать</button></form>';
    }
    if ($status === 'completed' && ($cert = get_post_meta($e->ID, 'cert_number', true))) {
        $html .= '<small class="muted">Документ № ' . esc_html($cert) . '</small>';
    }
    $html .= '</div></div>';
    return $html;
}

function depo_cab_apply_form(): string
{
    $uid = get_current_user_id();
    $options = ['' => 'Выберите программу'];
    foreach (depo_cab_programs_list() as $p) {
        if (!depo_cab_has_open_enrollment($uid, $p->ID)) {
            $options[$p->ID] = $p->post_title;
        }
    }
    $preset = absint($_GET['program'] ?? 0);
    $html = '<div class="card cab-box" id="apply"><h3>Подать заявку на обучение</h3>';
    if (count($options) < 2) {
        return $html . '<p class="muted">Заявки поданы на все доступные программы.</p></div>';
    }
    $html .= depo_cab_form_open('apply') . '<div class="cab-grid">';
    $html .= depo_cab_field('program_id', 'Программа', ['type' => 'select', 'options' => $options, 'required' => true, 'value' => depo_cab_old('program_id') ?: (string) $preset, 'wide' => true]);
    $html .= depo_cab_field('comment', 'Комментарий', ['type' => 'textarea', 'optional' => true, 'wide' => true, 'attrs' => ['maxlength' => 2000, 'placeholder' => 'Например: удобное время занятий, нужен ли договор с организацией']]);
    $html .= '</div><p class="depo-form__note">Контактные данные возьмём из вашего профиля.</p><button class="btn btn--accent" type="submit">Отправить заявку</button></form></div>';
    return $html;
}

function depo_cab_view_programs(): string
{
    $uid = get_current_user_id();
    $list = depo_cab_user_enrollments($uid, ['accepted', 'studying', 'completed']);
    ob_start();
    if ($list) {
        echo '<div class="cab-programs">';
        foreach ($list as $e) {
            $pid = (int) get_post_meta($e->ID, 'program_id', true);
            $count = count(array_filter(depo_cab_user_materials($uid), fn($m) => in_array((string) $pid, (array) get_post_meta($m->ID, 'program_ids', true), true)));
            echo '<article class="card cab-program">';
            echo '<div class="cab-program__head">' . depo_cab_badge((string) get_post_meta($e->ID, 'status', true)) . '</div>';
            echo '<h3><a href="' . esc_url(get_permalink($pid)) . '">' . esc_html(get_the_title($pid)) . '</a></h3>';
            echo depo_cab_program_meta($pid);
            echo depo_cab_enrollment_row($e, false);
            echo '<p class="cab-actions"><a class="btn btn--outline btn--sm" href="' . esc_url(depo_cab_url('materials') . '#program-' . $pid) . '">Материалы (' . (int) $count . ')</a></p>';
            echo '</article>';
        }
        echo '</div>';
    } else {
        echo '<div class="card cab-empty"><p><strong>Вы пока не зачислены ни на одну программу.</strong></p><p class="muted">После рассмотрения заявки менеджер зачислит вас в группу, и программа появится здесь вместе с учебными материалами.</p></div>';
    }
    echo depo_cab_apply_form();
    return (string) ob_get_clean();
}

function depo_cab_view_applications(): string
{
    $list = depo_cab_user_enrollments(get_current_user_id());
    ob_start();
    if (!$list) {
        echo '<div class="card cab-empty"><p><strong>Заявок пока нет.</strong></p></div>';
    } else {
        echo '<div class="card cab-list">';
        foreach ($list as $e) {
            echo depo_cab_enrollment_row($e);
        }
        echo '</div>';
    }
    echo '<details class="cab-legend"><summary>Что означают статусы</summary><dl>';
    $hints = [
        'new' => 'заявка получена, менеджер ещё не взял её в работу',
        'review' => 'менеджер проверяет документы и подбирает группу',
        'accepted' => 'вы зачислены в группу, ждите начала занятий',
        'studying' => 'идёт обучение, материалы доступны в кабинете',
        'completed' => 'обучение завершено, документ об обучении можно получить в учебном центре',
        'rejected' => 'заявка не может быть принята — причина указана в комментарии',
        'cancelled' => 'вы отозвали заявку',
    ];
    foreach ($hints as $k => $v) {
        echo '<dt>' . depo_cab_badge($k) . '</dt><dd>' . esc_html($v) . '</dd>';
    }
    echo '</dl></details>';
    echo depo_cab_apply_form();
    return (string) ob_get_clean();
}

function depo_cab_material_row(WP_Post $m, array $seen): string
{
    $kind = (string) get_post_meta($m->ID, 'kind', true);
    $ext = strtoupper(pathinfo((string) get_post_meta($m->ID, 'file_name', true), PATHINFO_EXTENSION));
    $size = (int) get_post_meta($m->ID, 'file_size', true);
    $link = (string) get_post_meta($m->ID, 'link', true);
    $html = '<div class="doc-row"><div class="doc-row__icon">' . depo_cab_icon('doc') . ($ext ? '<small>' . esc_html($ext) . '</small>' : '') . '</div><div class="doc-row__body">';
    $html .= '<p class="doc-row__title">' . esc_html(get_the_title($m)) . (!isset($seen[$m->ID]) ? ' <span class="cab-badge cab-badge--new">новый</span>' : '') . '</p>';
    $html .= '<p class="doc-row__meta"><span>' . esc_html(depo_cab_material_kinds()[$kind] ?? '') . '</span><span>' . esc_html(get_the_date('d.m.Y', $m)) . '</span>' . ($size ? '<span>' . esc_html(size_format($size, 1)) . '</span>' : '') . '</p>';
    if (trim($m->post_content) !== '') {
        $html .= '<div class="cab-desc">' . wp_kses_post(wpautop($m->post_content)) . '</div>';
    }
    $html .= '</div><div class="doc-row__actions">';
    if (get_post_meta($m->ID, 'file_path', true)) {
        $html .= '<a class="btn btn--outline btn--sm" href="' . esc_url(depo_cab_download_url($m->ID)) . '" target="_blank" rel="noopener">' . depo_cab_icon('download') . 'Открыть</a>';
    }
    if ($link) {
        $html .= '<a class="btn btn--outline btn--sm" href="' . esc_url($link) . '" target="_blank" rel="noopener nofollow">' . depo_cab_icon('external') . 'Ссылка</a>';
    }
    return $html . '</div></div>';
}

function depo_cab_view_materials(): string
{
    $uid = get_current_user_id();
    $materials = depo_cab_user_materials($uid);
    $seen = get_user_meta($uid, 'depo_seen_materials', true);
    $seen = is_array($seen) ? $seen : [];
    if (!$materials) {
        return '<div class="card cab-empty"><p><strong>Материалов пока нет.</strong></p><p class="muted">Учебные материалы открываются после зачисления в группу.</p></div>';
    }
    $groups = [];
    foreach ($materials as $m) {
        if ((int) get_post_meta($m->ID, 'user_id', true) === $uid) {
            $groups['personal'][] = $m;
            continue;
        }
        $mine = array_intersect(array_map('intval', (array) get_post_meta($m->ID, 'program_ids', true)), depo_cab_user_program_ids($uid));
        foreach ($mine as $pid) {
            $groups[$pid][] = $m;
        }
    }
    ob_start();
    foreach ($groups as $key => $items) {
        $title = $key === 'personal' ? 'Персональные документы от учебного центра' : get_the_title((int) $key);
        echo '<section class="cab-group" id="' . esc_attr($key === 'personal' ? 'personal' : 'program-' . $key) . '"><h3>' . esc_html($title) . '</h3><div class="card">';
        foreach ($items as $m) {
            echo depo_cab_material_row($m, $seen);
        }
        echo '</div></section>';
    }
    return (string) ob_get_clean();
}

function depo_cab_view_documents(): string
{
    $uid = get_current_user_id();
    $files = depo_cab_user_files($uid);
    $kinds = depo_cab_student_file_kinds();
    $rs = depo_cab_file_review_statuses();
    ob_start();
    ?>
    <p class="muted">Загрузите сканы документов, необходимых для зачисления. Файлы хранятся в закрытом хранилище и доступны только вам и сотрудникам учебного центра.</p>
    <div class="card cab-list">
        <?php if (!$files) : ?>
            <p class="cab-empty-row muted">Документы ещё не загружены.</p>
        <?php endif; ?>
        <?php foreach ($files as $f) :
            $status = (string) get_post_meta($f->ID, 'review_status', true) ?: 'new';
            $note = (string) get_post_meta($f->ID, 'review_note', true);
            ?>
            <div class="cab-row">
                <div class="cab-row__body">
                    <p class="cab-row__title"><?php echo esc_html($kinds[get_post_meta($f->ID, 'kind', true)] ?? 'Документ'); ?></p>
                    <p class="cab-row__meta"><?php echo esc_html(get_post_meta($f->ID, 'file_name', true)); ?> · <?php echo esc_html(size_format((int) get_post_meta($f->ID, 'file_size', true), 1)); ?> · загружен <?php echo esc_html(get_the_date('d.m.Y', $f)); ?></p>
                    <?php if ($note) : ?><p class="cab-note"><?php echo depo_cab_icon('info'); ?><span><?php echo esc_html($note); ?></span></p><?php endif; ?>
                </div>
                <div class="cab-row__side">
                    <?php echo depo_cab_badge($status, $rs); ?>
                    <a class="btn btn--ghost btn--sm" href="<?php echo esc_url(depo_cab_download_url($f->ID)); ?>" target="_blank" rel="noopener">Открыть</a>
                    <?php if ($status !== 'accepted') : ?>
                        <?php echo depo_cab_form_open('delete_file', 'data-confirm="Удалить документ?"'); ?>
                        <input type="hidden" name="file_id" value="<?php echo (int) $f->ID; ?>">
                        <button class="btn btn--ghost btn--sm" type="submit">Удалить</button></form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card cab-box">
        <h3>Загрузить документ</h3>
        <?php echo depo_cab_form_open('upload', 'enctype="multipart/form-data"'); ?>
        <div class="cab-grid">
            <?php echo depo_cab_field('kind', 'Вид документа', ['type' => 'select', 'options' => ['' => 'Выберите'] + $kinds, 'required' => true]); ?>
            <?php echo depo_cab_field('file', 'Файл', ['type' => 'file', 'required' => true, 'value' => '', 'attrs' => ['accept' => '.pdf,.jpg,.jpeg,.png', 'data-max' => DEPO_CAB_MAX_FILE], 'hint' => 'PDF, JPG или PNG, до ' . size_format(DEPO_CAB_MAX_FILE)]); ?>
            <?php echo depo_cab_field('note', 'Комментарий', ['optional' => true, 'wide' => true, 'attrs' => ['maxlength' => 200]]); ?>
        </div>
        <?php echo depo_cab_consent('Я согласен(а) на обработку персональных данных, содержащихся в документе, в целях зачисления на обучение (<a href="' . esc_url(depo_legal_url('privacy')) . '" target="_blank">политика</a>)'); ?>
        <button class="btn btn--accent" type="submit"><?php echo depo_cab_icon('download'); ?>Загрузить</button>
        </form>
    </div>
    <?php
    return (string) ob_get_clean();
}

function depo_cab_view_profile(): string
{
    $u = wp_get_current_user();
    $res = depo_cab_result();
    $posted = $res && !$res['ok'] && (($_POST['depo_cab_action'] ?? '') === 'profile');
    $v = fn($k, $d) => $posted ? depo_cab_old($k) : $d;
    $notify = get_user_meta($u->ID, 'notify_email', true);
    ob_start();
    ?>
    <div class="cab-cols">
        <div class="card cab-box">
            <h3>Личные данные</h3>
            <?php echo depo_cab_form_open('profile'); ?>
            <div class="cab-grid">
                <?php echo depo_cab_field('last_name', 'Фамилия', ['required' => true, 'value' => $v('last_name', $u->last_name), 'attrs' => ['autocomplete' => 'family-name']]); ?>
                <?php echo depo_cab_field('first_name', 'Имя', ['required' => true, 'value' => $v('first_name', $u->first_name), 'attrs' => ['autocomplete' => 'given-name']]); ?>
                <?php echo depo_cab_field('middle_name', 'Отчество', ['optional' => true, 'value' => $v('middle_name', get_user_meta($u->ID, 'middle_name', true)), 'attrs' => ['autocomplete' => 'additional-name']]); ?>
                <?php echo depo_cab_field('phone', 'Телефон', ['type' => 'tel', 'required' => true, 'value' => $v('phone', get_user_meta($u->ID, 'phone', true)), 'attrs' => ['data-phone-mask' => '', 'autocomplete' => 'tel']]); ?>
                <?php echo depo_cab_field('email', 'Email', ['type' => 'email', 'required' => true, 'value' => $v('email', $u->user_email), 'attrs' => ['autocomplete' => 'email']]); ?>
                <?php echo depo_cab_field('current_password', 'Текущий пароль', ['type' => 'password', 'hint' => 'Нужен только при смене email', 'attrs' => ['autocomplete' => 'current-password']]); ?>
            </div>
            <div class="field field--check"><label><input type="checkbox" name="notify_email" value="1" <?php checked($notify === '' || (int) $notify === 1); ?>><span>Присылать уведомления о смене статуса заявки и новых материалах на email</span></label></div>
            <button class="btn btn--primary" type="submit">Сохранить</button>
            </form>
        </div>
        <div class="card cab-box">
            <h3>Смена пароля</h3>
            <?php echo depo_cab_form_open('password'); ?>
            <?php echo depo_cab_field('current_password', 'Текущий пароль', ['type' => 'password', 'required' => true, 'id' => 'cab-current-password2', 'attrs' => ['autocomplete' => 'current-password']]); ?>
            <?php echo depo_cab_field('password', 'Новый пароль', ['type' => 'password', 'required' => true, 'hint' => 'Не короче 8 символов, буквы и цифры', 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8]]); ?>
            <?php echo depo_cab_field('password2', 'Повторите пароль', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'new-password']]); ?>
            <button class="btn btn--outline" type="submit">Изменить пароль</button>
            </form>
        </div>
    </div>
    <div class="card cab-box">
        <h3>Персональные данные</h3>
        <p class="muted">Согласие на обработку персональных данных дано <?php echo esc_html(depo_date((string) get_user_meta($u->ID, 'consent_at', true), 'd.m.Y H:i') ?: '—'); ?>. Вы можете получить копию своих данных или попросить удалить учётную запись. Данные, которые учебный центр обязан хранить по закону (договоры, сведения о выданных документах об обучении), удаляются по истечении сроков хранения.</p>
        <div class="cab-actions">
            <?php echo depo_cab_form_open('privacy'); ?><input type="hidden" name="request" value="export"><button class="btn btn--outline btn--sm" type="submit">Запросить копию данных</button></form>
            <?php echo depo_cab_form_open('privacy', 'data-confirm="Отправить запрос на удаление учётной записи и персональных данных?"'); ?><input type="hidden" name="request" value="erase"><button class="btn btn--ghost btn--sm" type="submit">Запросить удаление данных</button></form>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}

function depo_cab_guest_wrap(string $inner, string $foot = ''): string
{
    return '<div class="cab-auth card">' . depo_cab_notice() . $inner . ($foot ? '<div class="cab-auth__foot">' . $foot . '</div>' : '') . '</div>';
}

function depo_cab_view_login(): string
{
    $to = isset($_GET['redirect_to']) ? esc_url_raw(rawurldecode(wp_unslash($_GET['redirect_to']))) : '';
    $html = depo_cab_form_open('login') . ($to ? '<input type="hidden" name="redirect_to" value="' . esc_attr($to) . '">' : '');
    $html .= depo_cab_field('login', 'Email', ['type' => 'email', 'required' => true, 'attrs' => ['autocomplete' => 'username', 'autofocus' => 'autofocus']]);
    $html .= depo_cab_field('password', 'Пароль', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]);
    $html .= '<div class="cab-auth__row"><label class="cab-check"><input type="checkbox" name="remember" value="1"> Запомнить меня</label><a href="' . esc_url(depo_cab_url('lost-password')) . '">Забыли пароль?</a></div>';
    $html .= '<button class="btn btn--accent btn--block" type="submit">Войти</button></form>';
    $foot = depo_cab_registration_open() ? 'Ещё нет учётной записи? <a href="' . esc_url(depo_cab_url('register')) . '">Зарегистрироваться</a>' : '';
    return depo_cab_guest_wrap($html, $foot);
}

function depo_cab_view_register(): string
{
    if (!depo_cab_registration_open()) {
        return depo_cab_guest_wrap('<p>Регистрация в личном кабинете временно закрыта. Позвоните нам, и менеджер создаст учётную запись.</p>');
    }
    $html = depo_cab_form_open('register');
    $html .= '<input type="hidden" name="token" value="' . esc_attr(depo_form_token()) . '"><div class="depo-form__hp" aria-hidden="true"><label>Сайт<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
    $html .= '<div class="cab-grid">';
    $html .= depo_cab_field('last_name', 'Фамилия', ['required' => true, 'attrs' => ['autocomplete' => 'family-name', 'maxlength' => 60]]);
    $html .= depo_cab_field('first_name', 'Имя', ['required' => true, 'attrs' => ['autocomplete' => 'given-name', 'maxlength' => 60]]);
    $html .= depo_cab_field('middle_name', 'Отчество', ['optional' => true, 'attrs' => ['autocomplete' => 'additional-name', 'maxlength' => 60]]);
    $html .= depo_cab_field('phone', 'Телефон', ['type' => 'tel', 'required' => true, 'attrs' => ['autocomplete' => 'tel', 'data-phone-mask' => '', 'placeholder' => '+7 (___) ___-__-__']]);
    $html .= depo_cab_field('email', 'Email', ['type' => 'email', 'required' => true, 'wide' => true, 'hint' => 'Используется для входа и уведомлений', 'attrs' => ['autocomplete' => 'email', 'maxlength' => 120]]);
    $html .= depo_cab_field('password', 'Пароль', ['type' => 'password', 'required' => true, 'hint' => 'Не короче 8 символов, буквы и цифры', 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8]]);
    $html .= depo_cab_field('password2', 'Повторите пароль', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'new-password']]);
    $html .= '</div>' . depo_cab_consent();
    $html .= '<button class="btn btn--accent btn--block" type="submit">Зарегистрироваться</button></form>';
    return depo_cab_guest_wrap($html, 'Уже зарегистрированы? <a href="' . esc_url(depo_cab_url('login')) . '">Войти</a>');
}

function depo_cab_view_lost_password(): string
{
    $html = '<p class="muted">Укажите email, который вы использовали при регистрации. Мы отправим ссылку для создания нового пароля.</p>';
    $html .= depo_cab_form_open('lost_password') . depo_cab_field('email', 'Email', ['type' => 'email', 'required' => true, 'attrs' => ['autocomplete' => 'email']]);
    $html .= '<button class="btn btn--accent btn--block" type="submit">Отправить ссылку</button></form>';
    return depo_cab_guest_wrap($html, '<a href="' . esc_url(depo_cab_url('login')) . '">Вернуться ко входу</a>');
}

function depo_cab_view_reset_password(): string
{
    $user = depo_cab_reset_user();
    if (is_wp_error($user)) {
        return depo_cab_guest_wrap('<div class="cab-alert cab-alert--error">Ссылка для восстановления устарела или уже использована.</div>', '<a href="' . esc_url(depo_cab_url('lost-password')) . '">Запросить новую ссылку</a>');
    }
    $html = depo_cab_form_open('reset_password');
    $html .= '<input type="hidden" name="key" value="' . esc_attr(sanitize_text_field(wp_unslash($_REQUEST['key'] ?? ''))) . '"><input type="hidden" name="login" value="' . esc_attr($user->user_login) . '">';
    $html .= depo_cab_field('password', 'Новый пароль', ['type' => 'password', 'required' => true, 'hint' => 'Не короче 8 символов, буквы и цифры', 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8]]);
    $html .= depo_cab_field('password2', 'Повторите пароль', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'new-password']]);
    $html .= '<button class="btn btn--accent btn--block" type="submit">Сохранить пароль</button></form>';
    return depo_cab_guest_wrap($html);
}
