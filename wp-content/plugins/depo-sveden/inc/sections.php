<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_sveden_sections(): array
{
    return apply_filters('depo_sveden_sections', [
        'common' => 'Основные сведения',
        'struct' => 'Структура и органы управления образовательной организацией',
        'document' => 'Документы',
        'education' => 'Образование',
        'managers' => 'Руководство',
        'employees' => 'Педагогический состав',
        'objects' => 'Материально-техническое обеспечение и оснащенность образовательного процесса. Доступная среда',
        'paid_edu' => 'Платные образовательные услуги',
        'budget' => 'Финансово-хозяйственная деятельность',
        'grants' => 'Стипендии и меры поддержки обучающихся',
        'inter' => 'Международное сотрудничество',
        'catering' => 'Организация питания в образовательной организации',
    ]);
}

function depo_sveden_url(string $section = ''): string
{
    return home_url('/sveden/' . ($section ? $section . '/' : ''));
}
