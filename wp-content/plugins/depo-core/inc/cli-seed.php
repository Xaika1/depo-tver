<?php
if (!defined('ABSPATH')) {
    exit;
}

final class Depo_Seed_Command
{
    /**
     * Создает структуру сайта: страницы, меню, термины, примеры программ, документов и новостей.
     *
     * ## OPTIONS
     *
     * [--no-demo]
     * : Не создавать демонстрационные программы и новости, только структуру.
     *
     * ## EXAMPLES
     *
     *     wp depo seed
     */
    public function seed($args, $assoc)
    {
        $demo = !isset($assoc['no-demo']);
        depo_set_default_options();

        $pages = [
            'home' => ['Главная', ''],
            'about' => ['О нас', $this->about_text()],
            'contacts' => ['Контакты', ''],
            'news' => ['Новости', ''],
            'privacy-policy' => ['Политика обработки персональных данных', $this->privacy_text()],
            'consent' => ['Согласие на обработку персональных данных', $this->consent_text()],
        ];
        $ids = [];
        foreach ($pages as $slug => [$title, $content]) {
            $existing = get_page_by_path($slug);
            if ($existing) {
                $ids[$slug] = $existing->ID;
                if ($existing->post_status !== 'publish') {
                    wp_update_post(['ID' => $existing->ID, 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content]);
                    WP_CLI::log("Страница обновлена: $title");
                }
                continue;
            }
            $ids[$slug] = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content]);
            WP_CLI::log("Страница: $title");
        }
        update_option('show_on_front', 'page');
        update_option('page_on_front', $ids['home']);
        update_option('page_for_posts', $ids['news']);
        update_option('wp_page_for_privacy_policy', $ids['privacy-policy']);
        update_option('options_privacy_page', $ids['privacy-policy']);
        update_option('options_consent_page', $ids['consent']);

        $terms = [
            'program_type' => ['Профессиональная подготовка', 'Переподготовка', 'Повышение квалификации'],
            'program_form' => ['Очная', 'Очно-заочная', 'Дистанционная'],
            'program_direction' => ['Сварочное производство', 'Строительная и дорожная техника', 'Электротехника', 'Инженерные системы'],
            'doc_category' => ['Лицензия', 'Образовательные программы', 'Локальные нормативные акты', 'Платные образовательные услуги', 'Отчеты'],
        ];
        $term_ids = [];
        foreach ($terms as $tax => $names) {
            foreach ($names as $i => $name) {
                $t = term_exists($name, $tax) ?: wp_insert_term($name, $tax);
                if (!is_wp_error($t)) {
                    $term_ids[$tax][$name] = (int) $t['term_id'];
                    if ($tax === 'doc_category') {
                        update_term_meta((int) $t['term_id'], 'order', $i + 1);
                    }
                }
            }
        }

        $docs = [
            ['Выписка из реестра лицензий на осуществление образовательной деятельности', 'Лицензия', 'licenseDocLink', true],
            ['Образовательные программы', 'Образовательные программы', 'localAct', true],
            ['Правила внутреннего распорядка обучающихся', 'Локальные нормативные акты', 'localActStud', true],
            ['Положение об оказании платных образовательных услуг', 'Платные образовательные услуги', 'paidEdu', true],
            ['Правила приема обучающихся', 'Локальные нормативные акты', 'priemDocLink', false],
            ['Положение о режиме занятий обучающихся', 'Локальные нормативные акты', 'modeDocLink', false],
            ['Положение о формах, периодичности и порядке текущего контроля и аттестации', 'Локальные нормативные акты', 'tekKontrolDocLink', false],
            ['Порядок оформления возникновения, приостановления и прекращения образовательных отношений', 'Локальные нормативные акты', 'vozDocLink', false],
            ['Образец договора об оказании платных образовательных услуг', 'Платные образовательные услуги', 'paidDog', false],
            ['Приказ об утверждении стоимости обучения', 'Платные образовательные услуги', 'paidSt', false],
            ['Отчет о результатах самообследования', 'Отчеты', 'reportEduDocLink', false],
        ];
        foreach ($docs as $i => [$title, $cat, $role, $featured]) {
            if ($this->exists($title, 'edu_document')) {
                continue;
            }
            $id = wp_insert_post(['post_type' => 'edu_document', 'post_status' => 'publish', 'post_title' => $title, 'menu_order' => $i]);
            wp_set_object_terms($id, [$term_ids['doc_category'][$cat]], 'doc_category');
            update_post_meta($id, 'sveden_role', $role);
            update_post_meta($id, 'home_featured', $featured ? 1 : 0);
        }
        WP_CLI::log('Документы: созданы карточки без файлов — прикрепите файлы в админ-панели.');

        if ($demo) {
            $this->seed_demo($term_ids);
        }

        $this->seed_menus($ids, $term_ids);

        global $wp_rewrite;
        $wp_rewrite->set_permalink_structure('/%postname%/');
        flush_rewrite_rules();
        WP_CLI::success('Структура сайта создана.');
    }

    private function exists(string $title, string $post_type): bool
    {
        return (bool) get_posts(['post_type' => $post_type, 'title' => $title, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids']);
    }

    private function seed_demo(array $t): void
    {
        update_option('options_demo_mode', 1);
        $opts = [
            'hero_eyebrow' => 'Учебный центр в Твери',
            'stat_1_value' => '10+', 'stat_1_label' => 'лет опыта работы',
            'stat_2_value' => '5000+', 'stat_2_label' => 'выпускников',
            'stat_3_value' => '30+', 'stat_3_label' => 'программ обучения',
            'stat_4_value' => '95%', 'stat_4_label' => 'трудоустройство',
            'sv_meals' => '', 'sv_grants' => '', 'sv_hostel' => '',
        ];
        foreach ($opts as $k => $v) {
            if (get_option('options_' . $k, null) === null) {
                update_option('options_' . $k, $v);
            }
        }

        $programs = [
            [
                'title' => 'Сварщик', 'icon' => 'flame', 'dir' => 'Сварочное производство', 'type' => 'Профессиональная подготовка', 'form' => ['Очная'],
                'duration' => 'от 1,5 месяца', 'code' => '19756', 'excerpt' => 'Подготовка сварщиков ручной дуговой сварки плавящимся покрытым электродом.',
                'content' => 'Сварщик соединяет металлические конструкции на строительных площадках, в машиностроении, ЖКХ и на производстве. Программа включает теорию сварочных процессов и отработку навыков в учебной мастерской.',
                'doc' => 'Свидетельство о профессии рабочего',
                'curriculum' => "Материаловедение | 16 | 16 | 0\nОсновы электротехники | 8 | 8 | 0\nТехнология ручной дуговой сварки | 40 | 24 | 16\nОхрана труда и пожарная безопасность | 8 | 8 | 0\nПроизводственное обучение | 160 | 0 | 160\nКвалификационный экзамен | 8 | 4 | 4",
            ],
            [
                'title' => 'Машинист экскаватора', 'icon' => 'excavator', 'dir' => 'Строительная и дорожная техника', 'type' => 'Профессиональная подготовка', 'form' => ['Очная'],
                'duration' => 'от 1 месяца', 'code' => '14390', 'excerpt' => 'Подготовка машинистов одноковшовых экскаваторов для строительства и дорожных работ.',
                'content' => 'Машинист экскаватора выполняет земляные работы на строительных и дорожных объектах. В программе — устройство машины, правила безопасной эксплуатации и практическое вождение.',
                'doc' => 'Свидетельство о профессии рабочего',
                'curriculum' => "Устройство экскаватора | 40 | 30 | 10\nТехническое обслуживание и ремонт | 24 | 12 | 12\nОхрана труда | 8 | 8 | 0\nПрактическое вождение | 72 | 0 | 72\nКвалификационный экзамен | 8 | 4 | 4",
            ],
            [
                'title' => 'Электромонтер', 'icon' => 'bolt', 'dir' => 'Электротехника', 'type' => 'Профессиональная подготовка', 'form' => ['Очная', 'Дистанционная'],
                'duration' => 'от 1 месяца', 'code' => '19861', 'excerpt' => 'Электромонтер по ремонту и обслуживанию электрооборудования.',
                'content' => 'Электромонтер обслуживает и ремонтирует электрооборудование зданий и предприятий. Обучение включает основы электротехники, электробезопасность и практику на учебных стендах.',
                'doc' => 'Свидетельство о профессии рабочего',
                'curriculum' => "Основы электротехники | 24 | 20 | 4\nЭлектрооборудование и электроснабжение | 32 | 20 | 12\nЭлектробезопасность | 16 | 12 | 4\nПроизводственное обучение | 80 | 0 | 80\nКвалификационный экзамен | 8 | 4 | 4",
            ],
            [
                'title' => 'Слесарь-сантехник', 'icon' => 'wrench', 'dir' => 'Инженерные системы', 'type' => 'Профессиональная подготовка', 'form' => ['Очная'],
                'duration' => 'от 1 месяца', 'code' => '18560', 'excerpt' => 'Монтаж, обслуживание и ремонт систем водоснабжения, водоотведения и отопления.',
                'content' => 'Слесарь-сантехник монтирует и обслуживает инженерные системы зданий. Программа сочетает изучение материалов и оборудования с практикой в мастерской.',
                'doc' => 'Свидетельство о профессии рабочего',
                'curriculum' => "Материалы и оборудование | 16 | 12 | 4\nМонтаж систем водоснабжения и отопления | 32 | 16 | 16\nОхрана труда | 8 | 8 | 0\nПроизводственное обучение | 80 | 0 | 80\nКвалификационный экзамен | 8 | 4 | 4",
            ],
        ];
        foreach ($programs as $i => $p) {
            if ($this->exists($p['title'], 'edu_program')) {
                continue;
            }
            $id = wp_insert_post([
                'post_type' => 'edu_program', 'post_status' => 'publish', 'post_title' => $p['title'],
                'post_excerpt' => $p['excerpt'], 'post_content' => $p['content'], 'menu_order' => $i,
            ]);
            wp_set_object_terms($id, [$t['program_direction'][$p['dir']]], 'program_direction');
            wp_set_object_terms($id, [$t['program_type'][$p['type']]], 'program_type');
            wp_set_object_terms($id, array_map(fn($f) => $t['program_form'][$f], $p['form']), 'program_form');
            $meta = [
                'popular' => 1, 'icon' => $p['icon'], 'duration' => $p['duration'], 'edu_code' => $p['code'],
                'edu_level' => 'Профессиональное обучение', 'language' => 'русский', 'document_issued' => $p['doc'],
                'curriculum' => $p['curriculum'],
                'audience' => 'Лица, желающие освоить профессию; работники предприятий, направленные работодателем.',
                'requirements' => 'Возраст от 18 лет. Документ, удостоверяющий личность. Медицинская справка (если требуется для профессии).',
                'attestation' => 'Квалификационный экзамен: проверка теоретических знаний и практическая квалификационная работа.',
                'seo_city' => 'обучение в Твери',
            ];
            foreach ($meta as $k => $v) {
                update_post_meta($id, $k, $v);
            }
            WP_CLI::log('Программа: ' . $p['title']);
        }

        $news = [
            ['Новый набор на обучение по профессии «Электромонтер»', 'Открыт набор в группу по программе профессиональной подготовки электромонтеров. Уточнить дату начала занятий и записаться можно по телефону или через форму на сайте.', '-3 days'],
            ['Обновление учебного оборудования в мастерских', 'В учебных мастерских обновлено оборудование для практических занятий. Слушатели отрабатывают навыки в условиях, приближенных к производственным.', '-20 days'],
            ['Как выбрать рабочую профессию: консультация специалиста', 'Специалисты учебного центра помогут подобрать программу с учетом опыта, целей и требований работодателя. Консультация бесплатная.', '-40 days'],
        ];
        foreach ($news as [$title, $content, $when]) {
            if ($this->exists($title, 'post')) {
                continue;
            }
            wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content, 'post_date' => wp_date('Y-m-d H:i:s', strtotime($when))]);
        }
        $uncat = get_term_by('slug', 'uncategorized', 'category');
        if ($uncat) {
            wp_update_term($uncat->term_id, 'category', ['name' => 'Новости', 'slug' => 'novosti']);
        }
        $hello = get_page_by_path('hello-world', OBJECT, 'post');
        if ($hello) {
            wp_delete_post($hello->ID, true);
        }
        $sample = get_page_by_path('sample-page');
        if ($sample) {
            wp_delete_post($sample->ID, true);
        }
    }

    private function seed_menus(array $ids, array $t): void
    {
        foreach (['primary' => 'Основное меню', 'footer' => 'Меню в подвале'] as $loc => $name) {
            $menu = wp_get_nav_menu_object($name);
            if ($menu) {
                wp_delete_nav_menu($menu->term_id);
            }
            $menu_id = wp_create_nav_menu($name);
            $add = function ($title, $url, $parent = 0) use ($menu_id) {
                return wp_update_nav_menu_item($menu_id, 0, ['menu-item-title' => $title, 'menu-item-url' => $url, 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-parent-id' => $parent]);
            };
            $add('Главная', home_url('/'));
            $edu = $add('Обучение', home_url('/programs/'));
            if ($loc === 'primary') {
                $add('Все программы', home_url('/programs/'), $edu);
                foreach (($t['program_type'] ?? []) as $name_t => $tid) {
                    $term = get_term($tid);
                    $add($name_t, home_url('/programs/?type=' . $term->slug), $edu);
                }
                $add('Преподаватели', home_url('/teachers/'), $edu);
            }
            $sv = $add('Сведения об образовательной организации', home_url('/sveden/'));
            if ($loc === 'primary' && function_exists('depo_sveden_sections')) {
                foreach (depo_sveden_sections() as $slug => $title) {
                    $add($title, depo_sveden_url($slug), $sv);
                }
            }
            $add('Документы', home_url('/documents/'));
            $about = $add('О нас', get_permalink($ids['about']));
            if ($loc === 'primary') {
                $add('Новости', get_permalink($ids['news']), $about);
                $add('Отзывы', home_url('/reviews/'), $about);
            }
            if ($loc === 'footer') {
                $add('Новости', get_permalink($ids['news']));
                $add('Отзывы', home_url('/reviews/'));
            }
            $add('Контакты', get_permalink($ids['contacts']));
            $locations = get_theme_mod('nav_menu_locations', []);
            $locations[$loc] = $menu_id;
            set_theme_mod('nav_menu_locations', $locations);
        }
    }

    private function about_text(): string
    {
        return "<!-- wp:paragraph -->\n<p>Учебный центр «ДЕПО-ТВЕРЬ.РФ» (ИП Бакланов Александр Геннадьевич) проводит профессиональное обучение, переподготовку и повышение квалификации по рабочим профессиям в Твери.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Текст раздела заполняется заказчиком: история центра, учебная база, партнеры и работодатели, условия обучения.</p>\n<!-- /wp:paragraph -->";
    }

    private function privacy_text(): string
    {
        $parts = [
            '<h2>1. Общие положения</h2><p>Настоящая политика определяет порядок обработки и меры по обеспечению безопасности персональных данных, которые обрабатывает оператор — индивидуальный предприниматель Бакланов Александр Геннадьевич (ИНН 691503988752, ОГРНИП 326690000024354, адрес: г. Тверь, улица Левитана, дом 52, нежилое помещение XI), в соответствии с Федеральным законом от 27.07.2006 № 152-ФЗ «О персональных данных».</p>',
            '<h2>2. Цели обработки</h2><p>Обработка заявок на обучение и консультации, обратная связь с пользователями сайта, заключение и исполнение договоров об оказании образовательных услуг, публикация отзывов с согласия их авторов.</p>',
            '<h2>3. Состав персональных данных</h2><p>Имя, номер телефона, адрес электронной почты, сведения об интересующей программе, текст комментария или отзыва, а также технические данные (IP-адрес, сведения о браузере, cookie) — при использовании сервисов веб-аналитики.</p>',
            '<h2>4. Правовые основания</h2><p>Согласие субъекта персональных данных, договор с субъектом персональных данных, требования законодательства об образовании.</p>',
            '<h2>5. Порядок и сроки обработки</h2><p>Персональные данные обрабатываются с использованием средств автоматизации и без них, хранятся на территории Российской Федерации и уничтожаются по достижении целей обработки или при отзыве согласия, если иное не предусмотрено законом.</p>',
            '<h2>6. Права субъекта</h2><p>Субъект вправе получать сведения об обработке своих данных, требовать их уточнения, блокирования или уничтожения, отозвать согласие, направив обращение на адрес электронной почты avtoprodir@mail.ru или по адресу оператора.</p>',
            '<h2>7. Меры защиты</h2><p>Оператор принимает правовые, организационные и технические меры для защиты персональных данных от неправомерного доступа, изменения, распространения и уничтожения.</p>',
            '<p><em>Текст является шаблоном и должен быть проверен юристом заказчика перед публикацией, в том числе с учетом подачи уведомления в Роскомнадзор.</em></p>',
        ];
        return implode("\n", $parts);
    }

    private function consent_text(): string
    {
        return '<p>Я, отправляя форму на сайте депо-тверь.рф, свободно, своей волей и в своем интересе даю согласие индивидуальному предпринимателю Бакланову Александру Геннадьевичу (ИНН 691503988752, ОГРНИП 326690000024354, адрес: г. Тверь, улица Левитана, дом 52, нежилое помещение XI) на обработку моих персональных данных: имени, номера телефона, адреса электронной почты, сведений об интересующей программе обучения и текста сообщения.</p>'
            . '<p>Цель обработки: рассмотрение заявки, консультирование по вопросам обучения, связь со мной, заключение договора об оказании образовательных услуг.</p>'
            . '<p>Действия с данными: сбор, запись, систематизация, накопление, хранение, уточнение, использование, удаление, уничтожение — с использованием средств автоматизации и без них.</p>'
            . '<p>Согласие действует до достижения целей обработки или до его отзыва. Отозвать согласие можно, направив письмо на avtoprodir@mail.ru.</p>'
            . '<p><em>Текст является шаблоном и должен быть проверен юристом заказчика перед публикацией.</em></p>';
    }
}

WP_CLI::add_command('depo', 'Depo_Seed_Command');
