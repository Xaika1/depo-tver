<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('plugins_loaded', function () {
    if (!class_exists('Depo_Fields')) {
        return;
    }
    $note = 'Состав сведений и атрибуты itemprop сформированы по Постановлению Правительства РФ № 1802 от 20.10.2021 и требованиям Рособрнадзора к структуре сайта (приказ № 1493 от 04.08.2023). Перед публикацией проверьте применимость к ИП, осуществляющему образовательную деятельность, по действующим редакциям. Документы (лицензия, правила, порядки) прикрепляются в разделе «Документы» с указанием места в «Сведениях».';

    Depo_Fields::options_page('depo-sveden', 'Сведения об ОО', [
        'common' => [
            'title' => 'Основные сведения',
            'note' => $note,
            'fields' => [
                ['key' => 'sv_full_name', 'label' => 'Полное наименование', 'type' => 'text', 'help' => 'Пусто — берется из «Настройки ДЕПО».'],
                ['key' => 'sv_short_name', 'label' => 'Сокращенное наименование', 'type' => 'text'],
                ['key' => 'sv_reg_date', 'label' => 'Дата государственной регистрации', 'type' => 'date'],
                ['key' => 'sv_founder', 'label' => 'Учредитель', 'type' => 'table', 'cols' => ['Наименование', 'Адрес', 'Телефон', 'Email', 'Сайт'], 'help' => 'Для ИП учредитель отсутствует — оставьте пустым, будет выведено «Не предусмотрен».'],
                ['key' => 'sv_places', 'label' => 'Места осуществления образовательной деятельности', 'type' => 'textarea', 'rows' => 3, 'help' => 'Каждый адрес с новой строки. Пусто — адрес организации.'],
                ['key' => 'sv_branches', 'label' => 'Филиалы и представительства', 'type' => 'text', 'default' => 'Отсутствуют'],
                ['key' => 'sv_work_time', 'label' => 'Режим и график работы', 'type' => 'textarea', 'rows' => 3, 'help' => 'Пусто — берется из «Настройки ДЕПО».'],
            ],
        ],
        'struct' => [
            'title' => 'Структура',
            'fields' => [
                ['key' => 'sv_struct_text', 'label' => 'Сведения о структуре', 'type' => 'textarea', 'rows' => 3],
                ['key' => 'sv_struct', 'label' => 'Структурные подразделения / органы управления', 'type' => 'table', 'cols' => ['Наименование', 'ФИО руководителя', 'Должность', 'Адрес', 'Сайт', 'Email', 'Ссылка на положение']],
            ],
        ],
        'education' => [
            'title' => 'Образование',
            'fields' => [
                ['key' => 'sv_edu_text', 'label' => 'Общая информация', 'type' => 'textarea', 'rows' => 4],
                ['key' => 'sv_edu_results', 'label' => 'Результаты приема / перевода / отчисления', 'type' => 'textarea', 'rows' => 3],
            ],
        ],
        'managers' => [
            'title' => 'Руководство',
            'fields' => [
                ['key' => 'sv_managers', 'label' => 'Руководство', 'type' => 'table', 'cols' => ['ФИО', 'Должность', 'Телефон', 'Email'], 'help' => 'Пусто — выводится индивидуальный предприниматель с контактами из настроек.'],
            ],
        ],
        'objects' => [
            'title' => 'МТО и доступная среда',
            'fields' => [
                ['key' => 'sv_cabinets', 'label' => 'Учебные кабинеты', 'type' => 'table', 'cols' => ['Адрес', 'Наименование', 'Оснащенность', 'Приспособленность для лиц с ОВЗ']],
                ['key' => 'sv_practice', 'label' => 'Объекты для практических занятий', 'type' => 'table', 'cols' => ['Адрес', 'Наименование', 'Оснащенность', 'Приспособленность для лиц с ОВЗ']],
                ['key' => 'sv_library', 'label' => 'Библиотека', 'type' => 'textarea', 'rows' => 2],
                ['key' => 'sv_sport', 'label' => 'Объекты спорта', 'type' => 'textarea', 'rows' => 2],
                ['key' => 'sv_means', 'label' => 'Средства обучения и воспитания', 'type' => 'textarea', 'rows' => 3],
                ['key' => 'sv_ovz_access', 'label' => 'Обеспечение доступа в здание для инвалидов и лиц с ОВЗ', 'type' => 'textarea', 'rows' => 3],
                ['key' => 'sv_health', 'label' => 'Условия охраны здоровья обучающихся', 'type' => 'textarea', 'rows' => 3],
                ['key' => 'sv_comnet', 'label' => 'Доступ к ИТ-системам и сетям', 'type' => 'textarea', 'rows' => 2],
                ['key' => 'sv_er', 'label' => 'Электронные образовательные ресурсы', 'type' => 'textarea', 'rows' => 2],
                ['key' => 'sv_ovz_tech', 'label' => 'Специальные технические средства для инвалидов и лиц с ОВЗ', 'type' => 'textarea', 'rows' => 2],
            ],
        ],
        'paid' => [
            'title' => 'Платные услуги',
            'fields' => [
                ['key' => 'sv_paid_text', 'label' => 'Информация о платных услугах', 'type' => 'textarea', 'rows' => 3],
                ['key' => 'sv_paid_prices', 'label' => 'Стоимость обучения', 'type' => 'table', 'cols' => ['Программа', 'Стоимость'], 'help' => 'Пусто — таблица формируется из стоимости в карточках программ.'],
            ],
        ],
        'budget' => [
            'title' => 'ФХД',
            'fields' => [
                ['key' => 'sv_budget_volume', 'label' => 'Объем образовательной деятельности', 'type' => 'textarea', 'rows' => 3],
                ['key' => 'sv_budget_flow', 'label' => 'Поступление и расходование средств', 'type' => 'textarea', 'rows' => 3],
            ],
        ],
        'grants' => [
            'title' => 'Стипендии',
            'fields' => [
                ['key' => 'sv_grants', 'label' => 'Стипендии', 'type' => 'textarea', 'rows' => 2],
                ['key' => 'sv_support', 'label' => 'Меры поддержки обучающихся', 'type' => 'textarea', 'rows' => 2],
                ['key' => 'sv_hostel', 'label' => 'Общежитие, интернат', 'type' => 'textarea', 'rows' => 2],
                ['key' => 'sv_job', 'label' => 'Трудоустройство выпускников', 'type' => 'textarea', 'rows' => 2],
            ],
        ],
        'inter' => [
            'title' => 'Международное',
            'fields' => [
                ['key' => 'sv_inter_text', 'label' => 'Международное сотрудничество', 'type' => 'textarea', 'rows' => 2],
                ['key' => 'sv_inter_dog', 'label' => 'Заключенные договоры', 'type' => 'table', 'cols' => ['Государство', 'Организация', 'Реквизиты договора']],
            ],
        ],
        'catering' => [
            'title' => 'Питание',
            'fields' => [
                ['key' => 'sv_meals', 'label' => 'Условия питания обучающихся', 'type' => 'textarea', 'rows' => 3],
            ],
        ],
    ], 'depo-settings');
}, 20);
