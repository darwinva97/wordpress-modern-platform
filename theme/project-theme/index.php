<?php

get_header();

if (have_posts()) :
    while (have_posts()) :
        the_post();
        $postType = get_post_type();
        get_template_part('templates/content', is_string($postType) ? $postType : null);
    endwhile;

    the_posts_pagination([
        'class' => 'mt-10',
        'mid_size' => 2,
    ]);
else :
    ?>
    <section class="py-16">
        <h1 class="text-3xl font-semibold text-zinc-950"><?php esc_html_e('No content found', 'project-theme'); ?></h1>
    </section>
    <?php
endif;

get_footer();
