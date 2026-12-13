<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$section = depo_sveden_current();
?>
<main id="content" class="sveden-page" style="max-width:1240px;margin:0 auto;padding:24px 16px;display:grid;gap:32px;grid-template-columns:minmax(0,280px) minmax(0,1fr)">
    <aside><?php echo depo_sveden_menu($section); ?></aside>
    <article>
        <h1><?php echo esc_html(depo_sveden_title()); ?></h1>
        <?php echo $section ? depo_sveden_render($section) : depo_sveden_index(); ?>
    </article>
</main>
<?php
get_footer();
