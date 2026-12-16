<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$section = depo_cab_current();
$auth = depo_cab_sections()[$section]['auth'] ?? true;
?>
<main id="content" class="cab-page" style="max-width:1240px;margin:0 auto;padding:24px 16px">
    <h1><?php echo esc_html(depo_cab_title()); ?></h1>
    <?php if ($auth) : ?>
        <div class="cab-layout">
            <aside class="cab-aside"><?php echo depo_cab_nav($section); ?></aside>
            <div class="cab-content"><?php echo depo_cab_notice() . depo_cab_render(); ?></div>
        </div>
    <?php else : ?>
        <?php echo depo_cab_render(); ?>
    <?php endif; ?>
</main>
<?php
get_footer();
