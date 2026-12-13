<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_sv_opt(string $key, $default = '')
{
    return function_exists('depo_opt') ? depo_opt($key, $default) : $default;
}

function depo_sv_text(string $itemprop, $value, string $empty = 'Сведения отсутствуют', string $tag = 'div'): string
{
    $value = trim((string) $value);
    $html = $value !== '' ? nl2br(esc_html($value)) : '<span class="sv-empty">' . esc_html($empty) . '</span>';
    return sprintf('<%1$s itemprop="%2$s">%3$s</%1$s>', $tag, esc_attr($itemprop), $html);
}

function depo_sv_row(string $label, string $value_html): string
{
    return '<tr><th scope="row">' . esc_html($label) . '</th><td>' . $value_html . '</td></tr>';
}

function depo_sv_link(string $itemprop, string $url, string $label): string
{
    if (!$url) {
        return '';
    }
    return sprintf('<a itemprop="%s" href="%s" target="_blank" rel="noopener">%s</a>', esc_attr($itemprop), esc_url($url), esc_html($label));
}

function depo_sv_docs(string $role): array
{
    $docs = get_posts([
        'post_type' => 'edu_document',
        'numberposts' => -1,
        'meta_key' => 'sveden_role',
        'meta_value' => $role,
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
    ]);
    $out = [];
    foreach ($docs as $doc) {
        $url = depo_file_url(get_post_meta($doc->ID, 'file', true)) ?: (string) get_post_meta($doc->ID, 'external_url', true);
        $out[] = ['id' => $doc->ID, 'title' => get_the_title($doc), 'url' => $url];
    }
    return $out;
}

function depo_sv_doc_list(string $role, string $empty = 'Документ будет размещен'): string
{
    $docs = depo_sv_docs($role);
    if (!$docs) {
        return '<span class="sv-empty">' . esc_html($empty) . '</span>';
    }
    $items = [];
    foreach ($docs as $d) {
        $items[] = $d['url']
            ? '<li>' . depo_sv_link($role, $d['url'], $d['title']) . '</li>'
            : '<li>' . esc_html($d['title']) . ' <span class="sv-empty">(файл будет размещен)</span></li>';
    }
    return '<ul class="sv-docs">' . implode('', $items) . '</ul>';
}

