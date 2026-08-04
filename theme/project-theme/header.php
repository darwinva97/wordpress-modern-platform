<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('bg-stone-50 text-zinc-950 antialiased'); ?>>
<?php wp_body_open(); ?>
<a class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:px-3 focus:py-2" href="#main">
    <?php esc_html_e('Skip to content', 'project-theme'); ?>
</a>
<header class="border-b border-zinc-200 bg-white">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-4 py-4">
        <a class="text-base font-semibold tracking-normal text-zinc-950" href="<?php echo esc_url(home_url('/')); ?>">
            <?php bloginfo('name'); ?>
        </a>
        <nav class="hidden md:block" aria-label="<?php esc_attr_e('Primary navigation', 'project-theme'); ?>">
            <?php
            wp_nav_menu([
                'container' => '',
                'depth' => 2,
                'fallback_cb' => false,
                'menu_class' => 'flex items-center gap-5 text-sm text-zinc-700',
                'theme_location' => 'primary',
            ]);
            ?>
        </nav>
        <button
            class="inline-flex h-10 w-10 items-center justify-center border border-zinc-300 md:hidden"
            type="button"
            data-menu-toggle
            aria-expanded="false"
        >
            <span class="sr-only"><?php esc_html_e('Open menu', 'project-theme'); ?></span>
            <span class="block h-0.5 w-5 bg-zinc-950"></span>
        </button>
    </div>
    <nav
        class="hidden border-t border-zinc-200 bg-white px-4 py-3 md:hidden"
        data-mobile-menu
        aria-label="<?php esc_attr_e('Mobile navigation', 'project-theme'); ?>"
    >
        <?php
        wp_nav_menu([
            'container' => '',
            'depth' => 2,
            'fallback_cb' => false,
            'menu_class' => 'space-y-2 text-sm text-zinc-700',
            'theme_location' => 'primary',
        ]);
        ?>
    </nav>
</header>
<main id="main" class="mx-auto min-h-[70vh] max-w-6xl px-4 py-10">
