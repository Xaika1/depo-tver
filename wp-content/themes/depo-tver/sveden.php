<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$section = depo_sveden_current();
?>
<main id="content" class="site-main">
    <?php depo_page_hero(depo_sveden_title()); ?>
    <section class="section section--tight">
        <div class="container sveden-layout">
            <aside class="sveden-aside">
                <button type="button" class="btn btn--outline btn--block sveden-aside__toggle" data-collapse-toggle aria-expanded="false" aria-controls="sveden-menu">Подразделы<?php echo depo_icon('chevron-down'); ?></button>
                <div id="sveden-menu" class="sveden-aside__menu card"><?php echo depo_sveden_menu($section); ?></div>
            </aside>
            <article class="sveden-content card">
                <?php echo $section ? depo_sveden_render($section) : depo_sveden_index(); ?>
            </article>
        </div>
    </section>
</main>
<?php
get_footer();
