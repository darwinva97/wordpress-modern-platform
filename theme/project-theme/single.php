<?php

get_header();

while (have_posts()) :
    the_post();
    $postType = get_post_type();
    get_template_part('templates/content', is_string($postType) ? $postType : null);
endwhile;

get_footer();
