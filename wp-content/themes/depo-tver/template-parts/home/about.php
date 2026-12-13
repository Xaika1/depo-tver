<?php
if (!defined('ABSPATH')) {
    exit;
}
$brand = depo_opt('brand_name', 'ДЕПО-ТВЕРЬ.РФ');
$stats = [];
for ($i = 1; $i <= 4; $i++) {
    $v = depo_opt("stat_{$i}_value");
    if ($v !== '') {
        $stats[] = [$v, depo_opt("stat_{$i}_label")];
    }
}
$about_page = get_page_by_path('about');
$docs_link = get_post_type_archive_link('edu_document') ?: home_url('/documents/');
?>
<section class="section">
    <div class="container about">
        <div class="about__content">
            <p class="eyebrow">О нас</p>
            <h2 class="section-title">Учебный центр «<?php echo esc_html($brand); ?>»</h2>
            <p class="about__text"><?php echo nl2br(esc_html(depo_opt('about_text', 'Мы специализируемся на профессиональном обучении, переподготовке и повышении квалификации по рабочим профессиям. Программы разрабатываются с учетом профессиональных стандартов и потребностей современного рынка труда.'))); ?></p>
            <?php if ($stats) : ?>
                <dl class="stats">
                    <?php foreach ($stats as [$value, $label]) : ?>
                        <div class="stat"><dt class="stat__value"><?php echo esc_html($value); ?></dt><dd class="stat__label"><?php echo esc_html($label); ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
            <div class="about__actions">
                <a class="btn btn--primary" href="<?php echo esc_url($about_page ? get_permalink($about_page) : home_url('/about/')); ?>">Подробнее о нас<?php echo depo_icon('arrow-right'); ?></a>
                <a class="btn btn--outline" href="<?php echo esc_url($docs_link); ?>">Наши документы</a>
            </div>
        </div>
        <div class="about__gallery">
            <div class="about__img about__img--main"><?php echo depo_image((int) depo_opt('about_image_1', 0), 'depo-card', 'hardhat', ['alt' => 'Учебный центр ' . $brand]); ?></div>
            <div class="about__img"><?php echo depo_image((int) depo_opt('about_image_2', 0), 'depo-card', 'monitor', ['alt' => 'Учебный класс']); ?></div>
            <div class="about__img"><?php echo depo_image((int) depo_opt('about_image_3', 0), 'depo-card', 'wrench', ['alt' => 'Производственная мастерская']); ?></div>
            <div class="about__badge"><?php echo depo_icon('gear'); ?><span><?php echo esc_html(depo_opt('about_badge', 'Учебные классы и производственные мастерские')); ?></span></div>
        </div>
    </div>
</section>
