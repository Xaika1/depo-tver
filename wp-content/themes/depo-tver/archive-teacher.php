<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main id="content" class="site-main">
    <?php depo_page_hero('Преподаватели', 'Педагогический состав учебного центра. Полные структурированные сведения опубликованы в разделе «Сведения об образовательной организации».'); ?>
    <section class="section section--tight">
        <div class="container">
            <?php if (have_posts()) : ?>
                <div class="cards-grid cards-grid--3">
                    <?php while (have_posts()) : the_post(); $id = get_the_ID(); ?>
                        <article class="card teacher-card">
                            <div class="teacher-card__photo"><?php echo depo_thumb($id, 'depo-square', 'users', ['alt' => get_the_title()]); ?></div>
                            <div class="teacher-card__body">
                                <h2 class="teacher-card__name"><?php the_title(); ?></h2>
                                <?php if ($p = depo_meta('position', $id)) : ?><p class="teacher-card__position"><?php echo esc_html($p); ?></p><?php endif; ?>
                                <dl class="teacher-card__facts">
                                    <?php foreach (['education' => 'Образование', 'qualification' => 'Квалификация', 'training' => 'Повышение квалификации', 'experience_total' => 'Общий стаж', 'experience_spec' => 'Стаж по специальности', 'disciplines' => 'Дисциплины'] as $k => $label) :
                                        $v = depo_meta($k, $id);
                                        if (!$v) {
                                            continue;
                                        }
                                        ?>
                                        <div><dt><?php echo esc_html($label); ?></dt><dd><?php echo nl2br(esc_html($v)); ?></dd></div>
                                    <?php endforeach; ?>
                                </dl>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else : ?>
                <div class="empty-state card"><p>Сведения о преподавателях будут опубликованы.</p></div>
            <?php endif; ?>
            <p class="section-note"><a class="link-more" href="<?php echo esc_url(home_url('/sveden/employees/')); ?>">Педагогический состав в разделе «Сведения»<?php echo depo_icon('arrow-right'); ?></a></p>
        </div>
    </section>
</main>
<?php
get_footer();
