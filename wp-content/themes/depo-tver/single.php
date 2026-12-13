<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
while (have_posts()) :
    the_post();
    ?>
    <main id="content" class="site-main">
        <section class="page-hero">
            <div class="container container--narrow">
                <?php depo_breadcrumbs(); ?>
                <time class="news-card__date" datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('j F Y')); ?></time>
                <h1 class="page-title"><?php the_title(); ?></h1>
            </div>
        </section>
        <article class="section section--tight">
            <div class="container container--narrow entry-content">
                <?php if (has_post_thumbnail()) : ?>
                    <figure class="entry-cover"><?php the_post_thumbnail('large', ['loading' => 'eager']); ?></figure>
                <?php endif; ?>
                <?php the_content(); ?>
            </div>
        </article>
        <?php
        $more = new WP_Query(['post_type' => 'post', 'posts_per_page' => 3, 'post__not_in' => [get_the_ID()], 'no_found_rows' => true]);
        if ($more->have_posts()) :
            ?>
            <section class="section section--tint">
                <div class="container">
                    <?php depo_section_head('Новости', 'Другие новости'); ?>
                    <div class="cards-grid cards-grid--3">
                        <?php
                        while ($more->have_posts()) {
                            $more->the_post();
                            get_template_part('template-parts/card-news');
                        }
                        wp_reset_postdata();
                        ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>
    <?php
endwhile;
get_footer();
