<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$elementor = false;
if (did_action('elementor/loaded') && get_queried_object_id()) {
    $doc = \Elementor\Plugin::$instance->documents->get(get_queried_object_id());
    $elementor = $doc && $doc->is_built_with_elementor();
}
?>
<main id="content" class="site-main home">
    <?php
    if ($elementor) {
        while (have_posts()) {
            the_post();
            the_content();
        }
    } else {
        foreach (['hero', 'programs', 'advantages', 'about', 'steps', 'documents', 'feedback', 'cta'] as $part) {
            get_template_part('template-parts/home/' . $part);
        }
    }
    ?>
</main>
<?php
get_footer();