function depo_sv_table(array $head, array $rows, string $row_itemprop, array $cell_props, string $empty = 'Сведения отсутствуют'): string
{
    $html = '<div class="sv-table-wrap"><table class="sv-table"><thead><tr>';
    foreach ($head as $h) {
        $html .= '<th scope="col">' . esc_html($h) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    if (!$rows) {
        $html .= '<tr itemprop="' . esc_attr($row_itemprop) . '"><td colspan="' . count($head) . '"><span class="sv-empty">' . esc_html($empty) . '</span></td></tr>';
    }
    foreach ($rows as $row) {
        $html .= '<tr itemprop="' . esc_attr($row_itemprop) . '">';
        foreach ($cell_props as $i => $prop) {
            $cell = $row[$i] ?? '';
            if (is_array($cell) && isset($cell['html'])) {
                $inner = $cell['html'];
            } elseif (preg_match('#^https?://#', (string) $cell)) {
                $inner = '<a href="' . esc_url($cell) . '" target="_blank" rel="noopener">Открыть</a>';
            } else {
                $inner = (string) $cell !== '' ? nl2br(esc_html((string) $cell)) : '—';
            }
            $html .= '<td' . ($prop ? ' itemprop="' . esc_attr($prop) . '"' : '') . '>' . $inner . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}

function depo_sv_file_cell(int $post_id, string $meta, string $itemprop): array
{
    $url = depo_file_url(get_post_meta($post_id, $meta, true));
    return ['html' => $url ? depo_sv_link($itemprop, $url, 'Открыть') : '<span class="sv-empty">—</span>'];
}

function depo_sveden_render(string $section): string
{
    $fn = 'depo_sveden_render_' . $section;
    $html = function_exists($fn) ? $fn() : '';
    return '<div class="sveden sveden--' . esc_attr($section) . '">' . apply_filters('depo_sveden_html', $html, $section) . '</div>';
}

function depo_sveden_render_common(): string
{
    $full = depo_sv_opt('sv_full_name', depo_sv_opt('ip_full_name'));
    $short = depo_sv_opt('sv_short_name', depo_sv_opt('ip_short_name'));
    $address = depo_sv_opt('address');
    $places = depo_lines(depo_sv_opt('sv_places', $address));
    $work = depo_sv_opt('sv_work_time', depo_sv_opt('work_hours'));
    $phone = depo_sv_opt('phone');
    $email = depo_sv_opt('email');
    $founders = depo_table_rows(depo_sv_opt('sv_founder'), 5);

    $places_html = '';
    foreach ($places as $p) {
        $places_html .= '<div itemprop="addressPlace">' . esc_html($p) . '</div>';
    }

    $html = '<table class="sv-props"><tbody>';
    $html .= depo_sv_row('Полное наименование', depo_sv_text('fullName', $full));
    $html .= depo_sv_row('Сокращенное наименование', depo_sv_text('shortName', $short));
    $html .= depo_sv_row('Дата государственной регистрации', depo_sv_text('regDate', depo_date(depo_sv_opt('sv_reg_date')), 'Уточняется'));
    $html .= depo_sv_row('ИНН / ОГРНИП', esc_html(depo_sv_opt('inn')) . ' / ' . esc_html(depo_sv_opt('ogrnip')));
    $html .= depo_sv_row('Место нахождения', depo_sv_text('address', $address));
    $html .= depo_sv_row('Места осуществления образовательной деятельности', $places_html ?: depo_sv_text('addressPlace', ''));
    $html .= depo_sv_row('Филиалы и представительства', depo_sv_text('filInfo', depo_sv_opt('sv_branches', 'Отсутствуют')));
    $html .= depo_sv_row('Режим и график работы', depo_sv_text('workTime', $work, 'Уточняется'));
    $html .= depo_sv_row('Контактные телефоны', '<a itemprop="telephone" href="' . esc_attr(depo_phone_href($phone)) . '">' . esc_html($phone) . '</a>');
    $html .= depo_sv_row('Адрес электронной почты', '<a itemprop="email" href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a>');
    $html .= '</tbody></table>';

    $html .= '<h2>Учредитель</h2>';
    if ($founders) {
        foreach ($founders as $f) {
            $html .= '<div class="sv-card" itemprop="uchredLaw">';
            $html .= '<p><strong itemprop="nameUchred">' . esc_html($f[0]) . '</strong></p>';
            $html .= '<p>Адрес: <span itemprop="addressUchred">' . esc_html($f[1]) . '</span></p>';
            $html .= '<p>Телефон: <span itemprop="telUchred">' . esc_html($f[2]) . '</span></p>';
            $html .= '<p>Email: <span itemprop="mailUchred">' . esc_html($f[3]) . '</span></p>';
            $html .= '<p>Сайт: <span itemprop="websiteUchred">' . esc_html($f[4]) . '</span></p></div>';
        }
    } else {
        $html .= '<div itemprop="uchredLaw"><p><span itemprop="nameUchred">Не предусмотрен</span> — образовательную деятельность осуществляет индивидуальный предприниматель непосредственно.</p></div>';
    }

    $html .= '<h2>Лицензия на осуществление образовательной деятельности</h2>';
    $lic = depo_sv_opt('license_number');
    if ($lic) {
        $html .= '<p>№ ' . esc_html($lic);
        if ($d = depo_sv_opt('license_date')) {
            $html .= ' от ' . esc_html(depo_date($d));
        }
        if ($issuer = depo_sv_opt('license_issuer')) {
            $html .= ', ' . esc_html($issuer);
        }
        $html .= '</p>';
    }
    $html .= depo_sv_doc_list('licenseDocLink', 'Выписка из реестра лицензий будет размещена');
    return $html;
}

function depo_sveden_render_struct(): string
{
    $rows = depo_table_rows(depo_sv_opt('sv_struct'), 7);
    $html = '';
    if ($text = depo_sv_opt('sv_struct_text')) {
        $html .= '<p>' . nl2br(esc_html($text)) . '</p>';
    }
    foreach ($rows as $i => $r) {
        if (preg_match('#^https?://#', $r[6])) {
            $rows[$i][6] = ['html' => depo_sv_link('divisionClauseDocLink', $r[6], 'Положение')];
        }
    }
    $html .= depo_sv_table(
        ['Наименование', 'Руководитель', 'Должность', 'Адрес', 'Сайт', 'Email', 'Положение'],
        $rows,
        'structOrgUprav',
        ['name', 'fio', 'post', 'addressStr', 'site', 'email', ''],
        'Структурные подразделения и органы управления не предусмотрены'
    );
    return $html;
}

function depo_sveden_render_document(): string
{
    $groups = [
        'licenseDocLink' => 'Лицензия на осуществление образовательной деятельности (выписка из реестра лицензий)',
        'accreditationDocLink' => 'Свидетельство о государственной аккредитации',
        'priemDocLink' => 'Правила приема обучающихся',
        'modeDocLink' => 'Режим занятий обучающихся',
        'tekKontrolDocLink' => 'Формы, периодичность и порядок текущего контроля успеваемости и промежуточной аттестации',
        'perevodDocLink' => 'Порядок и основания перевода, отчисления и восстановления обучающихся',
        'vozDocLink' => 'Порядок оформления возникновения, приостановления и прекращения отношений',
        'localActStud' => 'Правила внутреннего распорядка обучающихся',
        'localActOrder' => 'Правила внутреннего трудового распорядка',
        'localActCollec' => 'Коллективный договор',
        'reportEduDocLink' => 'Отчет о результатах самообследования',
        'prescriptionDocLink' => 'Предписания органов, осуществляющих государственный контроль (надзор), отчеты об исполнении',
        'localAct' => 'Иные локальные нормативные акты',
    ];
    $empty = [
        'accreditationDocLink' => 'Государственная аккредитация не проводится (программы профессионального обучения)',
        'localActCollec' => 'Коллективный договор не заключался',
        'prescriptionDocLink' => 'Предписания не выдавались',
    ];
    $html = '<table class="sv-props"><tbody>';
    foreach ($groups as $role => $label) {
        $html .= depo_sv_row($label, depo_sv_doc_list($role, $empty[$role] ?? 'Документ будет размещен'));
    }
    return $html . '</tbody></table>';
}

function depo_sveden_programs(): array
{
    return get_posts(['post_type' => 'edu_program', 'numberposts' => -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']]);
}

function depo_sveden_render_education(): string
{
    $html = '';
    if ($text = depo_sv_opt('sv_edu_text')) {
        $html .= '<p>' . nl2br(esc_html($text)) . '</p>';
    }
    $programs = depo_sveden_programs();
    $rows = [];
    $nums = [];
    foreach ($programs as $p) {
        $code = (string) get_post_meta($p->ID, 'edu_code', true);
        $level = (string) get_post_meta($p->ID, 'edu_level', true) ?: depo_term_names($p->ID, 'program_type');
        $form = depo_term_names($p->ID, 'program_form');
        $title = get_the_title($p);
        $rows[] = [
            $code,
            ['html' => '<a href="' . esc_url(get_permalink($p)) . '">' . esc_html($title) . '</a>'],
            $level,
            $form,
            (string) get_post_meta($p->ID, 'duration', true),
            (string) get_post_meta($p->ID, 'language', true) ?: 'русский',
            depo_sv_file_cell($p->ID, 'doc_program', 'opMain'),
            depo_sv_file_cell($p->ID, 'doc_plan', 'educationPlan'),
            depo_sv_file_cell($p->ID, 'doc_annotation', 'educationAnnotation'),
            depo_sv_file_cell($p->ID, 'doc_schedule', 'educationShedule'),
            depo_sv_file_cell($p->ID, 'doc_methodology', 'methodology'),
            (string) get_post_meta($p->ID, 'practice_info', true),
            (string) get_post_meta($p->ID, 'distance_info', true),
        ];
        $count = get_post_meta($p->ID, 'students_count', true);
        $nums[] = [$code, $title, $level, $form, $count === '' ? '0' : (string) $count, '0', '0', '0', $count === '' ? '0' : (string) $count];
    }
    $html .= '<h2>Реализуемые образовательные программы</h2>';
    $html .= depo_sv_table(
        ['Код', 'Наименование', 'Уровень / подвид', 'Форма обучения', 'Нормативный срок', 'Язык', 'Программа', 'Учебный план', 'Аннотации', 'Календарный график', 'Методические материалы', 'Практика', 'ЭО и ДОТ'],
        $rows,
        'eduOp',
        ['eduCode', 'eduName', 'eduLevel', 'eduForm', 'learningTerm', 'language', '', '', '', '', '', 'eduPr', 'eduEl'],
        'Программы будут добавлены'
    );
    $html .= '<h2>Численность обучающихся</h2>';
    $html .= depo_sv_table(
        ['Код', 'Наименование', 'Уровень / подвид', 'Форма обучения', 'Всего', 'За счет федерального бюджета', 'За счет бюджетов субъектов РФ', 'За счет местных бюджетов', 'По договорам за счет физических и (или) юридических лиц'],
        $nums,
        'eduChislen',
        ['eduCode', 'eduName', 'eduLevel', 'eduForm', 'numberAll', 'numberBF', 'numberBR', 'numberBM', 'numberP']
    );
    if ($res = depo_sv_opt('sv_edu_results')) {
        $html .= '<h2>Результаты приема, перевода, отчисления</h2><p>' . nl2br(esc_html($res)) . '</p>';
    }
    return $html;
}

function depo_sveden_render_managers(): string
{
    $rows = depo_table_rows(depo_sv_opt('sv_managers'), 4);
    if (!$rows) {
        $name = trim(str_replace('Индивидуальный предприниматель', '', depo_sv_opt('ip_full_name')));
        $rows[] = [$name, 'Индивидуальный предприниматель', depo_sv_opt('phone'), depo_sv_opt('email')];
    }
    return depo_sv_table(['ФИО', 'Должность', 'Телефон', 'Email'], $rows, 'rucovodstvo', ['fio', 'post', 'telephone', 'email']);
}

function depo_sveden_render_employees(): string
{
    $teachers = get_posts(['post_type' => 'teacher', 'numberposts' => -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']]);
    $rows = [];
    foreach ($teachers as $t) {
        $m = fn($k) => (string) get_post_meta($t->ID, $k, true);
        $rows[] = [
            get_the_title($t), $m('position'), $m('disciplines'), $m('education'), $m('qualification'),
            $m('degree') ?: 'нет', $m('academic_title') ?: 'нет', $m('training'), $m('experience_total'), $m('experience_spec'), $m('programs'),
        ];
    }
    return depo_sv_table(
        ['ФИО', 'Должность', 'Преподаваемые дисциплины', 'Уровень образования', 'Квалификация', 'Ученая степень', 'Ученое звание', 'Повышение квалификации / переподготовка', 'Общий стаж', 'Стаж по специальности', 'Образовательные программы'],
        $rows,
        'teachingStaff',
        ['fio', 'post', 'teachingDiscipline', 'teachingLevel', 'teachingQual', 'degree', 'academStat', 'profDevelopment', 'genExperience', 'specExperience', 'teachingOp'],
        'Сведения о педагогических работниках будут размещены'
    );
}

function depo_sveden_render_objects(): string
{
    $html = '<h2>Учебные кабинеты</h2>';
    $html .= depo_sv_table(['Адрес', 'Наименование', 'Оснащенность', 'Приспособленность для лиц с ОВЗ'], depo_table_rows(depo_sv_opt('sv_cabinets'), 4), 'purposeCab', ['addressCab', 'nameCab', 'osnCab', 'ovzCab']);
    $html .= '<h2>Объекты для проведения практических занятий</h2>';
    $html .= depo_sv_table(['Адрес', 'Наименование', 'Оснащенность', 'Приспособленность для лиц с ОВЗ'], depo_table_rows(depo_sv_opt('sv_practice'), 4), 'purposePrac', ['addressPrac', 'namePrac', 'osnPrac', 'ovzPrac']);
    $html .= '<table class="sv-props"><tbody>';
    $html .= depo_sv_row('Библиотека', depo_sv_text('purposeLibr', depo_sv_opt('sv_library'), 'Отсутствует'));
    $html .= depo_sv_row('Объекты спорта', depo_sv_text('purposeSport', depo_sv_opt('sv_sport'), 'Отсутствуют'));
    $html .= depo_sv_row('Средства обучения и воспитания', depo_sv_text('meansTraining', depo_sv_opt('sv_means')));
    $html .= depo_sv_row('Условия охраны здоровья обучающихся', depo_sv_text('health', depo_sv_opt('sv_health')));
    $html .= depo_sv_row('Доступ к информационным системам и сетям', depo_sv_text('comNet', depo_sv_opt('sv_comnet')));
    $html .= depo_sv_row('Электронные образовательные ресурсы', depo_sv_text('erList', depo_sv_opt('sv_er'), 'Отсутствуют'));
    $html .= '</tbody></table><h2>Доступная среда</h2><table class="sv-props"><tbody>';
    $html .= depo_sv_row('Обеспечение беспрепятственного доступа в здание', depo_sv_text('purposeFacilOvz', depo_sv_opt('sv_ovz_access')));
    $html .= depo_sv_row('Специальные технические средства обучения', depo_sv_text('techOvz', depo_sv_opt('sv_ovz_tech')));
    $html .= depo_sv_row('Версия сайта для слабовидящих', '<span itemprop="comNetOvz">Доступна по кнопке со значком глаза в шапке сайта</span>');
    return $html . '</tbody></table>';
}

function depo_sveden_render_paid_edu(): string
{
    $html = '';
    if ($text = depo_sv_opt('sv_paid_text')) {
        $html .= '<p>' . nl2br(esc_html($text)) . '</p>';
    }
    $html .= '<table class="sv-props"><tbody>';
    $html .= depo_sv_row('Порядок оказания платных образовательных услуг', depo_sv_doc_list('paidEdu'));
    $html .= depo_sv_row('Образец договора об оказании платных образовательных услуг', depo_sv_doc_list('paidDog'));
    $html .= depo_sv_row('Документ об утверждении стоимости обучения', depo_sv_doc_list('paidSt'));
    $html .= '</tbody></table>';
    $prices = depo_table_rows(depo_sv_opt('sv_paid_prices'), 2);
    if (!$prices) {
        foreach (depo_sveden_programs() as $p) {
            $price = get_post_meta($p->ID, 'price', true);
            if ($price !== '' && $price !== null) {
                $prices[] = [get_the_title($p), number_format_i18n((float) $price) . ' ₽'];
            }
        }
    }
    if ($prices) {
        $html .= '<h2>Стоимость обучения</h2>';
        $html .= depo_sv_table(['Программа', 'Стоимость'], $prices, 'paidSt', ['', '']);
    }
    return $html;
}

function depo_sveden_render_budget(): string
{
    $html = '<table class="sv-props"><tbody>';
    $html .= depo_sv_row('Объем образовательной деятельности', depo_sv_text('volume', depo_sv_opt('sv_budget_volume'), 'Сведения будут размещены'));
    $html .= depo_sv_row('Поступление и расходование финансовых и материальных средств', depo_sv_text('finRas', depo_sv_opt('sv_budget_flow'), 'Сведения будут размещены'));
    $html .= depo_sv_row('План финансово-хозяйственной деятельности', depo_sv_doc_list('finPlanDocLink', 'Не составляется'));
    return $html . '</tbody></table>';
}

function depo_sveden_render_grants(): string
{
    $html = '<table class="sv-props"><tbody>';
    $html .= depo_sv_row('Стипендии', depo_sv_text('grant', depo_sv_opt('sv_grants'), 'Не предусмотрены'));
    $html .= depo_sv_row('Меры социальной поддержки', depo_sv_text('support', depo_sv_opt('sv_support'), 'Не предусмотрены'));
    $html .= depo_sv_row('Общежитие, интернат', depo_sv_text('hostelInfo', depo_sv_opt('sv_hostel'), 'Не предоставляется'));
    $html .= depo_sv_row('Трудоустройство выпускников', depo_sv_text('graduateJob', depo_sv_opt('sv_job'), 'Сведения будут размещены'));
    return $html . '</tbody></table>';
}

function depo_sveden_render_inter(): string
{
    $html = '';
    if ($text = depo_sv_opt('sv_inter_text')) {
        $html .= '<p>' . nl2br(esc_html($text)) . '</p>';
    }
    $html .= depo_sv_table(['Государство', 'Наименование организации', 'Реквизиты договора'], depo_table_rows(depo_sv_opt('sv_inter_dog'), 3), 'internationalDog', ['stateName', 'orgName', 'dogReg'], 'Договоры с иностранными организациями не заключались');
    return $html;
}

function depo_sveden_render_catering(): string
{
    return '<table class="sv-props"><tbody>' . depo_sv_row('Условия питания обучающихся', depo_sv_text('meals', depo_sv_opt('sv_meals'), 'Организация питания не предусмотрена')) . '</tbody></table>';
}

function depo_sveden_menu(string $current = ''): string
{
    $html = '<nav class="sveden-menu" aria-label="Сведения об образовательной организации"><ul>';
    $html .= '<li' . ($current === '' ? ' class="is-active"' : '') . '><a href="' . esc_url(depo_sveden_url()) . '"' . ($current === '' ? ' aria-current="page"' : '') . '>Все подразделы</a></li>';
    foreach (depo_sveden_sections() as $slug => $title) {
        $active = $slug === $current;
        $html .= '<li' . ($active ? ' class="is-active"' : '') . '><a href="' . esc_url(depo_sveden_url($slug)) . '"' . ($active ? ' aria-current="page"' : '') . '>' . esc_html($title) . '</a></li>';
    }
    return $html . '</ul></nav>';
}

function depo_sveden_index(): string
{
    $html = '<ol class="sveden-index">';
    foreach (depo_sveden_sections() as $slug => $title) {
        $html .= '<li><a href="' . esc_url(depo_sveden_url($slug)) . '">' . esc_html($title) . '</a></li>';
    }
    return $html . '</ol>';
}

add_shortcode('sveden', function ($atts) {
    $atts = shortcode_atts(['section' => ''], $atts);
    $section = sanitize_key($atts['section']);
    return $section && isset(depo_sveden_sections()[$section]) ? depo_sveden_render($section) : depo_sveden_index();
});

add_shortcode('sveden_menu', function () {
    return depo_sveden_menu((string) get_query_var('sveden_section'));
});
