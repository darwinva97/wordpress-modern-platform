<article id="post-<?php the_ID(); ?>" <?php post_class('mx-auto max-w-3xl'); ?>>
    <header class="mb-8">
        <h1 class="text-4xl font-semibold leading-tight text-zinc-950 md:text-5xl"><?php the_title(); ?></h1>
        <?php if (get_post_type() === 'post') : ?>
            <p class="mt-3 text-sm text-zinc-500"><?php echo esc_html((string) get_the_date()); ?></p>
        <?php endif; ?>
    </header>

    <?php if (has_post_thumbnail()) : ?>
        <div class="mb-8 overflow-hidden border border-zinc-200">
            <?php the_post_thumbnail('large', ['class' => 'h-auto w-full']); ?>
        </div>
    <?php endif; ?>

    <div class="prose prose-zinc max-w-none">
        <?php the_content(); ?>
    </div>
</article>
