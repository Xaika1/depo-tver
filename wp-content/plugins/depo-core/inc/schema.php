<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_icon_choices(): array
{
    return [
        'flame' => 'Сварка (пламя)',
        'excavator' => 'Спецтехника',
        'bolt' => 'Электрика',
        'wrench' => 'Слесарное дело',
        'gear' => 'Шестерня',
        'crane' => 'Крановое дело',
        'hardhat' => 'Каска',
        'book' => 'Книга',
    ];
}

add_action('plugins_loaded', function () {
    Depo_Fields::options_page('depo-settings', 'Настройки ДЕПО', [
        'org' => [
            'title' => 'Организация',
            'note' => 'Эти данные выводятся в шапке, подвале, на странице контактов, в формах и в разделе «Сведения об образовательной организации». Изменение здесь обновляет все блоки сайта.',
            'fields' => [
                ['key' => 'brand_name', 'label' => 'Коммерческое название', 'type' => 'text'],
                ['key' => 'brand_tagline', 'label' => 'Подпись под логотипом', 'type' => 'textarea', 'rows' => 3, 'help' => 'Каждая строка — отдельная строка подписи.'],
                ['key' => 'ip_full_name', 'label' => 'Полное наименование ИП', 'type' => 'text'],
                ['key' => 'ip_short_name', 'label' => 'Краткое наименование', 'type' => 'text'],
                ['key' => 'inn', 'label' => 'ИНН', 'type' => 'text'],
                ['key' => 'ogrnip', 'label' => 'ОГРНИП', 'type' => 'text'],
                ['key' => 'address', 'label' => 'Адрес (полный)', 'type' => 'text'],
                ['key' => 'address_short', 'label' => 'Адрес (кратко, для шапки)', 'type' => 'text'],
                ['key' => 'phone', 'label' => 'Телефон', 'type' => 'text'],
                ['key' => 'email', 'label' => 'Электронная почта', 'type' => 'email'],
                ['key' => 'work_hours', 'label' => 'Режим работы', 'type' => 'textarea', 'rows' => 3, 'help' => 'Например: «Пн–Пт: 09:00–18:00». Уточняется у заказчика — пока поле пустое, блок не выводится.'],
                ['key' => 'logo', 'label' => 'Логотип', 'type' => 'image', 'help' => 'Если не задан, используется логотип из темы.'],
                ['key' => 'footer_about', 'label' => 'Краткое описание (подвал)', 'type' => 'textarea', 'rows' => 3],
            ],
        ],
        'license' => [
            'title' => 'Лицензия',
            'fields' => [
                ['key' => 'license_number', 'label' => 'Номер лицензии / записи в реестре', 'type' => 'text'],
                ['key' => 'license_date', 'label' => 'Дата предоставления', 'type' => 'date'],
                ['key' => 'license_issuer', 'label' => 'Лицензирующий орган', 'type' => 'text'],
                ['key' => 'license_text', 'label' => 'Краткая информация для главной', 'type' => 'textarea', 'rows' => 3],
                ['key' => 'license_registry_url', 'label' => 'Ссылка на выписку из реестра лицензий', 'type' => 'url'],
            ],
        ],
        'home' => [
            'title' => 'Главная',
            'note' => 'Показатели публикуются только подтвержденные. Пустой показатель не выводится.',
            'fields' => [
                ['key' => 'hero_eyebrow', 'label' => 'Надзаголовок первого экрана', 'type' => 'text', 'help' => 'Например: «Лицензированный учебный центр» — только при наличии лицензии.'],
                ['key' => 'hero_title', 'label' => 'Заголовок первого экрана', 'type' => 'text'],
                ['key' => 'hero_subtitle', 'label' => 'Подзаголовок', 'type' => 'textarea', 'rows' => 3],
                ['key' => 'hero_image', 'label' => 'Фотография первого экрана', 'type' => 'image', 'help' => 'Рекомендуемый размер 1400×1000, WebP.'],
                ['key' => 'hero_badge', 'label' => 'Подпись на фотографии', 'type' => 'text'],
                ['key' => 'about_text', 'label' => 'Текст блока «О нас»', 'type' => 'textarea', 'rows' => 5],
                ['key' => 'about_image_1', 'label' => 'Фото «О нас» — большое', 'type' => 'image'],
                ['key' => 'about_image_2', 'label' => 'Фото «О нас» — малое 1', 'type' => 'image'],
                ['key' => 'about_image_3', 'label' => 'Фото «О нас» — малое 2', 'type' => 'image'],
                ['key' => 'about_badge', 'label' => 'Подпись на фото «О нас»', 'type' => 'text'],
                ['key' => 'stat_1_value', 'label' => 'Показатель 1 — значение', 'type' => 'text'],
                ['key' => 'stat_1_label', 'label' => 'Показатель 1 — подпись', 'type' => 'text'],
                ['key' => 'stat_2_value', 'label' => 'Показатель 2 — значение', 'type' => 'text'],
                ['key' => 'stat_2_label', 'label' => 'Показатель 2 — подпись', 'type' => 'text'],
                ['key' => 'stat_3_value', 'label' => 'Показатель 3 — значение', 'type' => 'text'],
                ['key' => 'stat_3_label', 'label' => 'Показатель 3 — подпись', 'type' => 'text'],
                ['key' => 'stat_4_value', 'label' => 'Показатель 4 — значение', 'type' => 'text'],
                ['key' => 'stat_4_label', 'label' => 'Показатель 4 — подпись', 'type' => 'text'],
                ['key' => 'cta_image', 'label' => 'Фото финального баннера', 'type' => 'image'],
            ],
        ],
        'social' => [
            'title' => 'Соцсети и карта',
            'fields' => [
                ['key' => 'social_vk', 'label' => 'ВКонтакте', 'type' => 'url'],
                ['key' => 'social_telegram', 'label' => 'Telegram', 'type' => 'url'],
                ['key' => 'social_max', 'label' => 'MAX', 'type' => 'url'],
                ['key' => 'social_youtube', 'label' => 'YouTube / RuTube', 'type' => 'url'],
                ['key' => 'map_link', 'label' => 'Ссылка «Открыть на карте»', 'type' => 'url'],
                ['key' => 'map_embed', 'label' => 'Адрес iframe Яндекс.Карт', 'type' => 'url', 'help' => 'Из конструктора карт Яндекса: значение src. Карта подгружается только при прокрутке до нее.'],
            ],
        ],
        'integrations' => [
            'title' => 'Заявки и аналитика',
            'fields' => [
                ['key' => 'notify_email', 'label' => 'Email для заявок', 'type' => 'email', 'help' => 'Отправку писем настройте через WP Mail SMTP.'],
                ['key' => 'metrika_id', 'label' => 'Номер счетчика Яндекс Метрики', 'type' => 'text'],
                ['key' => 'yandex_verification', 'label' => 'Код подтверждения Яндекс Вебмастера', 'type' => 'text', 'help' => 'Только значение content из мета-тега.'],
                ['key' => 'privacy_page', 'label' => 'ID страницы «Политика обработки ПДн»', 'type' => 'number'],
                ['key' => 'consent_page', 'label' => 'ID страницы «Согласие на обработку ПДн»', 'type' => 'number'],
                ['key' => 'demo_mode', 'label' => 'Демонстрационный режим', 'type' => 'checkbox', 'message' => 'Показывать плашку «Данные демонстрационные» (отключить перед запуском)'],
            ],
        ],
    ]);

    Depo_Fields::post_box('program', 'Параметры программы', ['edu_program'], [
        ['key' => 'popular', 'label' => 'Популярная программа', 'type' => 'checkbox', 'message' => 'Показывать на главной'],
        ['key' => 'icon', 'label' => 'Иконка', 'type' => 'select', 'choices' => depo_icon_choices()],
        ['key' => 'edu_code', 'label' => 'Код профессии', 'type' => 'text', 'help' => 'По перечню профессий рабочих (например, 19756).'],
        ['key' => 'edu_level', 'label' => 'Уровень образования / подвид', 'type' => 'text', 'help' => 'Например: «Профессиональное обучение», «Дополнительное профессиональное образование».'],
        ['key' => 'duration', 'label' => 'Срок обучения', 'type' => 'text', 'help' => 'Например: «от 1,5 месяца».'],
        ['key' => 'hours', 'label' => 'Объем, ак. часов', 'type' => 'number'],
        ['key' => 'price', 'label' => 'Стоимость, ₽', 'type' => 'number', 'help' => 'Пусто — стоимость не публикуется.'],
        ['key' => 'price_note', 'label' => 'Примечание к стоимости', 'type' => 'text'],
        ['key' => 'audience', 'label' => 'Категория слушателей', 'type' => 'textarea', 'rows' => 3],
        ['key' => 'requirements', 'label' => 'Требования к поступающим', 'type' => 'textarea', 'rows' => 3],
        ['key' => 'program_content', 'label' => 'Содержание программы', 'type' => 'wysiwyg'],
        ['key' => 'curriculum', 'label' => 'Учебный план', 'type' => 'table', 'cols' => ['Раздел', 'Всего часов', 'Теория', 'Практика']],
        ['key' => 'attestation', 'label' => 'Итоговая аттестация', 'type' => 'textarea', 'rows' => 3],
        ['key' => 'document_issued', 'label' => 'Выдаваемый документ', 'type' => 'text'],
        ['key' => 'language', 'label' => 'Язык обучения', 'type' => 'text', 'default' => 'русский'],
        ['key' => 'students_count', 'label' => 'Численность обучающихся', 'type' => 'number', 'help' => 'Для раздела «Сведения» (за счет физических и юридических лиц).'],
        ['key' => 'doc_program', 'label' => 'Файл образовательной программы', 'type' => 'file'],
        ['key' => 'doc_plan', 'label' => 'Файл учебного плана', 'type' => 'file'],
        ['key' => 'doc_annotation', 'label' => 'Аннотации к рабочим программам', 'type' => 'file'],
        ['key' => 'doc_schedule', 'label' => 'Календарный учебный график', 'type' => 'file'],
        ['key' => 'doc_methodology', 'label' => 'Методические материалы', 'type' => 'file'],
        ['key' => 'practice_info', 'label' => 'Практика', 'type' => 'textarea', 'rows' => 2],
        ['key' => 'distance_info', 'label' => 'Электронное обучение и ДОТ', 'type' => 'textarea', 'rows' => 2],
        ['key' => 'seo_city', 'label' => 'SEO-формулировка', 'type' => 'text', 'help' => 'Например: «обучение на сварщика в Твери». Используется в заголовке страницы.'],
    ]);

    Depo_Fields::post_box('teacher', 'Сведения о преподавателе', ['teacher'], [
        ['key' => 'position', 'label' => 'Должность', 'type' => 'text'],
        ['key' => 'education', 'label' => 'Уровень образования', 'type' => 'textarea', 'rows' => 2],
        ['key' => 'qualification', 'label' => 'Квалификация', 'type' => 'textarea', 'rows' => 2],
        ['key' => 'speciality', 'label' => 'Направление подготовки / специальность', 'type' => 'textarea', 'rows' => 2],
        ['key' => 'degree', 'label' => 'Ученая степень', 'type' => 'text', 'default' => 'нет'],
        ['key' => 'academic_title', 'label' => 'Ученое звание', 'type' => 'text', 'default' => 'нет'],
        ['key' => 'training', 'label' => 'Повышение квалификации / переподготовка', 'type' => 'textarea', 'rows' => 3],
        ['key' => 'experience_total', 'label' => 'Общий стаж, лет', 'type' => 'text'],
        ['key' => 'experience_spec', 'label' => 'Стаж по специальности, лет', 'type' => 'text'],
        ['key' => 'disciplines', 'label' => 'Преподаваемые дисциплины', 'type' => 'textarea', 'rows' => 2],
        ['key' => 'programs', 'label' => 'Образовательные программы', 'type' => 'textarea', 'rows' => 2, 'help' => 'В реализации каких программ участвует.'],
    ]);

    Depo_Fields::post_box('document', 'Файл и реквизиты документа', ['edu_document'], [
        ['key' => 'file', 'label' => 'Файл', 'type' => 'file', 'help' => 'PDF, DOCX, XLSX. Документы, требующие подписи, размещаются как копии с подписью или с ЭП.'],
        ['key' => 'external_url', 'label' => 'Или внешняя ссылка', 'type' => 'url'],
        ['key' => 'doc_number', 'label' => 'Номер', 'type' => 'text'],
        ['key' => 'approved_date', 'label' => 'Дата утверждения', 'type' => 'date'],
        ['key' => 'updated_date', 'label' => 'Дата обновления', 'type' => 'date'],
        ['key' => 'sveden_role', 'label' => 'Место в разделе «Сведения»', 'type' => 'select', 'choices' => depo_sveden_doc_roles(), 'help' => 'Документ автоматически появится в нужном подразделе со специальной разметкой.'],
        ['key' => 'home_featured', 'label' => 'На главной', 'type' => 'checkbox', 'message' => 'Показывать в блоке «Лицензия и основные документы»'],
    ]);

    Depo_Fields::post_box('review', 'Данные отзыва', ['review'], [
        ['key' => 'program_name', 'label' => 'Пройденная программа', 'type' => 'text'],
        ['key' => 'review_date', 'label' => 'Дата отзыва', 'type' => 'date'],
        ['key' => 'rating', 'label' => 'Оценка', 'type' => 'select', 'choices' => ['5' => '5', '4' => '4', '3' => '3', '2' => '2', '1' => '1']],
        ['key' => 'photo_consent', 'label' => 'Согласие на публикацию фото', 'type' => 'checkbox', 'message' => 'Получено — фото можно показывать'],
        ['key' => 'source', 'label' => 'Источник / подтверждение', 'type' => 'text', 'help' => 'Внутреннее поле: откуда получен отзыв. На сайте не выводится.'],
    ], 'side');
});

