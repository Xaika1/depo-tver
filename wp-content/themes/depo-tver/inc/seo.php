<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_has_seo_plugin(): bool
{
    return defined('RANK_MATH_VERSION') || defined('WPSEO_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION');
}

function depo_meta_description(): string
{
    if (is_singular()) {
        $post = get_queried_object();
        $text = has_excerpt($post) ? get_the_excerpt($post) : wp_trim_words(wp_strip_all_tags(strip_shortcodes($post->post_content)), 28, '…');
        if (is_singular('edu_program')) {
            $text = sprintf('%s в Твери — учебный центр %s. %s', get_the_title($post), depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ'), $text);
        }
        return trim($text);
    }
    if (is_post_type_archive('edu_program')) {
        return 'Обучение рабочим профессиям в Твери и Тверской области: профессиональная подготовка, переподготовка и повышение квалификации. Каталог программ учебного центра ' . depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ') . '.';
    }
    if (function_exists('depo_is_sveden') && depo_is_sveden()) {
        return depo_sveden_title() . ' — ' . depo_opt('ip_full_name');
    }
    return 'Учебный центр ' . depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ') . ' в Твери: обучение востребованным рабочим профессиям, профессиональная подготовка, переподготовка и повышение квалификации.';
}

add_filter('document_title_parts', function ($parts) {
    if (is_singular('edu_program') && ($seo = depo_meta('seo_city', get_queried_object_id()))) {
        $parts['title'] = get_the_title(get_queried_object_id()) . ' — ' . $seo;
    }
    if (is_post_type_archive('edu_program')) {
        $parts['title'] = 'Обучение рабочим профессиям в Твери — каталог программ';
    }
    if (is_front_page()) {
        $parts['title'] = depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ') . ' — учебный центр в Твери: обучение рабочим профессиям';
        unset($parts['tagline'], $parts['site']);
    }
    return $parts;
}, 20);

add_filter('document_title_separator', fn() => '—');

add_action('wp_head', function () {
    if ($v = depo_opt('yandex_verification')) {
        echo '<meta name="yandex-verification" content="' . esc_attr($v) . '">' . "\n";
    }
    if (depo_has_seo_plugin()) {
        return;
    }
    $desc = depo_meta_description();
    echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
    $url = is_singular() ? get_permalink() : home_url(add_query_arg([], $GLOBALS['wp']->request ? '/' . $GLOBALS['wp']->request . '/' : '/'));
    $image = DEPO_THEME_URI . '/assets/img/logo-400.png';
    if (is_singular() && has_post_thumbnail()) {
        $image = (string) get_the_post_thumbnail_url(null, 'large');
    }
    $og = [
        'og:locale' => 'ru_RU',
        'og:type' => is_singular('post') ? 'article' : 'website',
        'og:site_name' => depo_opt('brand_name', get_bloginfo('name')),
        'og:title' => wp_get_document_title(),
        'og:description' => $desc,
        'og:url' => $url,
        'og:image' => $image,
    ];
    foreach ($og as $k => $v) {
        echo '<meta property="' . esc_attr($k) . '" content="' . esc_attr($v) . '">' . "\n";
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    if (is_search() || is_404()) {
        echo '<meta name="robots" content="noindex, follow">' . "\n";
    }
    if ((is_post_type_archive('edu_program') || is_tax()) && !empty($_GET)) {
        echo '<link rel="canonical" href="' . esc_url(is_tax() ? get_term_link(get_queried_object()) : get_post_type_archive_link('edu_program')) . '">' . "\n";
    }
}, 2);

add_action('wp_head', function () {
    $org = [
        '@context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ'),
        'legalName' => depo_opt('ip_full_name'),
        'url' => home_url('/'),
        'logo' => DEPO_THEME_URI . '/assets/img/logo-400.png',
        'telephone' => depo_opt('phone'),
        'email' => depo_opt('email'),
        'taxID' => depo_opt('inn'),
        'address' => [
            '@type' => 'PostalAddress',
            'addressCountry' => 'RU',
            'addressRegion' => 'Тверская область',
            'addressLocality' => 'Тверь',
            'streetAddress' => 'улица Левитана, дом 52, нежилое помещение XI',
        ],
    ];
    $same = array_values(array_filter([depo_opt('social_vk'), depo_opt('social_telegram'), depo_opt('social_youtube')]));
    if ($same) {
        $org['sameAs'] = $same;
    }
    $graph = [$org];
    if (is_singular('edu_program')) {
        $id = get_queried_object_id();
        $course = [
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => get_the_title($id),
            'description' => wp_strip_all_tags(get_the_excerpt($id)),
            'provider' => ['@type' => 'EducationalOrganization', 'name' => $org['name'], 'url' => $org['url']],
            'inLanguage' => 'ru',
        ];
        $price = depo_meta('price', $id);
        if ($price !== '' && $price !== null) {
            $course['offers'] = ['@type' => 'Offer', 'price' => (string) $price, 'priceCurrency' => 'RUB', 'category' => 'Paid'];
        }
        $graph[] = $course;
    }
    foreach ($graph as $item) {
        echo '<script type="application/ld+json">' . wp_json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    }
}, 30);

add_filter('wp_sitemaps_post_types', function ($types) {
    unset($types['depo_lead'], $types['review']);
    return $types;
});

add_filter('wp_robots', function ($robots) {
    if (depo_is_demo_site()) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
    }
    return $robots;
});

function depo_is_demo_site(): bool
{
    return function_exists('depo_is_demo') && depo_is_demo();
}
