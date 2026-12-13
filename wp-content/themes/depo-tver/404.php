<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main id="content" class="site-main">
    <section class="section notfound">
        <div class="container notfound__inner">
            <p class="notfound__code" aria-hidden="true">404</p>
            <h1 class="page-title">Страница не найдена</h1>
            <p class="page-lead">Возможно, страница была перемещена или адрес введен с ошибкой.</p>
            <div class="hero__actions">
                <a class="btn btn--accent" href="<?php echo esc_url(home_url('/')); ?>">На главную</a>
                <a class="btn btn--outline" href="<?php echo esc_url(get_post_type_archive_link('edu_program') ?: home_url('/programs/')); ?>">Каталог программ</a>
            </div>
        </div>
    </section>
</main>
<?php
get_footer();