function depo_sveden_doc_roles(): array
{
    return [
        'licenseDocLink' => 'Лицензия / выписка из реестра лицензий',
        'accreditationDocLink' => 'Свидетельство о гос. аккредитации',
        'ustavDocLink' => 'Устав / документ о регистрации',
        'priemDocLink' => 'Правила приема обучающихся',
        'modeDocLink' => 'Режим занятий обучающихся',
        'tekKontrolDocLink' => 'Формы, периодичность и порядок контроля и аттестации',
        'perevodDocLink' => 'Порядок перевода, отчисления, восстановления',
        'vozDocLink' => 'Порядок оформления возникновения/прекращения отношений',
        'localActStud' => 'Правила внутреннего распорядка обучающихся',
        'localActOrder' => 'Правила внутреннего трудового распорядка',
        'localActCollec' => 'Коллективный договор',
        'reportEduDocLink' => 'Отчет о результатах самообследования',
        'prescriptionDocLink' => 'Предписания органов надзора и отчеты об исполнении',
        'paidEdu' => 'Порядок оказания платных образовательных услуг',
        'paidDog' => 'Образец договора об оказании платных услуг',
        'paidSt' => 'Документ об утверждении стоимости обучения',
        'finPlanDocLink' => 'План финансово-хозяйственной деятельности',
        'localAct' => 'Иной локальный нормативный акт',
    ];
}
