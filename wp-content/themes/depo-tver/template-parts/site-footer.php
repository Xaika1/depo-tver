<?php
if (!defined('ABSPATH')) {
    exit;
}
$phone = depo_opt('phone', '+7 (915) 733-35-34');
$email = depo_opt('email', 'avtoprodir@mail.ru');
$hours = depo_opt('work_hours');
$map = depo_opt('map_embed');
$map_link = depo_opt('map_link', 'https://yandex.ru/maps/?text=' . rawurlencode('Тверь, улица Левитана, 52'));
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col footer-col--brand">
            <a class="brand brand--footer" href="<?php echo esc_url(home_url('/')); ?>">
                <?php echo depo_logo('site-logo', false); ?>
                <span class="brand__name">
                    <strong><?php echo esc_html(depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ')); ?></strong>
                    <span>Учебный центр</span>
                </span>
            </a>
            <p class="footer-about"><?php echo esc_html(depo_opt('footer_about')); ?></p>
            <?php echo depo_socials(); ?>
        </div>
        <div class="footer-col">
            <p class="footer-title">Навигация</p>
            <?php
            wp_nav_menu([
                'theme_location' => 'footer',
                'container' => false,
                'menu_class' => 'footer-menu',
                'depth' => 1,
                'fallback_cb' => 'depo_menu_fallback',
            ]);
            ?>
        </div>
        <div class="footer-col">
            <p class="footer-title">Контакты</p>
            <ul class="contact-list">
                <li><?php echo depo_icon('pin'); ?><span><?php echo esc_html(depo_opt('address')); ?></span></li>
                <li><?php echo depo_icon('phone'); ?><a href="<?php echo esc_attr(depo_phone_href($phone)); ?>"><?php echo esc_html($phone); ?></a></li>
                <li><?php echo depo_icon('mail'); ?><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></li>
                <?php if ($hours) : ?>
                    <li><?php echo depo_icon('clock'); ?><span><?php echo nl2br(esc_html($hours)); ?></span></li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="footer-col footer-col--map">
            <div class="map-box" <?php echo $map ? 'data-map-src="' . esc_url($map) . '"' : ''; ?>>
                <a class="map-box__link" href="<?php echo esc_url($map_link); ?>" target="_blank" rel="noopener">
                    <?php echo depo_icon('pin'); ?>
                    <span><?php echo esc_html(depo_opt('address_short')); ?></span>
                    <small>Открыть на Яндекс Картах</small>
                </a>
            </div>
        </div>
    </div>
    <div class="footer-requisites container">
        <span><?php echo esc_html(depo_opt('ip_short_name', 'ИП Бакланов Александр Геннадьевич')); ?></span>
        <span>ИНН <?php echo esc_html(depo_opt('inn')); ?></span>
        <span>ОГРНИП <?php echo esc_html(depo_opt('ogrnip')); ?></span>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom__inner">
            <span>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ')); ?>. Все права защищены.</span>
            <nav aria-label="Правовая информация" class="legal-links">
                <a href="<?php echo esc_url(depo_legal_link('privacy')); ?>">Политика обработки персональных данных</a>
                <a href="<?php echo esc_url(depo_legal_link('consent')); ?>">Согласие на обработку персональных данных</a>
                <a href="<?php echo esc_url(home_url('/sveden/')); ?>">Сведения об образовательной организации</a>
            </nav>
        </div>
    </div>
</footer>
