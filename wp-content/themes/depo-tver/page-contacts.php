<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
while (have_posts()) :
    the_post();
    ?>
    <main id="content" class="site-main">
        <?php depo_page_hero(get_the_title(), 'Приходите, звоните или оставьте вопрос — поможем выбрать программу обучения.'); ?>
        <section class="section section--tight">
            <div class="container">
                <?php get_template_part('template-parts/contacts'); ?>
                <?php if (get_the_content()) : ?><div class="entry-content section-note"><?php the_content(); ?></div><?php endif; ?>
            </div>
        </section>
        <section class="section section--tint">
            <div class="container enroll">
                <div class="enroll__intro">
                    <p class="eyebrow">Обратная связь</p>
                    <h2 class="section-title">Задать вопрос</h2>
                    <p>Ответим по телефону или на электронную почту.</p>
                </div>
                <div class="card enroll__form"><?php echo depo_render_form('question'); ?></div>
            </div>
        </section>
    </main>
    <?php
endwhile;
get_footer();
