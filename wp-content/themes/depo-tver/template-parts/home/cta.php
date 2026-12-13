<?php
if (!defined('ABSPATH')) {
    exit;
}
$image = (int) depo_opt('cta_image', 0);
?>
<section class="section section--cta">
    <div class="container">
        <div class="cta">
            <div class="cta__content">
                <p class="eyebrow eyebrow--light">Остались вопросы?</p>
                <h2 class="cta__title">Поможем подобрать программу обучения</h2>
                <p class="cta__lead">Оставьте заявку, и наш специалист свяжется с вами для консультации.</p>
            </div>
            <div class="cta__action">
                <?php echo depo_modal_button('consult', 'Оставить заявку', 'btn btn--accent btn--lg', 'arrow-right'); ?>
            </div>
            <div class="cta__media" aria-hidden="true">
                <?php if ($image) : ?>
                    <?php echo wp_get_attachment_image($image, 'depo-card', false, ['alt' => '', 'loading' => 'lazy']); ?>
                <?php else : ?>
                    <?php echo depo_icon('hardhat', 'cta__icon'); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
