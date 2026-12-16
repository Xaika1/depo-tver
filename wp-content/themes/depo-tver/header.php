<?php
if (!defined('ABSPATH')) {
    exit;
}
$phone = depo_opt('phone', '+7 (915) 733-35-34');
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#content">Перейти к содержимому</a>
<?php
if (function_exists('elementor_theme_do_location') && elementor_theme_do_location('header')) {
    return;
}
if (function_exists('depo_is_demo') && depo_is_demo()) {
    echo '<div class="demo-bar" role="note">Сайт в разработке: программы, показатели и новости — демонстрационные и будут заменены подтвержденными данными.</div>';
}
?>
<header class="site-header" data-header>
    <div class="container header-top">
        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ')); ?> — на главную">
            <?php echo depo_logo(); ?>
            <span class="brand__tagline">
                <?php foreach (preg_split('/\r\n|\r|\n/', (string) depo_opt('brand_tagline', "Профессиональное обучение\nРабочие профессии\nПовышение квалификации")) as $line) : ?>
                    <span><?php echo esc_html($line); ?></span>
                <?php endforeach; ?>
            </span>
        </a>
        <div class="header-contacts">
            <div class="header-contact header-contact--address">
                <?php echo depo_icon('pin'); ?>
                <span><?php echo esc_html(depo_opt('address_short', 'г. Тверь, ул. Левитана, 52')); ?></span>
            </div>
            <div class="header-contact header-contact--phone">
                <?php echo depo_icon('phone'); ?>
                <span>
                    <a class="header-phone" href="<?php echo esc_attr(depo_phone_href($phone)); ?>"><?php echo esc_html($phone); ?></a>
                    <button type="button" class="link-btn" data-modal-open="callback">Заказать звонок</button>
                </span>
            </div>
        </div>
        <div class="header-actions">
            <button type="button" class="icon-btn" data-search-open aria-label="Поиск по сайту"><?php echo depo_icon('search'); ?></button>
            <button type="button" class="icon-btn icon-btn--a11y" data-a11y-toggle aria-controls="a11y-panel" aria-expanded="false" aria-label="Версия для слабовидящих"><?php echo depo_icon('eye'); ?><span class="icon-btn__text">Для слабовидящих</span></button>
            <?php if (function_exists('depo_cab_header_link')) {
                echo depo_cab_header_link();
            } ?>
            <a class="icon-btn icon-btn--phone" href="<?php echo esc_attr(depo_phone_href($phone)); ?>" aria-label="Позвонить <?php echo esc_attr($phone); ?>"><?php echo depo_icon('phone'); ?></a>
            <button type="button" class="icon-btn icon-btn--burger" data-nav-toggle aria-controls="site-nav" aria-expanded="false" aria-label="Меню"><?php echo depo_icon('menu', 'i-open') . depo_icon('close', 'i-close'); ?></button>
        </div>
    </div>
    <nav class="site-nav" id="site-nav" aria-label="Основное меню">
        <div class="container">
            <?php
            wp_nav_menu([
                'theme_location' => 'primary',
                'container' => false,
                'menu_class' => 'nav-menu',
                'depth' => 2,
                'walker' => new Depo_Menu_Walker(),
                'fallback_cb' => 'depo_menu_fallback',
            ]);
            ?>
            <div class="site-nav__mobile-extra">
                <a class="btn btn--accent btn--block" href="<?php echo esc_attr(depo_phone_href($phone)); ?>"><?php echo depo_icon('phone') . esc_html($phone); ?></a>
                <button type="button" class="btn btn--outline btn--block" data-modal-open="callback">Заказать звонок</button>
                <?php if (function_exists('depo_cab_header_link')) {
                    echo depo_cab_header_link('btn btn--ghost btn--block');
                } ?>
                <p class="site-nav__address"><?php echo depo_icon('pin') . esc_html(depo_opt('address_short')); ?></p>
            </div>
        </div>
    </nav>
</header>
