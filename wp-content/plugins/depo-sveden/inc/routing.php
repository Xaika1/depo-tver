<?php
if (!defined('ABSPATH')) {
    exit;
}

function depo_sveden_rewrite(): void
{
    add_rewrite_rule('^sveden/?$', 'index.php?depo_sveden=1', 'top');
    add_rewrite_rule('^sveden/([a-z_]+)/?$', 'index.php?depo_sveden=1&sveden_section=$matches[1]', 'top');
}
add_action('init', 'depo_sveden_rewrite');

add_filter('query_vars', function ($vars) {
    $vars[] = 'depo_sveden';
    $vars[] = 'sveden_section';
    return $vars;
});

function depo_is_sveden(): bool
{
    return (bool) get_query_var('depo_sveden');
}

function depo_sveden_current(): string
{
    return (string) get_query_var('sveden_section');
}

function depo_sveden_title(): string
{
    $section = depo_sveden_current();
    return $section ? (depo_sveden_sections()[$section] ?? '') : 'Сведения об образовательной организации';
}

add_action('parse_query', function (WP_Query $q) {
    if (!$q->is_main_query() || !$q->get('depo_sveden')) {
        return;
    }
    $q->is_home = false;
    $q->is_page = false;
    $q->is_singular = false;
    $q->is_archive = false;
    $section = (string) $q->get('sveden_section');
    if ($section && !isset(depo_sveden_sections()[$section])) {
        $q->set_404();
    }
});

add_filter('posts_pre_query', function ($posts, WP_Query $q) {
    if ($q->is_main_query() && $q->get('depo_sveden')) {
        $q->found_posts = 0;
        $q->max_num_pages = 0;
        return [];
    }
    return $posts;
}, 10, 2);

add_filter('pre_handle_404', function ($handled, $wp_query) {
    if ($wp_query->get('depo_sveden')) {
        if ($wp_query->is_404()) {
            status_header(404);
            nocache_headers();
        } else {
            status_header(200);
        }
        return true;
    }
    return $handled;
}, 10, 2);

add_filter('template_include', function ($template) {
    if (!depo_is_sveden() || is_404()) {
        return $template;
    }
    return locate_template('sveden.php') ?: DEPO_SVEDEN_DIR . 'templates/sveden.php';
}, 99);

add_filter('document_title_parts', function ($parts) {
    if (depo_is_sveden() && !is_404()) {
        $parts['title'] = depo_sveden_title();
    }
    return $parts;
});

add_filter('body_class', function ($classes) {
    if (depo_is_sveden()) {
        $classes[] = 'is-sveden';
    }
    return $classes;
});

add_action('wp_sitemaps_init', function ($server) {
    if (!class_exists('WP_Sitemaps_Provider')) {
        return;
    }
    $provider = new class extends WP_Sitemaps_Provider {
        public function __construct()
        {
            $this->name = 'sveden';
            $this->object_type = 'sveden';
        }

        public function get_url_list($page_num, $object_subtype = '')
        {
            $urls = [['loc' => depo_sveden_url()]];
            foreach (array_keys(depo_sveden_sections()) as $slug) {
                $urls[] = ['loc' => depo_sveden_url($slug)];
            }
            return $urls;
        }

        public function get_max_num_pages($object_subtype = '')
        {
            return 1;
        }
    };
    $server->registry->add_provider('sveden', $provider);
});
