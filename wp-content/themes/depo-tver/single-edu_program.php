<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
while (have_posts()) :
    the_post();
    $id = get_the_ID();
    $icon = depo_program_icon($id);
    $type = depo_term_names($id, 'program_type');
    $form = depo_term_names($id, 'program_form');
    $duration = (string) depo_meta('duration', $id);
    $hours = (string) depo_meta('hours', $id);
    $price = depo_price($id);
    $document = (string) depo_meta('document_issued', $id);
    $curriculum = depo_table_rows(depo_meta('curriculum', $id), 4);
    $sections = [
        'audience' => ['Категория слушателей', 'users'],
        'requirements' => ['Требования к поступающим', 'clipboard'],
    ];
    ?>
    <main id="content" class="site-main">
        <section class="page-hero page-hero--program">
            <div class="container program-hero">
                <div class="program-hero__content">
                    <?php depo_breadcrumbs(); ?>
                    <?php if ($type) : ?><p class="eyebrow eyebrow--chip"><?php echo esc_html($type); ?></p><?php endif; ?>
                    <h1 class="page-title"><?php the_title(); ?></h1>
                    <?php if (has_excerpt()) : ?><p class="page-lead"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
                    <ul class="facts">
                        <?php if ($duration) : ?><li><?php echo depo_icon('clock'); ?><span><small>Срок обучения</small><?php echo esc_html($duration); ?><?php echo $hours ? ' · ' . esc_html($hours) . ' ч.' : ''; ?></span></li><?php endif; ?>
                        <?php if ($form) : ?><li><?php echo depo_icon('users'); ?><span><small>Форма обучения</small><?php echo esc_html($form); ?></span></li><?php endif; ?>
                        <?php if ($document) : ?><li><?php echo depo_icon('award'); ?><span><small>Документ</small><?php echo esc_html($document); ?></span></li><?php endif; ?>
                    </ul>
                    <div class="hero__actions">
                        <a class="btn btn--accent btn--lg" href="#enroll">Записаться на обучение<?php echo depo_icon('arrow-right'); ?></a>
                        <?php echo depo_modal_button('question', 'Задать вопрос', 'btn btn--outline btn--lg'); ?>
                    </div>
                </div>
                <div class="program-hero__media">
                    <?php echo depo_thumb($id, 'depo-hero', $icon, ['loading' => 'eager', 'fetchpriority' => 'high', 'alt' => get_the_title()]); ?>
                </div>
            </div>
        </section>

        <section class="section section--tight">
            <div class="container program-layout">
                <div class="program-main entry-content">
                    <?php if (get_the_content()) : ?>
                        <h2>Описание профессии</h2>
                        <?php the_content(); ?>
                    <?php endif; ?>

                    <?php foreach ($sections as $key => [$label, $sicon]) :
                        $value = (string) depo_meta($key, $id);
                        if (!$value) {
                            continue;
                        }
                        ?>
                        <h2><?php echo esc_html($label); ?></h2>
                        <p><?php echo nl2br(esc_html($value)); ?></p>
                    <?php endforeach; ?>

                    <?php if ($content = depo_meta('program_content', $id)) : ?>
                        <h2>Содержание программы</h2>
                        <?php echo wp_kses_post(wpautop($content)); ?>
                    <?php endif; ?>

                    <?php if ($curriculum) : ?>
                        <h2>Учебный план</h2>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th scope="col">Раздел</th><th scope="col">Всего, ч.</th><th scope="col">Теория</th><th scope="col">Практика</th></tr></thead>
                                <tbody>
                                    <?php foreach ($curriculum as $row) : ?>
                                        <tr><?php foreach ($row as $i => $cell) : ?><<?php echo $i ? 'td' : 'th scope="row"'; ?>><?php echo esc_html($cell); ?></<?php echo $i ? 'td' : 'th'; ?>><?php endforeach; ?></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <?php if ($att = depo_meta('attestation', $id)) : ?>
                        <h2>Итоговая аттестация</h2>
                        <p><?php echo nl2br(esc_html($att)); ?></p>
                    <?php endif; ?>

                    <?php if ($document) : ?>
                        <h2>Выдаваемый документ</h2>
                        <p><?php echo esc_html($document); ?></p>
                    <?php endif; ?>

                    <?php
                    $files = array_filter([
                        'Образовательная программа' => depo_file_url(depo_meta('doc_program', $id)),
                        'Учебный план' => depo_file_url(depo_meta('doc_plan', $id)),
                        'Календарный учебный график' => depo_file_url(depo_meta('doc_schedule', $id)),
                    ]);
                    if ($files) :
                        ?>
                        <h2>Документы программы</h2>
                        <ul class="file-links">
                            <?php foreach ($files as $label => $url) : ?>
                                <li><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php echo depo_icon('doc') . esc_html($label); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <aside class="program-aside">
                    <div class="card aside-card">
                        <p class="aside-card__label">Стоимость обучения</p>
                        <p class="aside-card__price<?php echo $price ? "" : " aside-card__price--ask"; ?>"><?php echo $price ? esc_html($price) : "Уточняйте по телефону"; ?></p>
                        <?php if ($note = depo_meta('price_note', $id)) : ?><p class="muted"><?php echo esc_html($note); ?></p><?php endif; ?>
                        <ul class="meta-list">
                            <?php if ($type) : ?><li><?php echo depo_icon('cap'); ?><span><?php echo esc_html($type); ?></span></li><?php endif; ?>
                            <?php if ($duration) : ?><li><?php echo depo_icon('clock'); ?><span><?php echo esc_html($duration); ?></span></li><?php endif; ?>
                            <?php if ($form) : ?><li><?php echo depo_icon('users'); ?><span><?php echo esc_html($form); ?></span></li><?php endif; ?>
                        </ul>
                        <a class="btn btn--accent btn--block" href="#enroll">Записаться</a>
                        <?php echo function_exists('depo_cab_program_cta') ? depo_cab_program_cta($id) : ''; ?>
                        <a class="btn btn--ghost btn--block" href="<?php echo esc_attr(depo_phone_href(depo_opt('phone'))); ?>"><?php echo depo_icon('phone') . esc_html(depo_opt('phone')); ?></a>
                    </div>
                </aside>
            </div>
        </section>

        <section class="section section--tint" id="enroll">
            <div class="container enroll">
                <div class="enroll__intro">
                    <p class="eyebrow">Заявка</p>
                    <h2 class="section-title">Записаться на обучение</h2>
                    <p>Оставьте контакты — уточним дату начала ближайшей группы, перечень документов и условия оплаты по программе «<?php the_title(); ?>».</p>
                </div>
                <div class="card enroll__form">
                    <?php echo depo_render_form('enroll', ['program' => $id]); ?>
                </div>
            </div>
        </section>

        <?php
        $dirs = wp_get_post_terms($id, 'program_direction', ['fields' => 'ids']);
        $similar_args = ['post_type' => 'edu_program', 'posts_per_page' => 4, 'post__not_in' => [$id], 'no_found_rows' => true];
        if ($dirs && !is_wp_error($dirs)) {
            $similar_args['tax_query'] = [['taxonomy' => 'program_direction', 'terms' => $dirs]];
        }
        $similar = new WP_Query($similar_args);
        if (!$similar->have_posts()) {
            unset($similar_args['tax_query']);
            $similar = new WP_Query($similar_args);
        }
        if ($similar->have_posts()) :
            ?>
            <section class="section">
                <div class="container">
                    <?php depo_section_head('Каталог', 'Похожие программы', get_post_type_archive_link('edu_program'), 'Все программы'); ?>
                    <div class="cards-grid cards-grid--4">
                        <?php
                        while ($similar->have_posts()) {
                            $similar->the_post();
                            get_template_part('template-parts/card-program');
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
