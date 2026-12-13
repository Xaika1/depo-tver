<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main id="content" class="site-main">
    <?php depo_page_hero('Поиск: ' . get_search_query()); ?>
    <section class="section section--tight">
        <div class="container container--narrow">
            <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="search-form search-form--inline card">
                <label class="sr-only" for="search-page">Поиск</label>
                <?php echo depo_icon('search'); ?>
                <input id="search-page" type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>">
                <button class="btn btn--accent" type="submit">Найти</button>
            </form>
            <?php if (have_posts()) : ?>
                <ul class="search-results">
                    <?php while (have_posts()) : the_post(); ?>
                        <li class="card search-result">
                            <span class="search-result__type"><?php echo esc_html(['post' => 'Новость', 'edu_program' => 'Программа', 'edu_document' => 'Документ', 'page' => 'Страница'][get_post_type()] ?? get_post_type_object(get_post_type())->labels->singular_name); ?></span>
                            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                            <p><?php echo esc_html(get_the_excerpt()); ?></p>
                        </li>
                    <?php endwhile; ?>
                </ul>
                <?php depo_pagination(); ?>
            <?php else : ?>
                <div class="empty-state card"><p>Ничего не найдено. Попробуйте другой запрос или <a href="<?php echo esc_url(get_post_type_archive_link('edu_program')); ?>">откройте каталог программ</a>.</p></div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php
get_footer();
