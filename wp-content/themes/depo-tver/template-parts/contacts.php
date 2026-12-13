<?php
if (!defined('ABSPATH')) {
    exit;
}
$phone = depo_opt('phone');
$email = depo_opt('email');
$hours = depo_opt('work_hours');
$map = depo_opt('map_embed');
?>
<div class="contacts-grid">
    <div class="card contacts-card">
        <ul class="contact-list contact-list--lg">
            <li><?php echo depo_icon('pin'); ?><span><strong>Адрес</strong><?php echo esc_html(depo_opt('address')); ?></span></li>
            <li><?php echo depo_icon('phone'); ?><span><strong>Телефон</strong><a href="<?php echo esc_attr(depo_phone_href($phone)); ?>"><?php echo esc_html($phone); ?></a></span></li>
            <li><?php echo depo_icon('mail'); ?><span><strong>Email</strong><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></span></li>
            <li><?php echo depo_icon('clock'); ?><span><strong>Режим работы</strong><?php echo $hours ? nl2br(esc_html($hours)) : 'Уточняйте по телефону'; ?></span></li>
        </ul>
        <div class="requisites">
            <p class="footer-title">Реквизиты</p>
            <p><?php echo esc_html(depo_opt('ip_full_name')); ?><br>ИНН <?php echo esc_html(depo_opt('inn')); ?><br>ОГРНИП <?php echo esc_html(depo_opt('ogrnip')); ?></p>
        </div>
        <?php echo depo_socials(); ?>
    </div>
    <div class="map-box map-box--lg" <?php echo $map ? 'data-map-src="' . esc_url($map) . '"' : ''; ?>>
        <a class="map-box__link" href="<?php echo esc_url(depo_opt('map_link')); ?>" target="_blank" rel="noopener">
            <?php echo depo_icon('pin'); ?>
            <span><?php echo esc_html(depo_opt('address_short')); ?></span>
            <small>Открыть на Яндекс Картах</small>
        </a>
    </div>
</div>
