<?php
if (!defined('ABSPATH')) {
    exit;
}

add_shortcode('depo_form', function ($atts) {
    $atts = shortcode_atts(['type' => 'consult', 'program' => 0], $atts);
    if ($atts['program'] === 'current') {
        $atts['program'] = get_the_ID();
    }
    return depo_render_form(sanitize_key($atts['type']), ['program' => (int) $atts['program']]);
});

add_shortcode('depo_option', function ($atts) {
    $atts = shortcode_atts(['key' => '', 'link' => ''], $atts);
    $value = depo_opt(sanitize_key($atts['key']));
    if (is_scalar($value) && $atts['link'] === 'tel') {
        return '<a href="' . esc_attr(depo_phone_href((string) $value)) . '">' . esc_html((string) $value) . '</a>';
    }
    if (is_scalar($value) && $atts['link'] === 'mailto') {
        return '<a href="mailto:' . esc_attr((string) $value) . '">' . esc_html((string) $value) . '</a>';
    }
    return is_scalar($value) ? nl2br(esc_html((string) $value)) : '';
});

function depo_render_part(string $slug, array $args = []): string
{
    ob_start();
    if (locate_template('template-parts/' . $slug . '.php')) {
        get_template_part('template-parts/' . $slug, null, $args);
    }
    return (string) ob_get_clean();
}

add_shortcode('depo_programs', function ($atts) {
    $atts = shortcode_atts(['count' => 8, 'popular' => '0', 'direction' => ''], $atts);
    $args = ['post_type' => 'edu_program', 'posts_per_page' => (int) $atts['count'], 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']];
    if ($atts['popular'] === '1') {
        $args['meta_query'] = [['key' => 'popular', 'value' => '1']];
    }
    if ($atts['direction']) {
        $args['tax_query'] = [['taxonomy' => 'program_direction', 'field' => 'slug', 'terms' => sanitize_title($atts['direction'])]];
    }
    $q = new WP_Query($args);
    $out = '<div class="cards-grid cards-grid--4">';
    while ($q->have_posts()) {
        $q->the_post();
        $part = depo_render_part('card-program');
        $out .= $part ?: '<a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a>';
    }
    wp_reset_postdata();
    return $out . '</div>';
});

add_shortcode('depo_reviews', fn() => depo_render_part('home/reviews', ['standalone' => true]));
add_shortcode('depo_news', fn() => depo_render_part('home/news', ['standalone' => true]));
add_shortcode('depo_steps', fn() => depo_render_part('home/steps'));
add_shortcode('depo_advantages', fn() => depo_render_part('home/advantages'));
add_shortcode('depo_documents_block', fn() => depo_render_part('home/documents'));
add_shortcode('depo_contacts', fn() => depo_render_part('contacts'));
