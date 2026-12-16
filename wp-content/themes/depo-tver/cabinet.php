<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$section = depo_cab_current();
$auth = depo_cab_sections()[$section]['auth'] ?? true;
?>
<main id="content" class="site-main">
    <?php depo_page_hero(depo_cab_title()); ?>
    <section class="section section--tight">
        <?php if ($auth) : ?>
            <div class="container cab-layout">
                <aside class="cab-aside card"><?php echo depo_cab_nav($section); ?></aside>
                <div class="cab-content"><?php echo depo_cab_notice() . depo_cab_render(); ?></div>
            </div>
        <?php else : ?>
            <div class="container"><?php echo depo_cab_render(); ?></div>
        <?php endif; ?>
    </section>
</main>
<?php
get_footer();
