<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets']);
    add_theme_support('responsive-embeds');
    register_nav_menus([
        'primary' => 'Основное меню',
        'footer' => 'Меню в подвале',
        'legal' => 'Правовые документы',
    ]);
    add_image_size('depo-card', 640, 400, true);
    add_image_size('depo-hero', 1400, 1000, true);
    add_image_size('depo-square', 240, 240, true);
}, 20);

add_action('elementor/theme/register_locations', function ($manager) {
    $manager->register_all_core_location();
});

add_action('wp_enqueue_scripts', function () {
    wp_dequeue_style('hello-elementor');
    wp_dequeue_style('hello-elementor-theme-style');
    wp_dequeue_style('hello-elementor-header-footer');
    wp_dequeue_style('wp-block-library-theme');
    wp_enqueue_style('depo-main', DEPO_THEME_URI . '/assets/css/main.css', [], filemtime(DEPO_THEME_DIR . '/assets/css/main.css'));
    wp_enqueue_script('depo-main', DEPO_THEME_URI . '/assets/js/main.js', [], filemtime(DEPO_THEME_DIR . '/assets/js/main.js'), ['in_footer' => true, 'strategy' => 'defer']);
    wp_localize_script('depo-main', 'DEPO', [
        'ajax' => admin_url('admin-ajax.php'),
    ]);
    if (!is_singular() || !comments_open()) {
        wp_dequeue_script('comment-reply');
    }
}, 20);

add_action('wp_head', function () {
    $fonts = DEPO_THEME_URI . '/assets/fonts/';
    printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url($fonts . 'inter-cyrillic.woff2'));
    $img = DEPO_THEME_URI . '/assets/img/';
    if (!has_site_icon()) {
        printf('<link rel="icon" href="%s" sizes="any">' . "\n", esc_url($img . 'favicon.ico'));
        printf('<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url($img . 'favicon.svg'));
        printf('<link rel="apple-touch-icon" href="%s">' . "\n", esc_url($img . 'favicon-180.png'));
    }
    echo '<meta name="theme-color" content="#092B63">' . "\n";
    $style = '@font-face{font-family:"Inter";font-style:normal;font-weight:100 900;font-display:swap;src:url(' . $fonts . 'inter-cyrillic.woff2) format("woff2");unicode-range:U+0301,U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116}'
        . '@font-face{font-family:"Inter";font-style:normal;font-weight:100 900;font-display:swap;src:url(' . $fonts . 'inter-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}';
    echo '<style id="depo-fonts">' . $style . '</style>' . "\n";
    echo '<script>try{var a=JSON.parse(localStorage.getItem("depoA11y")||"null");if(a&&a.on){document.documentElement.classList.add("a11y","a11y-fs-"+a.fs,"a11y-c-"+a.c,"a11y-lh-"+a.lh);if(a.img===0)document.documentElement.classList.add("a11y-noimg")}}catch(e){}</script>' . "\n";
}, 1);

remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');

add_filter('wp_lazy_loading_enabled', '__return_true');

add_filter('upload_mimes', function ($mimes) {
    $mimes['webp'] = 'image/webp';
    $mimes['avif'] = 'image/avif';
    return $mimes;
});

add_filter('image_editor_output_format', function ($formats) {
    $formats['image/jpeg'] = 'image/webp';
    $formats['image/png'] = 'image/webp';
    return $formats;
});

add_filter('nav_menu_css_class', function ($classes, $item) {
    if (in_array('current-menu-item', $classes, true) || in_array('current-menu-ancestor', $classes, true) || in_array('current-menu-parent', $classes, true)) {
        $classes[] = 'is-active';
    }
    $url = trailingslashit((string) $item->url);
    if ($url === home_url('/programs/') && (is_post_type_archive('edu_program') || is_singular('edu_program') || is_tax(['program_direction', 'program_type', 'program_form']))) {
        $classes[] = 'is-active';
    }
    if ($url === home_url('/sveden/') && function_exists('depo_is_sveden') && depo_is_sveden()) {
        $classes[] = 'is-active';
    }
    if ($url === home_url('/documents/') && (is_post_type_archive('edu_document') || is_singular('edu_document') || is_tax('doc_category'))) {
        $classes[] = 'is-active';
    }
    return array_unique($classes);
}, 10, 2);

add_filter('excerpt_length', fn() => 22);
add_filter('excerpt_more', fn() => '…');

add_action('wp_footer', function () {
    $id = preg_replace('/\D/', '', (string) depo_opt('metrika_id'));
    if (!$id) {
        return;
    }
    ?>
    <script>
    (function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();
    for(var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r){return;}}
    k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
    (window,document,"script","https://mc.yandex.ru/metrika/tag.js","ym");
    ym(<?php echo (int) $id; ?>,"init",{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:false});
    document.addEventListener("depo:lead",function(e){ym(<?php echo (int) $id; ?>,"reachGoal","lead_"+(e.detail||"form"))});
    </script>
    <noscript><div><img src="https://mc.yandex.ru/watch/<?php echo (int) $id; ?>" style="position:absolute;left:-9999px" alt=""></div></noscript>
    <?php
}, 99);
